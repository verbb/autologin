# Changelog

## 3.0.2 - 2026-11-30

### Changed
- IP whitelist mappings now match the direct connection address, and only read `X-Forwarded-For` when the connection comes from a proxy listed in Craft’s `trustedHosts` setting. Sites behind a reverse proxy, load balancer or CDN that leave `trustedHosts` at its default of `any` need to list their proxy’s addresses there, or have their web server restore the visitor address, for whitelisted visitors to keep being signed in.
- When you replace `any` in `trustedHosts`, list every proxy between the visitor and Craft, such as a load balancer behind a CDN (for example `['private', '173.245.48.0/20']`). Replacing `any` also changes which proxies Craft trusts for `X-Forwarded-Proto` and `X-Forwarded-Host`, so leaving one out can break HTTPS detection.
- IP whitelist mappings no longer read `Client-IP` or other IP headers, and ignore Craft’s `ipHeaders` setting. If your proxy passes the visitor address in a different header, such as `CF-Connecting-IP` or `X-Real-IP`, have it send `X-Forwarded-For` or have your web server restore the visitor address.

### Fixed
- Fixed a high-severity authentication bypass vulnerability.

## 3.0.1 - 2025-07-18

### Changed
- Update English translations.
- Remove unneeded `defineRules()`.
- Craft 4 updates.

## 3.0.0 - 2022-07-19

### Changed
- Now requires PHP `8.0.2+`.
- Now requires Craft `4.0.0+`.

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
