---
name: package-release
description: "Use this skill when preparing Laravel package releases for PHP, Rust, or Go: CHANGELOG.md updates, generated release notes, GitHub release workflows, version checks, tags, Packagist, crates.io, or Go module releases, release validation, or release automation changes. Never publish autonomously."
license: MIT
metadata:
  author: laravel
---

# Package Release

## Primary Goal

Prepare a safe release checklist and implementation for every language in the package without tagging, pushing, or publishing unless the user explicitly approves that action.

## Workflow

1. Review `CHANGELOG.md`, generated release notes config, GitHub release workflows, open diff, and pending package changes.
2. Pick the version. A breaking change (a removed public API, a renamed setting or environment variable, a changed migration) bumps the major version, or the minor version while it is `0.y.z`; anything else bumps the minor or patch version.
3. Follow the section below for each language the package ships, all from one `vX.Y.Z` tag<!-- @chisel-multilanguage -->, so the versions stay in step even when only one language changed<!-- @end-chisel-multilanguage -->.
4. Draft the tag and publish commands for the user to approve. Do not tag, push, or publish without explicit approval.

### PHP

1. Run the checks in `package-php`.
2. Packagist reads the root `composer.json` and publishes the tag, so no version field changes.
3. Check that `.gitattributes` keeps development files out of the Composer download after adding a root file.

### Rust

1. Run the checks in `package-rust`.
2. Set `version` in `Cargo.toml` to the tag's version: crates.io reads it from there, not from the tag.
3. Run `cargo package --allow-dirty --features laravel-rust/database-sqlite`, which builds the crate from its packaged files, and confirm that `cargo package --list` lists every file the crate compiles or embeds.
4. Run `cargo publish --dry-run --features laravel-rust/database-sqlite`.
5. After the tag, run `cargo publish --features laravel-rust/database-sqlite` from the root. A published version cannot be replaced, only yanked.

### Go

1. Run the checks in `package-go`.
2. The tag releases the module, since `go.mod` is in the root. From `v2` on, the module path in `go.mod` and every import needs a `/vN` suffix.
3. After the tag, request the version from the Go proxy so pkg.go.dev lists it: `GOPROXY=https://proxy.golang.org go list -m github.com/vendor-name/skeleton@vX.Y.Z`. A published version cannot be replaced, only retracted in `go.mod`.

## References

- `CHANGELOG.md`
- `.github/release.yml`
- `.github/workflows/update-changelog.yml`
- `composer.json`
- `Cargo.toml`
- `go.mod`

## Examples

- Prepare a release by checking changelog coverage, confirming generated release notes categories, running each language's checks, setting the crate version, and drafting the tag and publish commands for user approval.
- Update release notes grouping in `.github/release.yml` when a new label convention is added.

## Anti-Patterns

- Creating tags, pushing branches, or publishing releases without explicit approval.
- Skipping a language's checks before a release recommendation.
- Tagging a version that does not match `version` in `Cargo.toml`.
- Treating generated release notes as a replacement for meaningful `CHANGELOG.md` entries.
