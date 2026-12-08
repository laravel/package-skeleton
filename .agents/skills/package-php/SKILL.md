---
name: package-php
description: "Use this skill when changing the Laravel (PHP) package: code in src/php, its migrations in database/migrations/php, views in resources/views/php, composer.json, Pest tests, or checks. Do not use for the packages in other languages."
license: MIT
metadata:
  author: laravel
---

# Package PHP

## Primary Goal

Keep the Laravel package a small, idiomatic Laravel package<!-- @chisel-multilanguage --> that behaves as `spec/SPEC.md` says and stays in step with the other languages<!-- @end-chisel-multilanguage -->.

## Workflow

1. Follow the Laravel package documentation at https://laravel.com/docs/packages, and use `package-scaffold` for service provider wiring and publish tags.<!-- @chisel-multilanguage --> If the change alters behavior, settings, or tables, update `spec/SPEC.md` first and note which other languages need the same change.<!-- @end-chisel-multilanguage -->
2. Put each kind of code where *Where Things Go* says<!-- @chisel-multilanguage -->, and give it the same feature name the other languages use<!-- @end-chisel-multilanguage -->.
3. Test it as `references/testing.md` describes, then run the checks below from the repository root.

## Where Things Go

- `src/php/src/SkeletonServiceProvider.php`: the service provider. It registers the singleton, merges config, loads resources, and publishes them inside the `runningInConsole()` guard.
- `src/php/src/Skeleton.php` and `src/php/src/Facades/Skeleton.php`: the main class, bound as a singleton, and its facade.
- `src/php/config/skeleton.php`: settings merged under the `skeleton` key. Read environment variables here only, with `SKELETON_*` names.
- `src/php/routes/skeleton.php`: routes, loaded with `loadRoutesFrom`.
- `resources/views/php/`: Blade views under the `skeleton::` namespace.
- `lang/`: JSON translations (`lang/{locale}.json`), loaded with `loadJsonTranslationsFrom`.<!-- @chisel-multilanguage --> Keep them JSON so the other languages can read them once they support translations.<!-- @end-chisel-multilanguage -->
- `database/migrations/php/`: migrations, published with `publishesMigrations`.
- `public/`: assets, published to the application's `public/vendor/skeleton`.
- `src/php/src/Console/Commands/`: Artisan commands named `skeleton:<action>`.
- `src/php/tests/`: Pest tests on Orchestra Testbench.
- `src/php/pint.json`, `src/php/phpstan.neon.dist`, `src/php/phpunit.xml.dist`: tool configuration. The Composer scripts pass these paths to each tool.
- Root only, because their tools look nowhere else: `composer.json`, `testbench.yaml`, `workbench/`, and `resources/boost/`.

## Rules

- Keep package names, namespaces, config keys, and publish tags aligned with `:vendor_slug/:package_slug`, and name publish tags `:package_slug-*`.
- Declare strict types in every file, never call `dd`, `ddd`, or `exit`, and call `env` only in `src/php/config`; `src/php/tests/ArchTest.php` enforces these.
- Prefix everything that lands in an application's shared namespaces with the package name: environment variables, config keys, URLs, route names, command names, tables, publish tags, and view and asset namespaces.
- Keep PHPStan at level 7 or stricter, and keep 100% type coverage.
- Add runtime dependencies only when a feature needs them. Configure-only tools stay in `require-dev`.
- Never edit or rename a released migration. Change a released table with a new migration.

## Checks

```shell
composer lint
composer test
```

`composer test` runs PHPStan, the Pint check, type coverage, and the Pest suite. Use `composer build` and `composer serve` to try the package in the Testbench workbench.

## Releasing

Run the checks, then follow `package-release`.

## References

- https://laravel.com/docs/packages
<!-- @chisel-multilanguage -->
- `spec/SPEC.md`
<!-- @end-chisel-multilanguage -->
- `composer.json`
- `src/php/src/SkeletonServiceProvider.php`
- `src/php/tests/`
- `references/testing.md`
- `package-scaffold`, `package-release`

## Examples

- Add a setting: add the key to `src/php/config/skeleton.php` with an `env('SKELETON_<NAME>', ..)` default, test the merged value, document it in `src/php/README.md`<!-- @chisel-multilanguage -->, add it to the settings table in `spec/SPEC.md`, then add it to the other languages<!-- @end-chisel-multilanguage -->.
- Add a command: add `src/php/src/Console/Commands/<Name>Command.php` with a `skeleton:<action>` signature, list it in the provider's `commands([..])` inside the console guard, and test it with `$this->artisan(..)`.
- Add a table: add a timestamped migration to `database/migrations/php`, test that it runs<!-- @chisel-multilanguage -->, add the table to `spec/SPEC.md`, then add matching migrations for the other languages<!-- @end-chisel-multilanguage -->.

## Anti-Patterns

- Moving `composer.json`, `testbench.yaml`, or `workbench/` into `src/php`; Composer, Packagist, and Testbench only read them from the root.
- Calling `env()` outside config files.
<!-- @chisel-multilanguage -->
- Changing behavior in one language without updating `spec/SPEC.md`.
<!-- @end-chisel-multilanguage -->
