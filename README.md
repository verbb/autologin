# Autologin plugin for Craft CMS
Automatically login based on whitelisted IP, basic auth username or URL keys.

## Installation
You can install Autologin via the plugin store, or through Composer.

### Craft Plugin Store
To install **Autologin**, navigate to the _Plugin Store_ section of your Craft control panel, search for `Autologin`, and click the _Try_ button.

### Composer
You can also add the package to your project using Composer.

1. Open your terminal and go to your Craft project:

        cd /path/to/project

2. Then tell Composer to load the plugin:
    
        composer require verbb/autologin

3. In the Control Panel, go to Settings → Plugins and click the “Install” button for Autologin.

## Configuring Autologin
The plugin is configured in the `config/` directory in a file you create called `autologin.php`. What follows is an example of what it might contain.

```php
<?php
return [
    // Enable the Autologin plugin
    'enabled' => true,

    // A list of Craft usernames/emails mapped to IPs
    'ipWhitelist' => [
        'craftUsername' => [
            '162.247.141.58',
            '162.247.141.59',
        ],
    ],

    // A list of Craft usernames/emails mapped to basic auth usernames
    'basicAuth' => [
        'craftUserName1' => 'basicAuthUsername',
        'craftUserName2' => 'basicAuthUsername2',    
    ],
    
    // A list of Craft usernames/emails mapped to url keys
    'urlKeys' => [
        'craftUserName' => 'BepmD8GQBZpaFpXQ',
    ],

    // Redirect to this url after logging in automatically
    'redirectUrl' => '',
];
```

### IP Whitelist
IP addresses are matched against the visitor's address. Autologin only uses `X-Forwarded-For` when the request comes from a trusted proxy, so a browser can't supply its own address. It doesn't read `Client-IP` or any other IP header, and Craft's `ipHeaders` setting has no effect.

A trusted proxy is an address listed in Craft's [`trustedHosts`](https://craftcms.com/docs/3.x/config/config-settings.html#trustedhosts) setting. While `trustedHosts` is left at its default, private network and loopback addresses are treated as proxies instead, which covers most load balancers, containers and local proxies. If Craft sits behind a public CDN such as Cloudflare, set `trustedHosts` to list every proxy between the visitor and Craft, or have your web server restore the visitor's address (nginx `real_ip`, Apache `mod_remoteip`). Setting `trustedHosts` replaces the default, so include any load balancer behind the CDN as well as the CDN's ranges, for example `['private', '173.245.48.0/20', ...]`. Leaving a proxy out stops Craft trusting its forwarded headers, which can break HTTPS detection.

Don't whitelist a proxy's own address, because every visitor passing through it would match.

### Basic Auth
Basic Auth usernames are read from the `REMOTE_USER` value your web server passes to PHP. Autologin doesn't check a Basic Auth password itself, so the web server that runs PHP must require Basic Auth on every request that reaches Craft. Some servers fill `REMOTE_USER` from the browser's own `Authorization` header when they aren't checking the password, so a mapping without server-enforced Basic Auth lets anyone sign in as the mapped user.

- **Apache:** sets `REMOTE_USER` once its Basic Auth has checked the password.
- **nginx:** add `fastcgi_param REMOTE_USER $remote_user;` to the location that passes requests to PHP, unless your `fastcgi_params` file already includes it. Some distribution packages include it, but nginx's own file doesn't. Without it, Basic Auth mappings stop working. Make sure `auth_basic` covers every location that passes requests to PHP.

Basic Auth enforced only by a separate proxy or CDN in front of Craft isn't supported, because that username never reaches PHP. Make sure visitors can't reach the Craft server without passing through the server that enforces Basic Auth.

## Login by URL
You can provide your users with a url that automatically logs them in. To set this up, you need a pair of username => password in the `urlKeys` setting.

After setting that up, you can login by going to `siteurl.tld/autologin?key=BepmD8GQBZpaFpXQ`.

If you want to redirect to the control panel dashboard, add cp=true to the url: `siteurl.tld/autologin?key=BepmD8GQBZpaFpXQ&cp=true`

## Credits
Originally created by the team at [Superbig](https://superbig.co/).

## Show your Support
Autologin is licensed under the MIT license, meaning it will always be free and open source – we love free stuff! If you'd like to show your support to the plugin regardless, [Sponsor](https://github.com/sponsors/verbb) development.

<h2></h2>

<a href="https://verbb.io" target="_blank">
    <img width="100" src="https://verbb.io/assets/img/verbb-pill.svg">
</a>
