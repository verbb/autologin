# Changelog

## 2.0.3 - 2026-11-30

### Changed
- IP whitelist mappings now only use `X-Forwarded-For` when the request comes from a trusted proxy. That’s an address in Craft’s `trustedHosts` setting, or a private network or loopback address while `trustedHosts` is left at its default. `Client-IP` and other IP headers are no longer read, and Craft’s `ipHeaders` setting is no longer used. Sites behind a public CDN such as Cloudflare should set `trustedHosts` to list every proxy between the visitor and Craft, including any load balancer behind the CDN (for example `['private', '173.245.48.0/20', ...]`). Listing only the CDN’s ranges can stop Craft detecting HTTPS.
- Basic Auth mappings now read the username from the web server’s `REMOTE_USER` value instead of decoding the request’s `Authorization` header. The web server that runs PHP must enforce Basic Auth on every request that reaches Craft. Apache already passes `REMOTE_USER`. nginx sites must add `fastcgi_param REMOTE_USER $remote_user;` to the location that passes requests to PHP, unless their `fastcgi_params` file already includes it, or Basic Auth mappings stop working. Basic Auth enforced only by a separate proxy or CDN is no longer supported.

### Fixed
- Fixed two high-severity authentication bypass vulnerabilities.

## 2.0.2 - 2022-12-03

### Fixed
- Fix an error when using `basicAuth`.

## 2.0.1 - 2022-07-19

### Fixed
- Fix redirecting to the control panel.
- Fix an error with `getUserByUsernameOrEmail()`.

## 2.0.0 - 2022-07-18

> {note} The plugin’s package name has changed to `verbb/autologin`. Autologin will need be updated to 2.0 from a terminal, by running `composer require verbb/autologin && composer remove superbig/craft3-autologin`.

### Changed
- Migration to `verbb/autologin`.
- Now requires Craft 3.7+.

## 1.0.0 - 2019-01-25

### Fixed
- Fixed error when running commands from CLI

## 1.0.0 - 2017-11-03

### Added
- Initial release
