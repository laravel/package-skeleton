# :package_name Behavior Spec

Every package in `src` implements this spec. Change the spec first, then bring each package in line with it.
<!-- @chisel-config -->

## Settings

| Setting | Environment variable | Default |
| --- | --- | --- |
| Placeholder | `SKELETON_PLACEHOLDER` | `default` |
<!-- @end-chisel-config -->
<!-- @chisel-migrations -->

## Database

| Table | Columns |
| --- | --- |
| `skeleton_placeholder` | `id`, `created_at`, `updated_at` |

Every package reads and writes the same tables, so one database can serve applications in any language.
<!-- @end-chisel-migrations -->

## Behavior

<!-- Describe what the package does, one rule per line, in terms that do not depend on a language. -->

- The package registers its main service as a singleton.
<!-- @chisel-commands -->
- The `skeleton:placeholder` command prints `Skeleton placeholder command executed.`
<!-- @end-chisel-commands -->
<!-- @chisel-views -->
- The `skeleton::placeholder` view renders `Skeleton placeholder view.`
<!-- @end-chisel-views -->
<!-- @chisel-assets -->
- The package serves `resources/dist` at `/vendor/skeleton/`.
<!-- @end-chisel-assets -->
