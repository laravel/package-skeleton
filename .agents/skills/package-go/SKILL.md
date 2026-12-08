---
name: package-go
description: "Use this skill when changing the Laravel Go package: code in src/go, its migrations in database/migrations/go, views in resources/views/go, the root go.mod, tests, or checks. Do not use for the packages in other languages."
license: MIT
metadata:
  author: laravel
---

# Package Go

## Primary Goal

Keep the Laravel Go module a small, idiomatic Laravel Go package that behaves as `spec/SPEC.md` says, and stays in step with the other languages.

## Workflow

1. Read `spec/SPEC.md`. If the change alters behavior, settings, or tables, update the spec and note which other languages need the same change.
2. Read the framework docs for the installed version in `$(go env GOMODCACHE)/go.laravel.com@<version>/docs/` (start with `packages.md`) instead of answering from memory; the framework changes between minor versions.
3. Put each kind of code where *Where Things Go* says: `Register` wires each part, and a part that needs its own imports gets its own file with a `register<Part>` function.
4. Test it as `references/testing.md` describes, then run the checks below from the repository root, where `go.mod` lives.

## Where Things Go

- `src/go/skeleton.go`: `Skeleton`, the package: `New`, `From`, `Configure`, `Config`, and `Register`, which reads `Config` from `app.Env()` and registers the package as a service.
- `src/go/routes.go`: routes, added with `app.Web`, `app.API` for routes under `/api`, or `app.Bare` for webhooks.
- `resources/views/go/`: package `views`, `html/template` views embedded in `views.Files` and registered by `src/go/views.go` under the `skeleton::` namespace.
- `database/migrations/go/`: package `migrations`, one file per migration, each listed in `migrations.All` with a timestamped name and registered by `src/go/migrations.go`.
- `public/`: assets shared with every language, embedded by the root `public.go` and served by `src/go/assets.go` at `/vendor/skeleton/<path>`.
- `src/go/command.go`: command types with `Name`, `Description`, and `Run`, named `skeleton:<action>`.
- `src/go/helpers_test.go`: `newApp`, which builds a fresh application with the package installed for each test.

## Rules

- Assign settings and lists in `Register` instead of appending. Laravel may call it more than once on the same value.
- Prefix everything that lands in an application's shared namespaces with the package name: environment variables, URLs, route names, command names, tables, and view and asset namespaces.
- `//go:embed` cannot reach a parent directory or follow a symlink, so a file that embeds sits beside or above what it embeds. Keep Go files out of `public` itself, or PHP would publish them and Rust would serve them.
- Keep `go.work` in the root: without it, Go reads Composer's `vendor/` as Go vendoring and refuses to build.
- Never call `fmt.Print*`, `os.Exit`, or `os.Getenv`. Write to the `console.Console` a command receives, return errors, and read settings from `app.Env()`.
- Never edit or rename a released migration. Change a released table with a new migration.

## Checks

```shell
test -z "$(gofmt -l $(go list -f '{{.Dir}}' ./...))"
go vet ./...
go test -race ./...
```

Go has one fixed format, so there is no formatter configuration. Fix formatting with `go fmt ./...`.

## Releasing

Run the checks, then follow `package-release`.

## References

- https://laravel.com/go/docs/packages
- `spec/SPEC.md`
- `go.mod`
- `src/go/skeleton.go`
- `references/testing.md`
- `src/go/helpers_test.go`

## Examples

- Add a setting: add a field to `Config`, read it from `app.Env()` in `Register`, test the default and an override with `laraveltest.Env(..)`, document it in `src/go/README.md`, and keep it in the settings table in `spec/SPEC.md`.
- Add a command: add a type with `Name`, `Description`, and `Run`, register it with `app.Commands` in `Register`, and test it with `newApp(t).Command(..)`.
- Add a table: add a timestamped file to `database/migrations/go/` with a function that calls `schema.Create`, list it in `migrations.All`, test it with `newApp(t).AssertDatabaseEmpty(..)`, and add the table to `spec/SPEC.md`.

## Anti-Patterns

- Sharing one application between tests instead of calling `newApp(t)`.
- Copying shared assets into `src/go` instead of embedding `public`.
- Changing behavior in one language without updating `spec/SPEC.md`.
