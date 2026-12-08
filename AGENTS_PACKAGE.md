# :package_name

This repository is a Laravel package. Keep the package focused, idiomatic, and easy for Laravel developers to install, test, and maintain.
<!-- @chisel-multilanguage -->

## Languages

The root is shaped like a Laravel package, and each shared folder holds one subfolder per language.

- `src/<language>`: code, tests, README, and tool configuration.
- `database/migrations/<language>`: migrations for the same tables in every language.
- `resources/views/<language>`: views, written per language because each uses its own template engine.
<!-- @chisel-assets -->
- `resources/dist`: the assets every package serves at `/vendor/:package_slug/`.
<!-- @end-chisel-assets -->
- `spec/SPEC.md`: the shared contract, with the settings, tables, and behavior every package implements. Change the spec first, then each package.
<!-- @end-chisel-multilanguage -->

## PHP Package
<!-- @chisel-multilanguage -->

Lives in `src/php`, with its tool configuration beside the code and tests, plus its folders in `database/migrations` and `resources/views`<!-- @chisel-translations --> and the JSON translations in `lang`<!-- @end-chisel-translations -->. `composer.json`, `testbench.yaml`, and `workbench` stay in the repository root because Composer and Testbench only look there<!-- @chisel-boost_skill -->, and so does `resources/boost`, for Boost<!-- @end-chisel-boost_skill -->.
<!-- @end-chisel-multilanguage -->

- Use Laravel-native package APIs and the existing service provider shape before adding abstractions.
- Keep package names, namespaces, Composer metadata, publish tags, documentation, and examples aligned with `:vendor_slug/:package_slug`.
- Keep tests focused on observable package behavior through public APIs, service provider wiring, commands, routes, published resources, and documentation promises.
- Full validation: `composer test`
- Formatting check: `composer lint:check`
- Static analysis: `composer analyse`
- Pest tests: `composer test:unit`
- Workbench build: `composer build`
- Workbench server: `composer serve`

## Rust Package

Lives in `src/rust`, laid out like a Laravel Rust application, plus its folders in `database/migrations` and `resources/views`. `Cargo.toml` sits in the root so the crate can read the shared folders.

- Validate with `cargo fmt --check && rustfmt --check --edition 2024 --config-path src/rust/rustfmt.toml database/migrations/rust/*.rs && cargo clippy --all-targets -- -D warnings && cargo test`. Formatting rules live in `src/rust/rustfmt.toml` and lint levels in `[lints]` in `Cargo.toml`.
- Keep `laravel-rust` at `default-features = false` and enable only the features the crate's own code uses; test-only features go in `[dev-dependencies]`.
- List every file an application compiles in `include` in `Cargo.toml`, and check that the packaged crate builds on its own with `cargo package --allow-dirty --features laravel-rust/database-sqlite`.<!-- @chisel-migrations --> `laravel-rust`'s `database` feature only compiles with a database driver, so the check enables SQLite; applications choose their own.<!-- @end-chisel-migrations -->

## Go Package

Lives in `src/go`: `Register` in the package's main file wires each part, and a part that needs its own imports gets its own file with a `register<Part>` function. The Go packages in `database/migrations/go` and `resources/views/go` hold the migrations and views. `go.mod` sits in the root so the module spans those folders, and `go.work` keeps Go from reading Composer's `vendor/`.

- Validate with `test -z "$(gofmt -l $(go list -f '{{.Dir}}' ./...))" && go vet ./... && go test -race ./...`. Fix formatting with `go fmt ./...`.
- Assign settings in `Register` instead of appending: Laravel may call it more than once.
- Go releases use the repository's `vX.Y.Z` tags.

## Conventions

- Add only the files and dependencies needed for the package behavior being implemented.
- Prefer explicit package code over helper abstractions unless the extension point is real.

## Local Skills

- `package-php`: use when changing the Laravel (PHP) package: `src/php`, `database/migrations/php`, `resources/views/php`, `composer.json`, checks, and Packagist releases.
- `package-scaffold`: use when adding PHP package capabilities or wiring them through the service provider, including commands, migrations, routes, config, views, translations, assets, middleware, publish tags, workbench files, and console-only behavior.
- `package-testing`: use when adding or changing PHP package tests with Pest 4/5 and Orchestra Testbench.
- `package-compatibility`: use when reviewing code, dependencies, or CI against the PHP and Laravel support matrix.
- `package-rust`: use when changing the Laravel Rust package: `src/rust`, `database/migrations/rust`, `resources/views/rust`, `Cargo.toml`, checks, and crates.io releases.
- `package-go`: use when changing the Laravel Go package: `src/go`, `database/migrations/go`, `resources/views/go`, `go.mod`, checks, and module releases.
- `package-release`: use when preparing changelog, release notes, tags, or GitHub release workflow changes.
- `package-generate-skill`: use when updating the bundled Boost skill from the PHP package implementation, README, and examples.
