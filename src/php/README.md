<div align="center">
    <h1>:package_name for Laravel</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/:vendor_slug/:package_slug"><img src="https://img.shields.io/packagist/v/:vendor_slug/:package_slug.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/:vendor_slug/:package_slug"><img src="https://img.shields.io/packagist/php-v/:vendor_slug/:package_slug.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/:vendor_slug/:package_slug"><img src="https://badge.laravel.cloud/badge/:vendor_slug/:package_slug?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/:vendor_slug/:package_slug/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/:vendor_slug/:package_slug/php.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/:vendor_slug/:package_slug"><img src="https://img.shields.io/packagist/dt/:vendor_slug/:package_slug.svg?style=flat-square" alt="Total Downloads"></a>
</p>

:package_description

This is the [Laravel](https://laravel.com) package for [:package_name](../../README.md).

## Installation

Install the package with Composer:

```shell
composer require :vendor_slug/:package_slug
```
<!-- @chisel-migrations -->

Then publish and run the package's migrations:

```shell
php artisan vendor:publish --tag=":package_slug-migrations"
php artisan migrate
```
<!-- @end-chisel-migrations -->

## Usage

<!-- Add a basic usage example here. -->
<!-- @chisel-config -->

## Configuration

| Variable | Default | Description |
| --- | --- | --- |
| `SKELETON_PLACEHOLDER` | `default` | A placeholder setting. |

You can also publish the configuration file to `config/:package_slug.php`:

```shell
php artisan vendor:publish --tag=":package_slug-config"
```
<!-- @end-chisel-config -->
<!-- @chisel-translations -->

## Translations

The package's JSON translations are loaded automatically. To change a line, add its key to your application's `lang/{locale}.json`:

```json
{
    "Skeleton placeholder translation.": "Your translation."
}
```
<!-- @end-chisel-translations -->
<!-- @chisel-views -->

## Views

The package's views are registered under the `:package_slug` namespace. To customise one, publish the views to `resources/views/vendor/:package_slug`:

```shell
php artisan vendor:publish --tag=":package_slug-views"
```
<!-- @end-chisel-views -->
<!-- @chisel-assets -->

## Assets

The package's assets are served from `/vendor/:package_slug/` once they are published to your application's `public/vendor/:package_slug` directory:

```shell
php artisan vendor:publish --tag=":package_slug-assets"
```
<!-- @end-chisel-assets -->
<!-- @chisel-commands -->

## Commands

```shell
php artisan skeleton:placeholder
```
<!-- @end-chisel-commands -->

## Testing

```shell
composer test
```
