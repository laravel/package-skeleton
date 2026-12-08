---
name: package-rust
description: "Use this skill when changing the Laravel Rust package: code in src/rust, its migrations in database/migrations/rust, views in resources/views/rust, the root Cargo.toml, checks, or a crates.io release. Do not use for the packages in other languages."
license: MIT
metadata:
  author: laravel
---

# Package Rust

## Primary Goal

Keep the Laravel Rust crate a small, idiomatic Laravel Rust package that behaves as `spec/SPEC.md` says, and stays in step with the PHP and Go packages.

## Workflow

1. Read `spec/SPEC.md`. If the change alters behavior, settings, or tables, update the spec and note which other languages need the same change.
2. Read the framework docs for the installed version in `~/.cargo/registry/src/*/laravel-rust-<version>/docs/` (start with `packages.md`) instead of answering from memory; the framework changes between minor versions.
3. Put each kind of code where *Where Things Go* says, and declare every new module in `src/rust/src/lib.rs`. Rust skips a file no `mod` line names, so `discover` never sees it.
4. Test it through the public API in `src/rust/tests/package.rs`, then run the checks below from the repository root, where `Cargo.toml` lives.

## Where Things Go

- `src/rust/src/provider.rs`: the service provider. It only registers the package's parts.
- `src/rust/src/service.rs`: `Skeleton`, the main service, registered with `#[singleton]`.
- `src/rust/src/config.rs`: `#[derive(Section)]` settings read from `SKELETON_*` variables and loaded by `config.discover`.
- `src/rust/src/routes/web.rs`: routes, registered with `app.routing().web(..)`. Put stateless API routes in `src/rust/src/routes/api.rs`, registered with `app.routing().api(..)`.
- `resources/views/rust/`: MiniJinja views under the `skeleton::` namespace.
- `database/migrations/rust/`: one `migrate` function per timestamped file, embedded by `laravel::db::migrations!`.
- `resources/dist/`: assets shared with every language, embedded with `embed!` and served at `/vendor/skeleton/<path>`.
- `src/rust/src/console/`: `#[command("skeleton:<action>")]` functions, registered by `app.discover`.
- `src/rust/tests/package.rs`: integration tests with `#[laravel::test]`. A new test file needs its own `[[test]]` entry in `Cargo.toml`, because Cargo only discovers tests in a root `tests/` folder.
- `src/rust/rustfmt.toml` and `[lints]` in `Cargo.toml`: formatter and lint configuration. Cargo only reads lint levels from the manifest.

## Rules

- Keep `laravel-rust` at `default-features = false` in `[dependencies]`. Cargo unifies features, so every feature enabled here is forced on every application. Features only tests need go in `[dev-dependencies]`.
- Prefix everything that lands in an application's shared namespaces with the package name: environment variables, URLs, command names, tables, and view and asset namespaces.
- Make handlers and anything an application may name `pub`.
- List every file an application compiles in `include` in `Cargo.toml`, with a leading `/`; `embed!` and `migrations!` read them, relative to the root `Cargo.toml`, when an application builds the published crate.
- Never call `dbg!`, `todo!`, `unimplemented!`, `std::process::exit`, or `println!`; the `[lints]` table rejects them, like the PHP architecture tests.
- Never edit or rename a released migration. Change a released table with a new migration.

## Checks

```shell
cargo fmt --check
rustfmt --check --edition 2024 --config-path src/rust/rustfmt.toml database/migrations/rust/*.rs
cargo clippy --all-targets -- -D warnings
cargo test
```

`cargo fmt` only formats files reachable through `mod` declarations, so migrations are checked with `rustfmt` directly.

## Releasing

1. While the version is `0.y.z`, a breaking change (a removed public item, a renamed environment variable, a changed migration) bumps `y`; anything else bumps `z`. Set it in `Cargo.toml`.
2. Run the checks, then `cargo package --allow-dirty --features laravel-rust/database-sqlite`, which builds the crate from its packaged files, and confirm `cargo package --list` it lists every file in `src/rust/`, `database/migrations/rust/`, `resources/views/rust/`, and `resources/dist/`.
3. Run `cargo publish --dry-run --features laravel-rust/database-sqlite`.
4. Ask before running `cargo publish --features laravel-rust/database-sqlite`. A published version cannot be replaced, only yanked.

## References

- https://laravel.com/rust/docs/packages
- `spec/SPEC.md`
- `Cargo.toml`
- `src/rust/src/provider.rs`
- `src/rust/tests/package.rs`

## Examples

- Add a setting: add a field with `#[env("SKELETON_<NAME>", default = ..)]` to `SkeletonConfig`, test the default and an override with `configure().with_envs([..])`, document it in `src/rust/README.md`, and keep it in the settings table in `spec/SPEC.md`.
- Add a command: add `src/rust/src/console/<action>.rs` with a `#[command("skeleton:<action>")]` function, declare it in `src/rust/src/console/mod.rs`, and test it with `app.command(..)`.

## Anti-Patterns

- Enabling default `laravel-rust` features in `[dependencies]`.
- Adding a file an application needs without adding it to `include`.
- Changing behavior in one language without updating `spec/SPEC.md`.
