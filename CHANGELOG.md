# Changelog

## Unreleased

### Changed
- IP whitelist mappings now match the direct connection address and ignore forwarding headers such as `X-Forwarded-For`. Sites behind a reverse proxy will see the proxy’s address, so whitelisting visitor IPs there no longer signs them in.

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
