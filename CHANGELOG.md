# Changelog

All notable changes to MG Experience are documented in this file.

## [0.2.1] - 2026-07-18

### Changed

- MG Experience no longer injects a visible breadcrumb into the Case Studies archive; visible breadcrumb placement remains owned by the theme or page content, while `BreadcrumbList` JSON-LD remains enabled.

## [0.2.0] - 2026-07-18

### Added

- A consolidated site JSON-LD graph covering person, website, webpage, article, service, breadcrumb, image, and FAQ entities where appropriate.
- FAQ schema support for Core Accordion and existing Rank Math FAQ content.
- Explicit product offer settings that publish Product and Offer or AggregateOffer schema only when valid commercial data is configured.
- Permanent redirects for three retired URLs with verified one-to-one replacements.
- Automated PHPUnit checks and production ZIP validation in the GitHub release workflow.

### Changed

- Rank Math schema output is replaced by the plugin-owned graph on supported public requests, with a rollback filter and constant.
- The Rank Math FAQ block is hidden from normal new insertion while existing FAQ content remains supported; the Rank Math Table of Contents block is unchanged.
- Breadcrumb schema is consolidated into the site graph, and plugin-added visible breadcrumbs are limited to the Case Studies archive to prevent duplicate output.
- Case Study and Product archive routing is explicit, and content-type rewrite rules are refreshed once when their registration version changes.
- Minimum PHP version is now 8.0, and compatibility metadata is tested through WordPress 7.0.

## [0.1.0] - 2026-07-17

- Established the current MG Experience plugin release line.

[0.2.1]: https://github.com/mehul0810/mg-experience/compare/0.2.0...0.2.1
[0.2.0]: https://github.com/mehul0810/mg-experience/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/mehul0810/mg-experience/releases/tag/0.1.0
