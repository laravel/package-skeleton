# Testing the Go Package

Prove package behavior with `laraveltest`, which boots an application with the package installed for each test.

## Workflow

1. Start with TDD: write the smallest failing test for the behavior, then make the smallest change that passes it.
2. Cover the happy path, the failure paths, and the edge cases a feature can meet.
3. Test observable behavior through the public API from the external `skeleton_test` package: services, config, HTTP responses, commands, views, and the database.
4. Iterate with `go test -race -run <Name> ./src/go/`, and run every check in `package-go` before finishing.
5. Name each test after the `spec/SPEC.md` rule it proves, with the same name the other languages use, such as `TestItRegistersTheServiceAsASingleton`.

## Where Tests Go

- `src/go/helpers_test.go`: `newApp(t, ..)`, which builds a fresh application with the package, an in-memory SQLite database, and any extra `laraveltest` options.
- `src/go/skeleton_test.go`: the package's tests. Add a `<part>_test.go` file when one part grows its own group of tests.

## Examples

- Config: assert `skeleton.From(newApp(t).Context()).Config()`, then call `newApp(t, laraveltest.Env(..))` and assert the override.
- HTTP and assets: `newApp(t).Get("/vendor/skeleton/app.css").AssertOK()`.
- Commands: `newApp(t).Command("skeleton:<action>").AssertSuccessful().AssertOutputContains(..)`.
- Views: render with `view.Render(ctx, "skeleton::<name>", data)` and assert on the HTML.
- Migrations: `newApp(t).AssertDatabaseEmpty("<table>")`, since `newApp` refreshes the database.

## Anti-Patterns

- Sharing one application between tests instead of calling `newApp(t)`.
- Testing unexported identifiers from an internal test package instead of the public API.
- Skipping `-race`: Laravel Go serves requests concurrently.
