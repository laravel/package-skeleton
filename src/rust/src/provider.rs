/* @chisel-config */
use laravel::config::{Config, Env};
/* @end-chisel-config */
use laravel::container::Registrar;
use laravel::foundation::ServiceProvider;

/* @chisel-routes */
use crate::routes;

/* @end-chisel-routes */
/* @chisel-migrations */
laravel::db::migrations!(fn migrations = "database/migrations/rust");

/* @end-chisel-migrations */
#[derive(Debug)]
pub struct SkeletonServiceProvider;

impl ServiceProvider for SkeletonServiceProvider {
    /* @chisel-config */
    fn config(&self, config: &mut Config, env: &Env) {
        config.discover(env!("CARGO_CRATE_NAME"), env);
    }

    /* @end-chisel-config */
    /// Register any application services.
    fn register(&self, app: &mut Registrar) {
        app.discover(env!("CARGO_CRATE_NAME"));
        /* @chisel-routes */

        app.routing().web(routes::web::routes);
        /* @end-chisel-routes */
        /* @chisel-views */

        app.views()
            .namespace("skeleton", laravel::embed!("resources/views/rust"));
        /* @end-chisel-views */
        /* @chisel-assets */

        app.routing()
            .assets("skeleton", laravel::embed!("resources/dist"));
        /* @end-chisel-assets */
        /* @chisel-migrations */

        app.migrations().add(migrations());
        /* @end-chisel-migrations */
    }
}
