<?php
namespace verbb\autologin\services;

use verbb\autologin\Autologin;
use verbb\autologin\models\Settings;

use Craft;
use craft\base\Component;
use craft\helpers\UrlHelper;

use yii\base\ExitException;
use yii\validators\IpValidator;
use yii\web\Request;

class Service extends Component
{
    // Constants
    // =========================================================================

    public const REDIRECT_MODE_SITE = 'site';
    public const REDIRECT_MODE_CP = 'cp';


    // Properties
    // =========================================================================

    protected $_settings;


    // Public Methods
    // =========================================================================

    public function loginByKey($key = null, $cp = false)
    {
        $settings = $this->_getSettings();
        $redirectMode = $cp ? self::REDIRECT_MODE_CP : self::REDIRECT_MODE_SITE;

        if (!Craft::$app->getUser()->getIsGuest()) {
            return $this->_afterLogin($redirectMode);
        }

        if ($key) {
            foreach ($settings->urlKeys as $craftUsername => $matchKey) {
                if (trim($key) === $matchKey) {
                    return $this->_loginByUsername($craftUsername, $redirectMode);
                }
            }
        }

        return false;
    }

    public function shouldLogin()
    {
        $settings = $this->_getSettings();
        $request = Craft::$app->getRequest();

        if (!$settings->enabled || $request->getIsConsoleRequest() || !Craft::$app->getUser()->getIsGuest()) {
            return false;
        }

        // Don't use `getUserIP()`, because it trusts headers such as `Client-IP` and `X-Forwarded-For`
        // that any visitor can send.
        $currentIp = $this->_getVisitorIp($request);

        // Only trust a username the web server has set. `getAuthUser()` decodes the request's own
        // `Authorization` header and never checks the password. nginx also fills `REMOTE_USER` from that
        // header when `auth_basic` is off, so this is only safe where the server enforces Basic Auth.
        $currentAuthUser = $_SERVER['REMOTE_USER'] ?? null;

        if (is_string($currentAuthUser) && $currentAuthUser !== '' && !empty($settings->basicAuth)) {
            foreach ($settings->basicAuth as $craftUsername => $authUsername) {
                if ($currentAuthUser === $authUsername) {
                    return $this->_loginByUsername($craftUsername);
                }
            }
        }

        if ($currentIp && !empty($settings->ipWhitelist)) {
            if ($craftUsername = $this->_matchIp($currentIp)) {
                return $this->_loginByUsername($craftUsername);
            }
        }

        return false;
    }


    // Private Methods
    // =========================================================================

    /**
     * Returns the visitor's IP address, using `X-Forwarded-For` only when the connection comes from a trusted proxy.
     */
    private function _getVisitorIp(Request $request): ?string
    {
        $remoteIp = $request->getRemoteIP();
        $proxyRanges = $this->_getTrustedProxyRanges($request);

        if (!$remoteIp || !$proxyRanges || !$this->_isTrustedProxy($remoteIp, $proxyRanges)) {
            return $remoteIp;
        }

        // Yii has already removed `X-Forwarded-For` if `trustedHosts` doesn't allow it from this peer. Join
        // repeated header lines, because some proxies add their own line rather than appending to the first.
        $header = implode(',', (array)$request->getHeaders()->get('X-Forwarded-For', [], false));
        $forwardedIps = preg_split('/\s*,\s*/', trim($header), -1, PREG_SPLIT_NO_EMPTY);
        $visitorIp = $remoteIp;

        // Each proxy appends the address it received the request from, so read from the right and stop at
        // the first address that isn't a trusted proxy. Anything further left could be set by the visitor.
        foreach (array_reverse($forwardedIps) as $forwardedIp) {
            if (!filter_var($forwardedIp, FILTER_VALIDATE_IP)) {
                break;
            }

            $visitorIp = $forwardedIp;

            if (!$this->_isTrustedProxy($forwardedIp, $proxyRanges)) {
                break;
            }
        }

        return $visitorIp;
    }

    /**
     * Returns the IP ranges treated as proxies, from Craft's `trustedHosts` setting.
     */
    private function _getTrustedProxyRanges(Request $request): array
    {
        $ranges = [];
        $trustsAnyHost = false;

        foreach ((array)$request->trustedHosts as $key => $value) {
            // Entries are either a range, or a range keyed to the headers trusted from it.
            $range = is_array($value) ? $key : $value;

            if (!is_string($range)) {
                continue;
            }

            if (in_array($range, ['any', '*', '0.0.0.0/0', '::/0'], true)) {
                $trustsAnyHost = true;

                continue;
            }

            $ranges[] = $range;
        }

        // Craft trusts every host by default, which can't tell a proxy from a visitor. In that case only treat
        // private network and loopback peers as proxies, which covers load balancers, containers and local proxies.
        if ($trustsAnyHost) {
            $ranges[] = 'private';
            $ranges[] = 'localhost';
        }

        return $ranges;
    }

    private function _isTrustedProxy(string $ip, array $ranges): bool
    {
        $validator = new IpValidator(['ranges' => $ranges]);

        return $validator->validate($ip);
    }

    private function _matchIp($currentIp)
    {
        $settings = $this->_getSettings();

        foreach ($settings->ipWhitelist as $craftUsername => $ips) {
            $filteredIps = array_filter($ips, function($ip) {
                return filter_var($ip, FILTER_VALIDATE_IP);
            });

            if (in_array($currentIp, $filteredIps)) {
                return $craftUsername;
            }
        }

        return false;
    }

    private function _loginByUsername(string $username, string $redirectMode = self::REDIRECT_MODE_SITE): void
    {
        $craftUser = Craft::$app->getUsers()->getUserByUsernameOrEmail($username);

        if ($craftUser) {
            $success = Craft::$app->getUser()->loginByUserId($craftUser->id);

            if ($success) {
                $this->_afterLogin($redirectMode);
            }
        }
    }

    private function _afterLogin($redirectMode): void
    {
        $settings = $this->_getSettings();

        if ($redirectMode === self::REDIRECT_MODE_SITE && ($url = $settings->redirectUrl)) {
            Craft::$app->getResponse()->redirect($url);

            Craft::$app->end();
        }

        if ($redirectMode === self::REDIRECT_MODE_CP) {
            Craft::$app->getResponse()->redirect(UrlHelper::cpUrl());

            Craft::$app->end();
        }
    }

    private function _getSettings(): Settings
    {
        if (!$this->_settings) {
            $this->_settings = Autologin::$plugin->getSettings();
        }

        return $this->_settings;
    }
}
