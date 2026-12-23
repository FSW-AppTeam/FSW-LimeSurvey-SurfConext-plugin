# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.8] - 2026-12-23
### Fixed
- Destroy local session records (web session and API sessions) on logout, so sessions are not left behind after IdP sign-out.

## [1.2.7] - 2026-09-22
### Fixed
- Bug in auto assign role.

## [1.2.6] - 2026-09-14
### Fixed
- Bug in logout routine: always force inlog. 

## [1.2.5] - 2026-09-14
### Added
- Added groups, users are added to a group based on info from surfconext.
- Added auto release in github.

## [1.2.4] - 2026-09-09
### Fixed
- Bug in logout routine

## [1.2.3] - 2026-09-09
### Fixed
- Restored OIDC provider sign-out during logout.

## [1.2.2] - 2026-09-04
### Updated
- Updated limesurvey 7

## [1.2.1] - 2026-09-02
### Added
- Email message with welcome message

## [1.2.0] - 2026-08-03
### Added
- Filter for organization

## [1.1.0] - 2026-08-03
### Changed
- Removed post-logout callback

## [1.0.6] - 2026-08-03
### Fixed
- Type declarations

## [1.0.5] - 2026-08-03
### Fixed
- Type declaration

## [1.0.4] - 2026-08-03
### Fixed
- Type declarations
- Unchecked Array keys

## [1.0.3] - 2026-08-03
### Fixed
- Composer.json file

## [1.0.2] - 2026-08-03
### Fixed
- Plugin Name and config

## [1.0.1] - 2026-08-03
### Fixed
- Rename plugin name to SurfConextLimeSurveyAuth

## [1.0.0] - 2026-07-31
### Added
- Initial release
