# Change Log - Grafite Html
All notable changes to this project will be documented in this file.
This project adheres to [Semantic Versioning](http://semver.org/).
----

## [v2.0.0] - 2026-12-07

### Feature
- add remote timeout and fallback options
- make inline asset minification opt-in and memoized
- add escaping, safe URL, and slot helpers
- add cookie consent banner and server helper

### Fix
- re-encode icon JSON and anchor icon name check
- escape icon JSON and emit scripts once
- scope HtmlAssets per request and add reset()
- restrict html-tag component to HtmlComponent classes
- escape rendered values and URLs
- preserve slot markup and escape URLs

### Docs
- document escaping and trusted markup
- document usage in README

### Test
- add XSS escaping tests and coverage
- add cookie consent visual specs and screenshots
- add unit tests for consent component and helper

### Chore
- update clover.xml

## [v1.26.2] - 2026-11-30

### Fix
- cast items to strings before imploding

## [v1.26.1] - 2026-11-28

### Fix
- render slot content after HtmlString change

## [v1.26.0] - 2026-11-28

### Test
- add fixtures, specs, and screenshots for new components

### Fix
- default start and glare options
- sanitize generated JavaScript identifier
- resolve highlighter theme path dynamically
- prevent Blade from compiling rendered output

## [v1.25.1] - 2026-11-08

### Build(composer)!
- drop Illuminate 11 and PHPUnit 10 support

## [v1.25.0] - 2026-11-08

### Feat(tags)!
- upgrade component dependencies

### Fix(lottie)
- normalize icon stroke widths

## [v1.24.1] - 2026-09-16

### Fix
- github graph issues

## [v1.24.0] - 2026-08-10

### Feature
- six new components

## [v1.23.0] - 2026-06-23

### Feature
- backgrounds, buttons, and more

### Refactor
- performance improvements

## [v1.22.1] - 2026-04-27

### Feature
- added new playwright tests
- github graph component
- new background animations

### Fix
- event issue

## [v1.22.0] - 2026-04-07

### Feature
- Laravel 13 support and remove old versions

## [v1.21.4] - 2026-04-07

### Fix
- broken due to version upgrade

## [v1.21.3] - 2026-04-07

### Chore
- version bumps
- test update

## [v1.21.2] - 2026-03-19

### Fix
- missing state for status tag

## [v1.21.1] - 2026-03-19

### Fix
- missing component reference

## [v1.21.0] - 2026-03-19

### Feature
- new status tag

## [v1.20.0] - 2026-02-04

### Feature
- #31

### Chore
- code styles

## [v1.19.4] - 2026-01-22

### Fix
- JS compression issue
- another JS compression issue
- support JS compression

## [v1.19.3] - 2026-01-20

### Feature
- update parallax

### Fix
- html assets for compression

## [v1.19.2] - 2026-01-12

### Feature
- added a new divider

## [v1.19.1] - 2025-12-31

### Feature
- added identifier for alerts to track events
- add ability to position announcements

## [v1.19.0] - 2025-10-07

### Fix
- issue with initial calendar view

### Feature
- new code element
- new admonition element
- added more controls for Calendar

## [v1.18.0] - 2025-09-06

### Feature
- general calendar improvements
- html string element

### Chore
- proper permissions
- update permissions

## [v1.17.2] - 2025-05-31

### Chore
- update readme
- update phpunit

### Fix
- issue with string type

## [v1.17.1] - 2025-05-05

### Refactor
-  removed dependency on external badge generator

### Fix
-  spelling issue

## [v1.17.0] - 2025-02-27

### Added
- Popover component
- Group button component

### Changed
- Aligned dependencies with jsdelivr

## [v1.16.0] - 2025-02-22

### Added
- New Lottie Tag with available animations

## [v1.15.1] - 2025-02-05

### Changed
- Improved countdown

## [v1.15.0] - 2025-01-23

### Added
- Badges - through sheild.io

## [v1.14.2] - 2024-12-10

### Changed
- Dependency version bumps

## [v1.14.1] - 2024-10-30

### Fixed
- Missing minZoom for Maps

## [v1.14.0] - 2024-10-30

### Added
- New WordSwitcher component

## [v1.13.5] - 2024-10-07

### Fixed
- Fixed missing target for links

## [v1.13.4] - 2024-08-20

### Fixed
- Lightbox issue with JS modules

## [v1.13.3] - 2024-08-20

### Fixed
- Issue with DomContentLoaded

## [v1.13.2] - 2024-08-20

### Fixed
- Couple issues with JS modularizing

## [v1.13.1] - 2024-08-19

### Fixed
- Issue with JS modules

## [v1.13.0] - 2024-08-19

### Changed
- Moved to JS modules

## [v1.12.0] - 2024-03-12

### Added
- Support for Laravel 11

## [v1.11.1] - 2024-02-06

### Fixed
- Issue with Text opacity

## [v1.11.0] - 2024-02-06

### Added
- Lightbox
- Parallax
- ImageCompare
- Text
- Video
- Countdown

### Fixed
- Minor issues with some component configs

## [v1.10.12] - 2023-09-06

### Added
- Backdrop toggle for offcanvas

## [v1.10.11] - 2023-08-30

### Added
- Lazy loading to images

## [v1.10.10] - 2023-08-23

### Fixed
- Issue with feed styles

## [v1.10.9] - 2023-08-10

### Fixed
- Size issue with avatar

## [v1.10.8] - 2023-07-27

### Fixed
- Missing the Provider update for Tilt

## [v1.10.7] - 2023-07-27

### Changed
- Improved Tilt and added Tag for it

## [v1.10.6] - 2023-07-27

### Added
- New Tilt component

### Fixed
- Minor issue with IDs

## [v1.10.5] - 2023-07-24

### Fixed
- Issue with Fathom directive

## [v1.10.4] - 2023-06-30

### Added
- Fathom Analytics tag
- Timeouts for Announcements

## [v1.10.3] - 2023-06-15

### Fixed
- Some silly mistakes

## [v1.10.2] - 2023-06-15

### Added
- Announcements

### Fixed
- Small issues

## [v1.10.1] - 2023-06-15

### Fixed
- Missing tag in provider

## [v1.10.0] - 2023-06-15

### Added
- New animations
- Ratings tag

## [v1.9.1] - 2023-06-14

### Fixed
- Issue with image placeholder

## [v1.9.0] - 2023-06-14

### Added
- New Image Tag

## [v1.8.1] - 2023-06-12

### Fixed
- Issue with calendar height and mobile

## [v1.8.0] - 2023-06-12

### Added
- New Calendar Component

### Changed
- Fixed code styles
- Small quality improvements

## [v1.7.1] - 2023-06-03

### Fixed
- Issue with missing stylesheets
- Issue with Map

## [v1.7.0] - 2023-05-28

### Added
- nonce for scripts
- new Map component

## [v1.6.0] - 2023-05-02

### Added
- More components
- Make component command
- Accordion

## [v1.5.0] - 2023-03-02

### Added
- Compatibility for Laravel 10

## [v1.4.1] - 2023-02-04

### Added
- Ability to pass data to html-tag components

## [v1.4.0] - 2023-02-03

### Added
- Ability to handle single file components

## [v1.3.1] - 2023-01-19

### Fixed
- Small issue with access to main method

## [v1.3.0] - 2022-11-17

### Added
- More HTML blade components

## [v1.2.1] - 2022-11-17

### Added
- More HTML blade components

## [v1.2.0] - 2022-03-30

### Added
- OffCanvas component

## [v1.1.1] - 2022-03-10

### Fixed
- Issue with breadcrumbs

## [v1.1.0] - 2022-03-04

### Added
- Menu alignment

## [v1.0.3] - 2022-02-08

### Fixed
- Testing issue with Laravel 9

## [v1.0.2] - 2022-02-08

### Added
- Laravel 9 compatibility

## [v1.0.1] - 2022-01-19

### Fixed
- Minor code cleanup

## [v1.0.0] - 2022-01-18

### Fixed
- changelog tooling

## [v0.0.4] - 2022-01-18

### Fixed
- test issue

## [v0.0.3] - 2022-01-18

### Fixed
- test issue

## [v0.0.2] - 2022-01-18

### Fixed
- test issue

## [v0.0.1] - 2022-01-18

### Added
- Initial build