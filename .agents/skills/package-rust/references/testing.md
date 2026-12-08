# Testing the Rust Package

Prove package behavior with `#[laravel::test]` integration tests that boot an application with the package installed.

## Workflow

1. Start with TDD: write the smallest failing test for the behavior, then make the smallest change that passes it.
2. Cover the happy path, the failure paths, and the edge cases a feature can meet.
3. Test observable behavior through the public API: resolved services, config sections, HTTP responses, commands, views, and the database.
4. Iterate with `cargo test <name>`, and run every check in `package-rust` before finishing.
5. Name each test after the `spec/SPEC.md` rule it proves, with the same name the other languages use, such as `it_registers_the_service_as_a_singleton`.

## Where Tests Go

- `src/rust/tests/package.rs`: integration tests. `configure()` builds the application with the package provider, and `create()` boots it for `#[laravel::test(app = create)]`.
- A new test file needs its own `[[test]]` entry in `Cargo.toml`, because Cargo only discovers tests in a root `tests/` folder.

## Examples

- Config: assert `app.config().section::<SkeletonConfig>()`, then build a second application with `configure().with_envs([..]).create()` and assert the override.
- Services: resolve a service twice with `app.resolve::<T>().await` and compare the two with `std::ptr::eq` to prove it is a singleton.
- HTTP and assets: `app.get("/vendor/skeleton/app.css").await.assert_ok()`.
- Commands: `app.command("skeleton:<action>").await.assert_successful().assert_output_contains(..)`.
- Views: render with `laravel::view(..).render()` and assert on the HTML.
- Migrations: use the SQLite in-memory database from `configure()`, then assert with `app.assert_database_empty(..)`.

## Anti-Patterns

- Asserting on a value the test itself constructed, which cannot fail.
- Testing private modules instead of the crate's public API.
- Enabling test-only `laravel-rust` features in `[dependencies]` instead of `[dev-dependencies]`.
