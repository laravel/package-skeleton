<div align="center">
    <h1>:package_name for Laravel Rust</h1>
</div>

<p align="center">
    <a href="https://crates.io/crates/vendor-name-skeleton"><img src="https://img.shields.io/crates/v/vendor-name-skeleton.svg?style=flat-square" alt="Crates.io"></a>
    <a href="https://github.com/:vendor_slug/:package_slug/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/:vendor_slug/:package_slug/rust.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://crates.io/crates/vendor-name-skeleton"><img src="https://img.shields.io/crates/d/vendor-name-skeleton.svg?style=flat-square" alt="Total Downloads"></a>
</p>

:package_description

This is the [Laravel Rust](https://laravel.com/rust) package for [:package_name](../../README.md).

## Installation

Add the crate to your Laravel Rust application:

```shell
cargo add vendor-name-skeleton
```

Then register the service provider in `src/app.rs`:

```rust
Application::configure()
    .with_providers(|providers| {
        providers.add(vendor_name_skeleton::SkeletonServiceProvider);
    })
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

You can also override the configuration in `src/app.rs`:

```rust
Application::configure()
    .with_config(|config, _| {
        config.section_mut::<vendor_name_skeleton::SkeletonConfig>().placeholder = "custom".into();
    })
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
cargo test
```
