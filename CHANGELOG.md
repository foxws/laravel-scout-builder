# Changelog

All notable changes to `laravel-scout-builder` will be documented in this file.

## 2.2.1 - 2026-12-24

- Empty values in a list, such as `filter[tags][]=`, are now dropped instead of crashing the search with a `TypeError` on Typesense. Filters that are `nullable()` keep them.
- An array as a filter's operator is now rejected with an `InvalidQuery` exception instead of an "Array to string conversion" error.

### What's Changed

* Reject malformed filter values instead of crashing by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/32
* build(deps): bump shivammathur/setup-php from 2.40.0 to 2.41.0 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/30
* build(deps): bump stefanzweifel/git-auto-commit-action from 7.2.1 to 7.3.1 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/29
* build(deps): bump stefanzweifel/changelog-updater-action from 1.13.3 to 1.13.4 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/28

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/2.2.0...2.2.1

## 2.2.0 - 2026-12-24

- Filter values with leading zeros, like `00123`, and numbers too long for an integer now stay strings. Before, casting changed them, so filters on postcodes, phone numbers or long ids matched the wrong records. `42`, `-5` and `12.5` are cast as before.

**Upgrading:** a filter that relied on `007` becoming `7` now gets `"007"`. Cast it yourself in a callback or custom filter.

### What's Changed

* Keep numbers as strings when casting would change them by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/31

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/2.1.0...2.2.0

## 2.1.0 - 2026-11-23

This release requires Laravel Scout 11.10 or newer.

- `exact` and operator filters take a single value: `?filter[status]=draft,published` on an `exact` filter now throws `InvalidFilterValue`. Use an `in` filter to accept several values. A single value in a list still works.
- `in` only narrows a `whereIn` that's already on the builder, and `notIn` adds to a `whereNotIn`, instead of replacing them.
- The docs and the Boost skill show how to validate filter values in your app, with `Rule::in()` or a strict pattern, including in custom filters.

### What's Changed

* Harden the workflows and merge dependency updates by hand by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/25
* Validate filter values and keep existing constraints by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/26
* Leave validating filter values to the app by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/27

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/2.0.0...2.1.0

## 2.0.0 - 2026-11-19

This release requires PHP 8.5 or newer and Laravel 13. PHP 8.4 and Laravel 12 are no longer supported, and PHP 8.6 is now tested in CI. Stay on the previous major version if you still run PHP 8.4 or Laravel 12.

### What's Changed

* Drop PHP 8.4 and add PHP 8.6 by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/24

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/1.2.3...2.0.0

## 1.2.3 - 2026-11-13

### What's Changed

* Keep true and false filter values unless they are ignored themselves by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/23

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/1.2.2...1.2.3

## 1.2.2 - 2026-11-12

### What's Changed

* Respect the maxResults and defaultSize given to jsonPaginate() by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/22

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/1.2.1...1.2.2

## 1.2.1 - 2026-10-26

### What's Changed

* Ignore malformed query and filter values instead of failing the request by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/21

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/1.2.0...1.2.1

## 1.2.0 - 2026-10-20

### What's Changed

* Skip fully ignored nullable filters and fall back to equality for unknown dynamic operator tokens by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/20

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/1.1.0...1.2.0

## 1.1.0 - 2026-10-14

### What's Changed

* Add Laravel Boost skill and tip by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/19

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/1.0.3...1.1.0

## 1.0.3 - 2026-10-02

### What's Changed

* docs: add the foxws.nl homepage group, a hero lead and a clearer introduction by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/17
* Raise PHPStan to level 8, and handle malformed sort and include parameters by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/18

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/1.0.2...1.0.3

## 1.0.2 - 2026-09-26

### What's Changed

* Document forwarded methods by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/16

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/1.0.1...1.0.2

## 1.0.1 - 2026-09-16

### What's Changed

* Add Docusaurus documentation site by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/7
* build(deps): bump actions/deploy-pages from 4 to 5 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/12
* build(deps): bump pnpm/action-setup from 4 to 6 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/11
* build(deps): bump actions/setup-node from 4 to 7 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/10
* build(deps): bump actions/upload-pages-artifact from 3 to 5 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/9
* build(deps): bump actions/checkout from 4 to 7 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/8
* build(deps): bump react from 19.2.8 to 19.3.0 in /website by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/13
* Update docs front matter for laravel-docs integration by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/14
* Remove Docusaurus website and deploy-docs workflow by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/15

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/1.0.0...1.0.1

## 1.0.0 - 2026-07-27

### What's Changed

* build(deps): bump dependabot/fetch-metadata from 3.0.0 to 3.1.0 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/4
* Enhance ScoutBuilder with caching for search and filters by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/6
* build(deps): bump actions/checkout from 6 to 7 by @dependabot\[bot\] in https://github.com/foxws/laravel-scout-builder/pull/5

### New Contributors

* @dependabot\[bot\] made their first contribution in https://github.com/foxws/laravel-scout-builder/pull/4

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/0.0.4...1.0.0

## 0.0.4 - 2026-04-09

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/0.0.3...0.0.4

## 0.0.3 - 2026-04-09

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/0.0.2...0.0.3

## 0.0.2 - 2026-04-09

### What's Changed

* fix: improve default sort fallback to handle unknown sorts by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/3

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/compare/0.0.1...0.0.2

## 0.0.1 - 2026-04-08

### What's Changed

* Refactor package structure and update metadata for laravel-scout-builder by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/1
* feat: filters by @francoism90 in https://github.com/foxws/laravel-scout-builder/pull/2

### New Contributors

* @francoism90 made their first contribution in https://github.com/foxws/laravel-scout-builder/pull/1

**Full Changelog**: https://github.com/foxws/laravel-scout-builder/commits/0.0.1
