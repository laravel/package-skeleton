# :package_name for Laravel Rust

:package_description

This is the [Laravel Rust](https://laravel.com/rust) port of [:package_name](../../README.md).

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

## License

:package_name is open-sourced software licensed under the [MIT license](../../LICENSE.md).
