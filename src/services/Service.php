<?php
namespace verbb\autologin\services;

use verbb\autologin\Autologin;
use verbb\autologin\models\Settings;

use Craft;
use craft\base\Component;
use craft\helpers\UrlHelper;
use craft\web\Request;

use yii\validators\IpValidator;

class Service extends Component
{
    // Constants
    // =========================================================================

    public const REDIRECT_MODE_SITE = 'site';
    public const REDIRECT_MODE_CP = 'cp';


    // Properties
    // =========================================================================

    protected ?Settings $_settings = null;


    // Public Methods
    // =========================================================================

    public function loginByKey($key = null, $cp = false): bool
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

    public function shouldLogin(): bool
    {
        $settings = $this->_getSettings();
        $request = Craft::$app->getRequest();

        if (!$settings->enabled || $request->getIsConsoleRequest() || !Craft::$app->getUser()->getIsGuest()) {
            return false;
        }

        // Don't use `getUserIP()`, because it trusts headers such as `Client-IP` and `X-Forwarded-For`
        // that any visitor can send.
        $currentIp = $this->_getClientIp($request);
        $currentAuthUser = $request->getAuthUser();

        if ($currentAuthUser && !empty($settings->basicAuth)) {
            foreach ($settings->basicAuth as $authUsername) {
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
     * Returns the direct connection address, or the visitor address from `X-Forwarded-For` when the direct
     * connection comes from a concrete `trustedHosts` proxy range. Craft's default `any` isn't treated as a
     * proxy range, because it would let any visitor choose their own address.
     */
    private function _getClientIp(Request $request): ?string
    {
        $remoteIp = $request->getRemoteIP();

        if (!$remoteIp) {
            return null;
        }

        $proxyRanges = $this->_getTrustedProxyRanges($request);

        if (!$proxyRanges) {
            return $remoteIp;
        }

        $validator = new IpValidator(['ranges' => $proxyRanges]);

        if (!$validator->validate($remoteIp)) {
            return $remoteIp;
        }

        $forwardedFor = $request->getHeaders()->get('X-Forwarded-For');

        if (!is_string($forwardedFor)) {
            return $remoteIp;
        }

        $ips = preg_split('/\s*,\s*/', trim($forwardedFor), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $clientIp = null;

        // Proxies append to the right, so walk back from there and stop at the first address that isn't
        // another trusted proxy. Anything further left was sent by the visitor.
        foreach (array_reverse($ips) as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
                break;
            }

            $clientIp = $ip;

            if (!$validator->validate($ip)) {
                break;
            }
        }

        return $clientIp ?? $remoteIp;
    }

    private function _getTrustedProxyRanges(Request $request): array
    {
        $ranges = [];

        foreach ($request->trustedHosts as $range => $headers) {
            if (!is_array($headers)) {
                $range = $headers;
                $headers = $request->secureHeaders;
            }

            if (!is_string($range) || in_array(strtolower(trim($range)), ['*', 'any', '0.0.0.0/0', '::/0'], true)) {
                continue;
            }

            if (in_array('x-forwarded-for', array_map('strtolower', $headers), true)) {
                $ranges[] = $range;
            }
        }

        return $ranges;
    }

    private function _matchIp($currentIp): bool|int|string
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

    private function _loginByUsername(string $username, string $redirectMode = self::REDIRECT_MODE_SITE): bool
    {
        $craftUser = Craft::$app->getUsers()->getUserByUsernameOrEmail($username);

        if ($craftUser) {
            $success = Craft::$app->getUser()->loginByUserId($craftUser->id);

            if ($success) {
                $this->_afterLogin($redirectMode);

                return true;
            }
        }

        return false;
    }

    private function _afterLogin($redirectMode): bool
    {
        $settings = $this->_getSettings();

        if ($redirectMode === self::REDIRECT_MODE_SITE && ($url = $settings->redirectUrl)) {
            Craft::$app->getResponse()->redirect($url);

            Craft::$app->end();

            return true;
        }

        if ($redirectMode === self::REDIRECT_MODE_CP) {
            Craft::$app->getResponse()->redirect(UrlHelper::cpUrl());

            Craft::$app->end();

            return true;
        }

        return false;
    }

    private function _getSettings(): Settings
    {
        if (!$this->_settings) {
            $this->_settings = Autologin::$plugin->getSettings();
        }

        return $this->_settings;
    }
}
