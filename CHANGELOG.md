# Changelog

## Unreleased

### Changed
- IP whitelist mappings no longer read the `Client-IP` header, and only use `X-Forwarded-For` when the request comes from a trusted proxy. That’s an address in Craft’s `trustedHosts` setting, or a private network or loopback address while `trustedHosts` is left at its default. Sites behind a public CDN such as Cloudflare should add the CDN’s IP ranges to `trustedHosts`.
- Basic Auth mappings now read the username from the web server’s `REMOTE_USER` value instead of decoding the request’s `Authorization` header. The web server that runs PHP must enforce Basic Auth on every request that reaches Craft. Apache and nginx’s standard `fastcgi_params` already pass `REMOTE_USER`, and Basic Auth enforced only by a separate proxy or CDN is no longer supported.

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
