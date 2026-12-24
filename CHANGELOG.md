# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.1.4] - 2026-12-24

### Fixed

- Payment amounts entered by visitors with a decimal comma or thousands separators, such as `25,00` and `1.250,00`, no longer result in an error when submitting a form.

Full set of changes: [`2.1.3...2.1.4`][2.1.4]

[2.1.4]: https://github.com/pronamic/pronamic-forms/compare/v2.1.3...v2.1.4

## [2.1.3] - 2026-12-23

### Changed

- Updated the PayPal and Triodos Bank logos to their new branding.
- The plugin package is considerably smaller, because the Triodos Bank card background no longer contains a 2.2 MB image.

### Composer

- Changed `pronamic/wp-pay-logos` from `v2.3.2` to `v2.3.4`.
	Release notes: https://github.com/pronamic/wp-pay-logos/releases/tag/v2.3.4

Full set of changes: [`2.1.2...2.1.3`][2.1.3]

[2.1.3]: https://github.com/pronamic/pronamic-forms/compare/v2.1.2...v2.1.3

## [2.1.2] - 2026-11-02

### Composer

- Changed `automattic/jetpack-autoloader` from `^5.0` to `^5.0 || ^6.0` to allow Jetpack Autoloader 6.x ([#16](https://github.com/pronamic/pronamic-forms/issues/16)). Jetpack Autoloader 6.0.0 only raises its minimum PHP version to 7.4. The lock file keeps `v5.0.23`. Release notes: https://github.com/Automattic/jetpack-autoloader/blob/v6.0.0/CHANGELOG.md

Full set of changes: [`2.1.1...2.1.2`][2.1.2]

[2.1.2]: https://github.com/pronamic/pronamic-forms/compare/v2.1.1...v2.1.2

## [2.1.1] - 2026-11-02

### Security

- The REST API endpoints for submissions are now only available to users who can edit submissions ([#14](https://github.com/pronamic/pronamic-forms/issues/14)). Thanks to wellknown.info for reporting this.

### Changed

- New submissions are now stored with the `private` post status instead of `publish`.
- The `pronamic_submission` post type is now explicitly registered as non-public.
- The plugin no longer loads its text domain manually; WordPress loads the translations automatically.
- Updated the Dutch (nl_NL) translations.
- Streamlined the build and packaging scripts. The `translate` Composer script is renamed to `make-pot`, and a `dist-archive` script is added.
- Updated npm dependencies:
  - `@wordpress/interactivity` from 6.55.0 to 8.0.0.
  - `@wordpress/env` from 11.15.0 to 12.0.0.
  - `@wordpress/scripts` from 35.0.0 to 37.0.0.

### Composer

- `wp-pay/core` (development requirement) updated from `v4.32.0` to `v4.35.0`. Payment methods are now registered through the `pronamic_pay_register_payment_methods` action, subscription renewal notices go out 14 days in advance instead of 7, and several currency, missing-post and PHP deprecation issues are fixed. ([v4.33.0](https://github.com/pronamic/wp-pay-core/releases/tag/v4.33.0), [v4.34.0](https://github.com/pronamic/wp-pay-core/releases/tag/v4.34.0), [v4.35.0](https://github.com/pronamic/wp-pay-core/releases/tag/v4.35.0))

Full set of changes: [`2.1.0...2.1.1`][2.1.1]

[2.1.1]: https://github.com/pronamic/pronamic-forms/compare/v2.1.0...v2.1.1

## [2.1.0] - 2026-09-28

### Added

- Added support for passing the submitter's email address to Pronamic Pay. A form field with the reference `pronamic_payment_customer_email` now sets the payment email and the customer email, provided the value is a valid email address.
- The email fields in the contact, donation, order, and product configurator form patterns now use the `pronamic_payment_customer_email` reference by default.

### Changed

- Payment descriptions are now translatable and read "Form submission {entry ID}" instead of the placeholder "Test" ([#13](https://github.com/pronamic/pronamic-forms/issues/13)).
- Removed the deprecated `__next40pxDefaultSize` props from the block editor controls ([#12](https://github.com/pronamic/pronamic-forms/pull/12)).
- Updated the Dutch (nl_NL) translations.
- Updated npm dependencies:
  - `@wordpress/interactivity` from 6.42.0 to 6.55.0.
  - `@wordpress/env` from 11.2.0 to 11.15.0.
  - `@wordpress/scripts` from 31.7.0 to 35.0.0.

Full set of changes: [`2.0.1...2.1.0`][2.1.0]

[2.1.0]: https://github.com/pronamic/pronamic-forms/compare/v2.0.1...v2.1.0

## [2.0.1] - 2026-05-13

### Fixed

- Fixed text domain in PayController translation strings, changing from "pronamic-pay-doneren-met-mollie" to "pronamic-forms".
- Fixed incorrect amount calculation with radio and checkbox options — amounts are now summed only for the selected option instead of all options.

### Changed

- Updated iDEAL payment method branding to "iDEAL | Wero".

Full set of changes: [`2.0.0...2.0.1`][2.0.1]

[2.0.1]: https://github.com/pronamic/pronamic-forms/compare/v2.0.0...v2.0.1

## [2.0.0] - 2026-03-23

### Breaking Changes

- Raised minimum PHP requirement from 8.1 to 8.2.
- Moved all PHP classes from `php/` to `psr-4/` — update composer.json autoload path if you reference this package's PSR-4 root directly.
- `Plugin::__construct()` is now `private`; `Plugin::setup()` is removed. Use `Plugin::instance()` to bootstrap.

### Changed

- Applied `declare(strict_types=1)` and a direct-access guard to the plugin bootstrap file.
- Converted `Plugin` to a singleton via a `private` constructor and `public static instance()` factory.
- Added `namespace Pronamic\PronamicForms` to the plugin bootstrap file.
- Guarded autoloader load with a `file_exists` check.
- Disabled `testsEnvironment` in `.wp-env.json`.
- Moved `wp-slug` from `config` to `extra` in `composer.json`.
- Updated copyright year to 2026 across pattern files.

### Composer

- Updated `pronamic/wp-coding-standards` to `^2.5`.
- Updated `rector/rector` to `^2.3`.
- Updated `roots/wordpress-no-content` to `^6.9`.

### npm

- Updated `@wordpress/interactivity` to `^6.42.0`.
- Updated `@wordpress/env` to `^11.2.0`.
- Updated `@wordpress/scripts` to `^31.7.0`.

Full set of changes: [`1.2.1...2.0.0`][2.0.0]

[2.0.0]: https://github.com/pronamic/pronamic-forms/compare/v1.2.1...v2.0.0

## [1.2.1] - 2026-01-27

### Commits

- Fixed payment line unit price requirement for Mollie ([0778a1f](https://github.com/pronamic/pronamic-forms/commit/0778a1fc95a5b5c1636aa7077453a8410463cacb))

### Composer

- Changed `automattic/jetpack-autoloader` from `v5.0.9` to `v5.0.15`.
	Release notes: https://github.com/Automattic/jetpack-autoloader/releases/tag/v5.0.15
- Changed `pronamic/wp-pay-logos` from `v2.2.3` to `v2.3.2`.
	Release notes: https://github.com/pronamic/wp-pay-logos/releases/tag/v2.3.2

Full set of changes: [`1.2.0...1.2.1`][1.2.1]

[1.2.1]: https://github.com/pronamic/pronamic-forms/compare/v1.2.0...v1.2.1

## [1.2.0] - 2025-08-22

### Commits

- ncu ([7e51486](https://github.com/pronamic/pronamic-forms/commit/7e5148658114d8951932393d986337451f8ec1ef))
- Don't hide label for toggle switch. ([902f805](https://github.com/pronamic/pronamic-forms/commit/902f805076360657c32d77804b58efe27da64d0b))

### Composer

- Changed `automattic/jetpack-autoloader` from `v5.0.7` to `v5.0.9`.
	Release notes: https://github.com/Automattic/jetpack-autoloader/releases/tag/v5.0.9

Full set of changes: [`1.1.0...1.2.0`][1.2.0]

[1.2.0]: https://github.com/pronamic/pronamic-forms/compare/v1.1.0...v1.2.0

## [1.1.0] - 2025-06-19

### Commits

- Fixed problem with grouped forms. ([8db31a1](https://github.com/pronamic/pronamic-forms/commit/8db31a17de52e8878976f15ce34e3cd470dc3769))
- Added Dutch translations ([55a7dc3](https://github.com/pronamic/pronamic-forms/commit/55a7dc3e024928bc6933f60df44c14f0346e101a))
- Improve/add block descriptions ([2d3d617](https://github.com/pronamic/pronamic-forms/commit/2d3d61738bd193b202cb85535ef7a255c72a6925))

Full set of changes: [`1.0.0...1.1.0`][1.1.0]

[1.1.0]: https://github.com/pronamic/pronamic-forms/compare/v1.0.0...v1.1.0

## [1.0.0] - 2025-05-20

- First release.

[1.0.0]: https://github.com/pronamic/pronamic-forms/releases/tag/v1.0.0
