/* @chisel-views */
use std::collections::HashMap;

/* @end-chisel-views */
use laravel::foundation::ApplicationBuilder;
use laravel::testing::prelude::*;
/* @chisel-config */
use vendor_name_skeleton::SkeletonConfig;
/* @end-chisel-config */
use vendor_name_skeleton::{Skeleton, SkeletonServiceProvider};

fn configure() -> ApplicationBuilder {
    Application::configure()
        .for_testing(env!("CARGO_MANIFEST_DIR"))
        .with_providers(|providers| {
            providers.add(SkeletonServiceProvider);
        })
        /* @chisel-migrations */
        .with_envs([
            ("DB_CONNECTION", "sqlite"),
            ("DATABASE_URL", "sqlite::memory:"),
        ])
        .refresh_database()
    /* @end-chisel-migrations */
}

fn create() -> Application {
    configure().create()
}

#[laravel::test(app = create)]
async fn it_registers_the_service_as_a_singleton(app: Application) {
    let first = app.resolve::<Skeleton>().await;
    let second = app.resolve::<Skeleton>().await;

    assert!(std::ptr::eq(&*first, &*second));
}
/* @chisel-config */

#[laravel::test(app = create)]
async fn it_merges_the_package_config(app: Application) {
    assert_eq!(
        app.config().section::<SkeletonConfig>().placeholder,
        "default"
    );
}

#[laravel::test]
async fn it_reads_the_package_config_from_the_environment() {
    let app = configure()
        .with_envs([("SKELETON_PLACEHOLDER", "custom")])
        .create();

    assert_eq!(
        app.config().section::<SkeletonConfig>().placeholder,
        "custom"
    );
}
/* @end-chisel-config */
/* @chisel-views */

#[laravel::test(app = create)]
async fn it_renders_the_package_views(_app: Application) {
    let html = laravel::view("skeleton::placeholder", HashMap::<String, String>::new())
        .render()
        .unwrap();

    assert!(html.as_str().contains("Skeleton placeholder view."));
}
/* @end-chisel-views */
/* @chisel-commands */

#[laravel::test(app = create)]
async fn it_registers_the_command(app: Application) {
    app.command("skeleton:placeholder")
        .await
        .assert_successful()
        .assert_output_contains("Skeleton placeholder command executed.");
}
/* @end-chisel-commands */
/* @chisel-assets */

#[laravel::test(app = create)]
async fn it_serves_the_package_assets(app: Application) {
    app.get("/vendor/skeleton/app.css")
        .await
        .assert_ok()
        .assert_header("content-type", "text/css");
}
/* @end-chisel-assets */
/* @chisel-migrations */

#[laravel::test(app = create)]
async fn it_runs_the_package_migrations(app: Application) {
    app.assert_database_empty("skeleton_placeholder").await;
}
/* @end-chisel-migrations */
