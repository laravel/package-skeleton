# Package Skeleton

This repository is a Laravel package skeleton for building one package for Laravel (PHP), Laravel Rust, and Laravel Go from a single repository. No language is the primary one: each owns a directory under `src`, and the root holds only what they share. Preserve each framework's idiomatic package patterns, keep placeholders generic, and prefer the smallest package-specific change that keeps the skeleton useful after configuration.

## Layout

The root is shaped like a Laravel package, and each folder Laravel developers expect holds one subfolder per language:

- `src/php`, `src/rust`, `src/go`: each language's code, tests, README, and tool configuration: `pint.json` and `phpstan.neon.dist` for PHP, `rustfmt.toml` for Rust (lint levels live in the root `Cargo.toml`, the only place Cargo reads them). Go needs none: gofmt and `go vet` have no configuration. `src/php` also holds `config` and `routes`; Rust and Go settings are typed structs in code, so only PHP has config files.
- `database/migrations/{php,rust,go}`: each language's migrations for the same tables. `database/migrations/go` is a Go package named `migrations`.
- `resources/views/{php,rust,go}`: Blade, MiniJinja, and `html/template` views. `resources/views/go` is a Go package named `views` that embeds them.
- `resources/dist`: the assets every language serves at `/vendor/<package>/`. PHP publishes it, Rust embeds it, and `resources/dist.go` (Go package `resources`) embeds it for Go, because `//go:embed` cannot reach a parent directory or follow a symlink. Keep that Go file out of `resources/dist` itself, or PHP would publish it and Rust would serve it.
- `lang`: JSON translations (`lang/{locale}.json`). Only PHP loads them today; keep them JSON so Rust and Go can read the same files once they support translations.
- `spec/SPEC.md`: the settings, tables, and behavior every package implements.
- Manifests: `composer.json`, `Cargo.toml` (its `[lib]`, `[[test]]`, `build`, and `include` point into `src/rust` and the shared folders), and `go.mod` with `go.work`. `go.work` keeps Go from reading Composer's `vendor/` as Go vendoring; applications that install the module ignore it.
- `testbench.yaml`, `workbench`, and `resources/boost` stay in the root because Testbench and Boost only look there.

## Package Conventions

- Use each framework's native package APIs and the existing provider or package shape before adding abstractions.
- Keep `:author_name`, `:package_name`, `:vendor_slug`, and `:package_slug` placeholders intact until the package is configured.
- Treat `configure.sh` as a one-time bootstrap script, written in Bash with Perl for multi-line text edits so it needs no PHP or Composer: package authors run `bash configure.sh`, or `composer install` and the Laravel installer start it through `configure.php`, which finds Git for Windows' Bash and selects PHP for the installer unless it names a language. Configuring a package means replacing placeholders, pruning unselected languages, features, and tools, optionally creating a GitHub repository, and deleting the script after success.
- `--php`, `--rust`, and `--go` select languages the way feature flags select features: omitting all three keeps every language. A PHP-only package is moved back to the conventional layout (`src`, `config`, `tests`, `database/migrations`, `resources/views`, and the rest in the root); a package without PHP loses `composer.json` and everything Composer needs. Removing a language removes its subfolder from every shared folder.
- When changing package capabilities or maintenance tooling in the skeleton, keep all three languages, `spec/SPEC.md`, the configure language/feature/tool mappings, opt-in non-interactive flags, Composer metadata, `README_PACKAGE.md`, the per-language READMEs, `AGENTS_PACKAGE.md`, AI guidance, `AGENTS.md` as the skeleton guidance source, `AGENTS_PACKAGE.md` as the package guidance source, and `.agents/skills` as the canonical local skills source in sync. `configure.sh` generates package `README.md` and `AGENTS.md`, then links `CLAUDE.md` to `AGENTS.md` and `.claude` to `.agents`. The skeleton commits the same two links so Claude Code loads `.agents/skills` here too.
- Optional code and text sit between the same Chisel markers in every language: `/* @chisel-<feature> */` in PHP, Rust, and Go, and `<!-- @chisel-<feature> -->` in HTML and Markdown, including `spec/SPEC.md`, the READMEs, and `AGENTS_PACKAGE.md`. Text that only applies while the package has more than one language sits between `@chisel-multilanguage` markers, which a PHP-only package drops. `Cargo.toml`, workflows, and `.gitattributes` cannot hold markers, so `configure.sh` removes their feature lines by content. When a file gains markers, add it to `marked_files`; when a new shared folder gains a per-language subfolder, update `remove_language`, `flatten_php_package`, `Cargo.toml` `include`, and the workflow path filters.
- Write `skeleton` in Rust and Go files only where the package slug belongs. Use `vendor_name_skeleton` for the Rust crate identifier and `SKELETON` for the environment variable prefix. In `src/go`, `skeleton` becomes the Go package name after `package `, before `.Exported`, and as an import alias; everywhere else it becomes the slug.
- The skeleton itself keeps every feature, so each language must pass its own checks unconfigured, and a configured copy must pass them for any selection of languages and features. `.github/workflows/configure.yml` configures several selections and runs their checks; `configure.sh` deletes it from packages.
- Do not add runtime dependencies, generated files, or extra scaffold unless the package feature needs them.
- Keep temporary phase scaffold tests out of the final shipped test suite.

## Quick Commands

- PHP: `composer test` (`composer lint:check`, `composer analyse`, `composer test:unit`, `composer build`, `composer serve`)
- Rust: `cargo fmt --check && rustfmt --check --edition 2024 --config-path src/rust/rustfmt.toml database/migrations/rust/*.rs && cargo clippy --all-targets -- -D warnings && cargo test`
- Go: `test -z "$(gofmt -l $(go list -f '{{.Dir}}' ./...))" && go vet ./... && go test -race ./...` (fix formatting with `go fmt ./...`)

## Local Skills

- `package-php`: use when changing the Laravel (PHP) package: `src/php`, `database/migrations/php`, `resources/views/php`, `composer.json`, checks, and Packagist releases.
- `package-scaffold`: use when adding PHP package capabilities or wiring them through the service provider, including commands, migrations, routes, config, views, translations, assets, middleware, publish tags, workbench files, and console-only behavior.
- `package-testing`: use when adding or changing PHP package tests with Pest 4/5 and Orchestra Testbench.
- `package-compatibility`: use when reviewing code, dependencies, or CI against the PHP and Laravel support matrix.
- `package-rust`: use when changing the Laravel Rust package: `src/rust`, `database/migrations/rust`, `resources/views/rust`, `Cargo.toml`, checks, and crates.io releases.
- `package-go`: use when changing the Laravel Go package: `src/go`, `database/migrations/go`, `resources/views/go`, `go.mod`, checks, and module releases.
- `package-release`: use when preparing changelog, release notes, tags, or GitHub release workflow changes.
- `package-generate-skill`: use when updating the bundled Boost skill from the PHP package implementation, README, and examples.
- `skeleton-development`: use when changing this skeleton repository itself, including placeholders, configure flow, temporary phase tests, or scaffold-wide conventions.
