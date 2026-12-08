use laravel::console::{Console, command};

/// Placeholder command shipped by the package skeleton.
#[command("skeleton:placeholder")]
pub async fn placeholder(console: &mut Console) {
    console.line("Skeleton placeholder command executed.");
}
