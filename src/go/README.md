<div align="center">
    <h1>:package_name for Laravel Go</h1>
</div>

<p align="center">
    <a href="https://pkg.go.dev/github.com/vendor-name/skeleton/src/go"><img src="https://pkg.go.dev/badge/github.com/vendor-name/skeleton/src/go.svg" alt="Go Reference"></a>
    <a href="https://github.com/:vendor_slug/:package_slug/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/:vendor_slug/:package_slug/go.yml?branch=main&label=Tests&style=flat-square"></a>
</p>

:package_description

This is the [Laravel Go](https://laravel.com/go) package for [:package_name](../../README.md).

## Installation

Add the module to your Laravel Go application:

```shell
go get github.com/vendor-name/skeleton/src/go
```

Then list the package in `bootstrap/app.go`:

```go
import (
	skeleton "github.com/vendor-name/skeleton/src/go"
	laravel "go.laravel.com"
)

func Options() laravel.Options {
	return laravel.Options{
		Packages: []laravel.Package{skeleton.New()},
		// ...
	}
}
```
<!-- @chisel-migrations -->

Then run the package's migrations along with your application's:

```shell
laravel migrate
```
<!-- @end-chisel-migrations -->

## Usage

<!-- Add a basic usage example here. -->
<!-- @chisel-config -->

## Configuration

| Variable | Default | Description |
| --- | --- | --- |
| `SKELETON_PLACEHOLDER` | `default` | A placeholder setting. |

You can also override the configuration in `bootstrap/app.go`:

```go
Packages: []laravel.Package{
	skeleton.New().Configure(func(cfg *skeleton.Config) {
		cfg.Placeholder = "custom"
	}),
},
```
<!-- @end-chisel-config -->
<!-- @chisel-views -->

## Views

The package's views are registered under the `skeleton` namespace. To customise one, copy it to `resources/views/vendor/skeleton/` in your application, such as `resources/views/vendor/skeleton/placeholder.html`.
<!-- @end-chisel-views -->
<!-- @chisel-assets -->

## Assets

The package's assets are served from `/vendor/skeleton/`. To replace one, put your own file in your application's `public/vendor/skeleton/` directory.
<!-- @end-chisel-assets -->
<!-- @chisel-commands -->

## Commands

```shell
laravel skeleton:placeholder
```
<!-- @end-chisel-commands -->

## Testing

```shell
go test ./...
```
