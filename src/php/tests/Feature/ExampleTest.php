<?php

declare(strict_types=1);

/* @chisel-assets */
use Illuminate\Support\Facades\File;
/* @end-chisel-assets */
use VendorName\Skeleton\Skeleton;

it('registers the service as a singleton', function () {
    expect(app(Skeleton::class))->toBe(app(Skeleton::class));
});

/* @chisel-config */
it('merges the package config', function () {
    expect(config('skeleton.placeholder'))->toBe('default');
});

it('reads the package config from the environment', function () {
    $_ENV['SKELETON_PLACEHOLDER'] = 'custom';

    try {
        $this->refreshApplication();

        expect(config('skeleton.placeholder'))->toBe('custom');
    } finally {
        unset($_ENV['SKELETON_PLACEHOLDER']);
    }
});
/* @end-chisel-config */

/* @chisel-translations */
it('loads the package translations', function () {
    expect(app('translator')->has('Skeleton placeholder translation.'))->toBeTrue();
});
/* @end-chisel-translations */

/* @chisel-views */
it('renders the package views', function () {
    expect(view('skeleton::placeholder')->render())->toContain('Skeleton placeholder view.');
});
/* @end-chisel-views */

/* @chisel-commands */
it('registers the command', function () {
    $this->artisan('skeleton:placeholder')
        ->expectsOutputToContain('Skeleton placeholder command executed.')
        ->assertSuccessful();
});
/* @end-chisel-commands */

/* @chisel-assets */
it('publishes the package assets', function () {
    try {
        $this->artisan('vendor:publish', ['--tag' => 'skeleton-assets', '--force' => true])->assertSuccessful();

        expect(public_path('vendor/skeleton/app.css'))->toBeFile();
    } finally {
        File::deleteDirectory(public_path('vendor/skeleton'));
    }
});
/* @end-chisel-assets */

/* @chisel-migrations */
it('runs the package migrations', function () {
    $this->loadMigrationsFrom(__DIR__.'/../../../../database/migrations/php');

    $this->assertDatabaseEmpty('skeleton_placeholder');
});
/* @end-chisel-migrations */
