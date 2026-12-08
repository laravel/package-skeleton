use laravel::container::singleton;

#[derive(Debug, Default)]
pub struct Skeleton;

#[singleton]
async fn make() -> laravel::Result<Skeleton> {
    Ok(Skeleton)
}
