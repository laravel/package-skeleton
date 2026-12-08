# Contribution Guide

Thank you for considering contributing to :package_name! Please review the following guidelines before submitting a pull request.

For significant changes, please open an issue first so we can discuss the approach.

## Process

1. Fork the project
2. Create a new branch
3. Code, test, commit, and push
4. Open a pull request detailing your changes

## Guidelines

- Run the checks for the code you change, below, before opening a pull request.
- Send a coherent commit history, making sure each commit in your pull request is meaningful.
- You may need to [rebase](https://git-scm.com/book/en/v2/Git-Branching-Rebasing) to avoid merge conflicts.
- Please remember that we follow [SemVer](http://semver.org/).

## Checks

- PHP: run `composer install`, then `composer test`. Fix formatting with `composer lint`.
- Rust: run `cargo fmt --check`, `cargo clippy --all-targets -- -D warnings`, and `cargo test`. Fix formatting with `cargo fmt`.
- Go: run `go vet ./...` and `go test -race ./...`. Fix formatting with `go fmt ./...`.
