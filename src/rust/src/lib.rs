/* @chisel-config */
mod config;
/* @end-chisel-config */
/* @chisel-commands */
mod console;
/* @end-chisel-commands */
mod provider;
/* @chisel-routes */
mod routes;
/* @end-chisel-routes */
mod service;

/* @chisel-config */
pub use config::SkeletonConfig;
/* @end-chisel-config */
pub use provider::SkeletonServiceProvider;
pub use service::Skeleton;
