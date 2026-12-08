# Testing the PHP Package

Prove package behavior with Pest 4/5 and Orchestra Testbench before or alongside the implementation.

## Workflow

1. Start with TDD: write the smallest failing test for the behavior, then make the smallest change that passes it.
2. Cover the happy path, the failure paths, and the edge cases a feature can meet.
3. Test observable behavior through the service provider, public classes, commands, routes, and published resources. Use arch tests in `src/php/tests/ArchTest.php` for broad constraints.
4. Iterate with `composer test:unit -- --filter <name>`, run `composer test:types` when types change, and run `composer test` before finishing.
<!-- @chisel-multilanguage -->
5. Name each test after the `spec/SPEC.md` rule it proves, with the same name the other languages use, such as `it('registers the service as a singleton')`.
<!-- @end-chisel-multilanguage -->

## Where Tests Go

- `src/php/tests/TestCase.php`: the Testbench base case, which registers the service provider.
- `src/php/tests/Pest.php`: binds `TestCase` to every test.
- `src/php/tests/Feature/`: feature tests for package behavior.
- `src/php/tests/ArchTest.php`: architecture rules, such as strict types and no `env()` outside config.

## Examples

- Config: assert the merged default, then set the environment variable, call `$this->refreshApplication()`, and assert the new value.
- Publishable resources: run `vendor:publish` with the package's tag, assert the target path exists, and delete it afterwards.
- Migrations: call `$this->loadMigrationsFrom(..)` and assert on the table with `assertDatabaseEmpty` or `assertDatabaseHas`.
- Commands: use `$this->artisan(..)->expectsOutputToContain(..)->assertSuccessful()`.
- Routes: send Testbench HTTP requests and assert the response. Check workbench behavior after `composer build` when needed.

## Anti-Patterns

- Deleting real package tests because they are inconvenient.
- Relying on smoke tests, or on assertions that cannot fail, when behavior needs assertions.
- Testing implementation details when observable behavior is available.
- Keeping throwaway scaffolding tests in the suite.
