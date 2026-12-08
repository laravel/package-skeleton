use laravel::config::Section;

#[derive(Debug, Clone, Section)]
pub struct SkeletonConfig {
    #[env("SKELETON_PLACEHOLDER", default = "default")]
    pub placeholder: String,
}
