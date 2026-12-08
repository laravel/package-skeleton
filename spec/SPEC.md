# :package_name Behavior Spec

Every package in this repository (`src/php`, `src/rust`, `src/go`) implements this spec. Change the spec first, then bring each package in line with it.

## Settings

| Setting | Environment variable | Default |
| --- | --- | --- |
| Placeholder | `SKELETON_PLACEHOLDER` | `default` |

## Database

| Table | Columns |
| --- | --- |
| `skeleton_placeholder` | `id`, `created_at`, `updated_at` |

Every package reads and writes the same tables, so one database can serve applications in any language.

## Behavior

<!-- Describe what the package does, one rule per line, in terms that do not depend on a language. -->

- The package registers its main service as a singleton.
- The `skeleton:placeholder` command prints `Skeleton placeholder command executed.`
- The `skeleton::placeholder` view renders `Skeleton placeholder view.`
- The package serves `resources/dist` at `/vendor/skeleton/`.
