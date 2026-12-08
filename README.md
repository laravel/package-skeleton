# Laravel Package Skeleton

A starter template for building beautiful Laravel packages for [Laravel](https://laravel.com/docs/packages), [Laravel Rust](https://laravel.com/rust/docs/packages), and [Laravel Go](https://laravel.com/go/docs/packages) from one repository.

## Introduction

This skeleton provides everything you need to start building a Laravel package in PHP, Rust, Go, or all three. Each language comes pre-configured with the same parts: a service provider (or Go package), a configuration setting, a route file, a view, a console command, a migration, shared assets, and tests that prove each one works. PHP also ships translations, a facade, a Laravel Boost skill, Larastan, Pint, and a Testbench workbench.

An interactive configuration script personalizes the skeleton during `composer install`, setting up your names and keeping only the languages and features you need.

## Layout

The root is shaped like a Laravel package, and each folder you expect holds one subfolder per language:

| Path | What it holds |
| --- | --- |
| `src/php`, `src/rust`, `src/go` | Each language's code, tests, README, and tool configuration. `src/php` also holds `config` and `routes`. |
| `database/migrations/{php,rust,go}` | Each language's migrations for the same tables. |
| `resources/views/{php,rust,go}` | Blade, MiniJinja, and Go `html/template` views. |
| `resources/dist` | Assets every language serves. |
| `lang` | JSON translations. PHP loads them today; JSON keeps them readable by Rust and Go once they support translations. |
| `spec/SPEC.md` | The settings, tables, and behavior every language implements. |
| `composer.json`, `Cargo.toml`, `go.mod` | Each language's manifest, in the root so every language can read the shared folders. |

If you keep only PHP, the configuration script moves everything back to the conventional Laravel package layout.

## Getting Started

Press the **Use this template** button at the top of this repository to create your package, or clone it directly:

```bash
git clone https://github.com/laravel/package-skeleton.git my-package
cd my-package
```

Then, run the interactive configuration script. It needs only Bash and Perl, which ship with macOS, Linux, and Git for Windows, so you can configure a Rust or Go package without installing PHP:

```bash
bash configure.sh
```

For a PHP package, `composer install` also starts the script automatically, and `laravel package my-package` from the [Laravel installer](https://github.com/laravel/installer) clones the skeleton and configures a PHP package in one step.

Once configured, verify everything is working with each language you kept:

```bash
composer test
cargo test
go test ./...
```

You may also boot the included workbench application to test your package end-to-end:

```bash
composer serve
```

The workbench app will be available at `http://localhost:8000`.

## Non-Interactive Configuration

The configuration script supports non-interactive mode for CI or scripted setups. Pass `--no-interaction` along with any metadata options you'd like to prefill:

```bash
bash configure.sh --no-interaction --php --rust --config --routes
```

Non-interactive mode also activates automatically when the `COMPOSER_NO_INTERACTION=1` environment variable is set, when an AI agent is detected, or when standard input is not an interactive terminal.

Languages work like features: omitting `--php`, `--rust`, and `--go` includes every language, while passing specific flags includes only those languages. Omitting feature flags includes every package feature; passing specific flags includes only those features. Tools work the same way: omitting tool flags such as `--dependabot` or `--changelog` includes every tool, while passing specific flags includes only those tools.

Since the default package description is empty, passing `--package-description` is recommended so the generated `composer.json` is ready to publish.

Non-interactive runs print a single line of JSON describing the result, including the resolved metadata, selected features and tools, and any manual follow-up steps. Invalid metadata options fail with a JSON error before any files are changed.

During configuration, `README_PACKAGE.md` and `AGENTS_PACKAGE.md` are customized and moved to `README.md` and `AGENTS.md`, replacing the skeleton files. The script also links `CLAUDE.md` to `AGENTS.md` and `.claude` to `.agents` so both agent formats share the same guidance.

## After Setup

A few GitHub settings need your attention after creating your package repository:

- Review Dependabot pull requests before merging — this skeleton does not include an automatic merge workflow.
- Create release-note labels: `breaking`, `enhancement`, `bug`, `documentation`, `dependencies`, `maintenance`, `skip-changelog`, and `duplicate`.
- Review branch protection for `main` — changelog automation requires GitHub Actions to commit to `CHANGELOG.md` after a release.

No additional repository secrets are required; the included workflows use GitHub's built-in `GITHUB_TOKEN`.
