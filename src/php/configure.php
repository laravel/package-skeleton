#!/usr/bin/env php
<?php

declare(strict_types=1);

use Laravel\AgentDetector\AgentDetector;
use Laravel\Chisel\Chisel;
use Laravel\Prompts\Elements\Element;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

use function Laravel\Prompts\callout;
use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\outro;
use function Laravel\Prompts\select;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;
use function Laravel\Prompts\warning;

trait FormatsStrings
{
    private function slug(string $value): string
    {
        return trim(
            strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', $value)),
            '-',
        );
    }

    private function studly(string $value): string
    {
        return str_replace(
            ' ',
            '',
            ucwords(str_replace(['-', '_'], ' ', $value)),
        );
    }

    private function headline(string $value): string
    {
        return ucwords(str_replace(['-', '_'], ' ', $value));
    }

    private function snake(string $value): string
    {
        return str_replace('-', '_', $this->slug($value));
    }
}

trait InteractsWithGitHub
{
    protected array $existingCommands = [];

    protected ?string $ghUsername = null;

    protected ?bool $ghAuthenticated = null;

    private function commandExists(string $command): bool
    {
        if (isset($this->existingCommands[$command])) {
            return $this->existingCommands[$command];
        }

        [$check, $devnull] = match (PHP_OS_FAMILY) {
            'Windows' => ['where', 'NUL'],
            default => ['command -v', '/dev/null'],
        };

        $result = shell_exec(
            sprintf('%s %s 2> %s', $check, escapeshellarg($command), $devnull),
        );

        $this->existingCommands[$command] = trim((string) $result) !== '';

        return $this->existingCommands[$command];
    }

    private function ghIsAuthenticated(): bool
    {
        if ($this->ghAuthenticated !== null) {
            return $this->ghAuthenticated;
        }

        if (! $this->commandExists('gh')) {
            return $this->ghAuthenticated = false;
        }

        $result = $this->runCommand(
            ['gh', 'auth', 'status'],
            getcwd() ?: __DIR__,
        );

        return $this->ghAuthenticated = $result['success'];
    }

    private function ghRepoExists(string $repo): bool
    {
        if (! $this->ghIsAuthenticated()) {
            return false;
        }

        $result = $this->runCommand(
            ['gh', 'repo', 'view', $repo, '--json', 'name'],
            getcwd() ?: __DIR__,
        );

        return $result['success'];
    }

    private function ghUsername(): ?string
    {
        if ($this->ghUsername !== null) {
            return $this->ghUsername;
        }

        if (! $this->commandExists('gh') || ! $this->ghIsAuthenticated()) {
            return null;
        }

        $result = $this->runCommand(
            ['gh', 'api', 'user', '--jq', '.login'],
            getcwd() ?: __DIR__,
        );

        if (! $result['success']) {
            return null;
        }

        return $this->ghUsername = $result['output'];
    }

    /**
     * @param  list<string>  $command
     * @return array<string, mixed>
     */
    private function runGitHubCommand(array $command, mixed $runner): array
    {
        return is_callable($runner)
            ? $runner($command)
            : $this->runCommand($command);
    }

    /**
     * @param  list<string>  $command
     * @return array{success: bool, output: string}
     */
    private function runCommand(array $command, ?string $cwd = null): array
    {
        $cwd ??= $this->rootDir;

        $process = proc_open(
            implode(' ', array_map('escapeshellarg', $command)),
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            $cwd,
        );

        if (! is_resource($process)) {
            return ['success' => false, 'output' => 'Unable to start process.'];
        }

        $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [
            'success' => proc_close($process) === 0,
            'output' => trim((string) $output),
        ];
    }
}

class Metadata
{
    use FormatsStrings, InteractsWithGitHub;

    protected array $data = [];

    protected ArgvInput $input;

    public function __construct(protected string $rootDir)
    {
        //
    }

    public function collect(): void
    {
        foreach ($this->fields() as $key => $field) {
            $this->data[$key] = text(
                $field['label'],
                default: $field['default'](),
                required: true,
                hint: $field['hint'],
                validate: $field['validate'] ?? null,
            );
        }
    }

    public function setInput(ArgvInput $input): void
    {
        $this->input = $input;
    }

    public function packageName(): string
    {
        return $this->data['package_name'];
    }

    public function packageNameHuman(): string
    {
        return $this->data['package_name_human'];
    }

    public function packageDescription(): string
    {
        return $this->data['package_description'];
    }

    public function vendorSlug(): string
    {
        return explode('/', $this->data['package_name'])[0];
    }

    public function packageSlug(): string
    {
        return explode('/', $this->data['package_name'])[1];
    }

    public function authorName(): string
    {
        return $this->data['author_name'];
    }

    public function authorEmail(): string
    {
        return $this->data['author_email'];
    }

    public function vendorNamespace(): string
    {
        return $this->data['vendor_namespace'];
    }

    public function className(): string
    {
        return $this->data['class_name'] ?? '';
    }

    /** @return array<string, array{label: string, hint: string, default: callable, validate?: callable}> */
    public function fields(): array
    {
        $directoryName = basename($this->rootDir);

        return [
            'author_name' => [
                'label' => 'Author name',
                'hint' => 'Used in composer.json credits and README attribution.',
                'default' => fn () => $this->input->getOption('author-name') ?? $this->runCommand(['git', 'config', 'user.name'])['output'] ?: 'Vendor Name',
            ],
            'author_email' => [
                'label' => 'Author email',
                'hint' => 'Used in composer.json package author metadata.',
                'default' => fn () => $this->input->getOption('author-email') ?? $this->runCommand(['git', 'config', 'user.email'])['output'] ?: 'author@example.com',
                'validate' => function ($value) {
                    if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                        return 'Must be a valid email address.';
                    }

                    return null;
                },
            ],
            'package_name' => [
                'label' => 'Package name',
                'hint' => 'Used in composer.json and as the package name in Packagist.',
                'default' => fn () => $this->input->getOption('package-name') ?? implode('/', [
                    $this->slug($this->ghUsername() ?: $this->authorName()) ?: 'vendor-name',
                    $this->slug($directoryName === 'package-skeleton' ? 'my-package' : $directoryName),
                ]),
                'validate' => function ($value) {
                    if (! preg_match('/^[a-z0-9]([_.-]?[a-z0-9]+)*\/[a-z0-9](([_.]|-{1,2})?[a-z0-9]+)*$/', $value)) {
                        return 'Package name must be in the format vendor/package.';
                    }

                    return null;
                },
            ],
            'package_name_human' => [
                'label' => 'Package display name',
                'hint' => 'Used as the readable package name in README.',
                'default' => function () {
                    if ($value = $this->input->getOption('package-name-human')) {
                        return $value;
                    }

                    return $this->headline(str_replace('-', ' ', $this->packageSlug()));
                },
            ],
            'package_description' => [
                'label' => 'Package description',
                'hint' => 'Used in composer.json and README intro copy.',
                'default' => fn () => $this->input->getOption('package-description') ?? '',
            ],
            'vendor_namespace' => [
                'label' => 'Vendor namespace',
                'hint' => 'Used as the top-level PHP namespace, for example VendorName\\PackageName.',
                'default' => fn () => $this->input->getOption('vendor-namespace') ?? $this->studly($this->slug($this->packageNameHuman())),
                'validate' => function ($value) {
                    if (preg_match('/^[A-Z_a-z][A-Z_a-z0-9]*$/', $value) !== 1) {
                        return 'Vendor namespace must be a valid PHP namespace.';
                    }

                    return null;
                },
            ],
            'class_name' => [
                'label' => 'Main class name',
                'hint' => 'Used for the main class, service provider, facade, and command class names.',
                'default' => fn () => $this->input->getOption('class-name') ?? $this->studly($this->slug($this->packageNameHuman())),
                'validate' => function ($value) {
                    if (preg_match('/^[A-Z_a-z][A-Z_a-z0-9]*$/', $value) !== 1) {
                        return 'Class name must be a valid PHP class name.';
                    }

                    return null;
                },
            ],
        ];
    }

    /** @return list<string> */
    public function useDefaults(): array
    {
        $errors = [];

        foreach ($this->fields() as $key => $field) {
            $value = $field['default']();
            $error = isset($field['validate']) ? $field['validate']($value) : null;

            if ($error !== null) {
                $errors[] = sprintf('%s: %s', $field['label'], $error);

                // Later defaults derive from the package name; stop before they crash on an invalid one.
                if ($key === 'package_name') {
                    break;
                }

                continue;
            }

            $this->data[$key] = $value;
        }

        return $errors;
    }

    public function toArray(): array
    {
        return $this->data;
    }
}

class Feature
{
    private mixed $removeCallback = null;

    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ?string $description = null,
    ) {
        //
    }

    public static function from(string $key, string $label, ?string $description = null): self
    {
        return new self(
            key: $key,
            label: $label,
            description: $description,
        );
    }

    public function onRemove(callable $callback): self
    {
        $this->removeCallback = $callback;

        return $this;
    }

    public function remove(): void
    {
        if (isset($this->removeCallback)) {
            ($this->removeCallback)($this);
        }
    }
}

class Features
{
    private array $features = [];

    public function __construct()
    {
        //
    }

    public function add(Feature $feature): void
    {
        $this->features[$feature->key] = $feature;
    }

    public function keys(): array
    {
        return array_keys($this->features);
    }

    public function labels(): array
    {
        return array_map(
            fn (Feature $feature) => $feature->label,
            $this->features,
        );
    }

    public function get(string $key): ?Feature
    {
        return $this->features[$key] ?? null;
    }
}

class Tool
{
    private mixed $removeCallback = null;

    private mixed $addCallback = null;

    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly ?string $description = null,
        protected array $manualSteps = [],
    ) {
        //
    }

    public static function from(
        string $key,
        string $label,
        ?string $description = null,
        array $manualSteps = [],
    ): self {
        return new self(
            key: $key,
            label: $label,
            description: $description,
            manualSteps: $manualSteps,
        );
    }

    public function clearManualSteps(): void
    {
        $this->manualSteps = [];
    }

    public function removeManualStep(int $index): void
    {
        array_splice($this->manualSteps, $index, 1);
    }

    public function manualSteps(): array
    {
        return $this->manualSteps;
    }

    public function onRemove(callable $callback): self
    {
        $this->removeCallback = $callback;

        return $this;
    }

    public function onAdd(callable $callback): self
    {
        $this->addCallback = $callback;

        return $this;
    }

    public function remove(): void
    {
        $this->clearManualSteps();

        if (isset($this->removeCallback)) {
            ($this->removeCallback)($this);
        }
    }

    public function add(): void
    {
        if (isset($this->addCallback)) {
            ($this->addCallback)($this);
        }
    }
}

class Tools
{
    private array $tools = [];

    public function __construct()
    {
        //
    }

    public function add(Tool $tool): void
    {
        $this->tools[$tool->key] = $tool;
    }

    public function keys(): array
    {
        return array_keys($this->tools);
    }

    public function labels(): array
    {
        return array_map(
            fn (Tool $tool) => $tool->label,
            $this->tools,
        );
    }

    public function get(string $key): ?Tool
    {
        return $this->tools[$key] ?? null;
    }

    public function manualSteps(): array
    {
        $steps = [];

        foreach ($this->tools as $tool) {
            $steps = array_merge($steps, $tool->manualSteps());
        }

        return $steps;
    }
}

class LaravelPackageSkeletonConfigurator
{
    use FormatsStrings, InteractsWithGitHub;

    /**
     * @var array{'mode': string, 'visibility'?: string}
     */
    private array $githubConfig = [
        'mode' => 'skip',
    ];

    private ?Chisel $chisel = null;

    private ?InputDefinition $definition = null;

    private ?ArgvInput $input = null;

    /**
     * @var list<string>
     */
    private array $manualSteps = [];

    /**
     * @var array{'metadata': array<string, mixed>, 'selected_languages': list<string>, 'selected_features': list<string>, 'selected_tools': list<string>, 'removed_paths': list<string>, 'modified_files': list<string>, 'manual_steps': list<string>}
     */
    private array $summary = [];

    private const SUCCESS = 0;

    private const FAILURE = 1;

    private Metadata $metadata;

    private Features $languages;

    private Features $features;

    private Tools $tools;

    public function __construct(protected string $rootDir)
    {
        $this->rootDir = rtrim($rootDir, DIRECTORY_SEPARATOR);
        $this->metadata = new MetaData($this->rootDir);
        $this->languages = new Features;
        $this->features = new Features;
        $this->tools = new Tools;
        $this->registerLanguages();
        $this->registerFeatures();
        $this->registerTools();
    }

    public function run(): int
    {
        $autoload = $this->rootDir.'/vendor/autoload.php';

        if (file_exists($autoload)) {
            require_once $autoload;
        }

        if (! $this->dependenciesAreInstalled()) {
            $message = 'Composer dependencies are not installed. Run `composer install` before `php src/php/configure.php`.';

            if ($this->hasNonInteractiveSignals()) {
                $this->writeJson($this->failed($message));
            } else {
                fwrite(STDERR, $message.PHP_EOL);
            }

            return self::FAILURE;
        }

        try {
            $input = $this->input();
        } catch (RuntimeException $e) {
            fwrite(STDERR, $e->getMessage().PHP_EOL.PHP_EOL);
            $this->printHelp();

            return self::FAILURE;
        }

        $this->metadata->setInput($input);

        if ($input->getOption('help')) {
            $this->printHelp();

            return self::SUCCESS;
        }

        if ($this->isNonInteractive()) {
            return $this->runNonInteractive();
        }

        return $this->runInteractive();
    }

    /**
     * @return array{'success': bool, 'errors': list<string>, 'summary': array<string, mixed>} + array<string, mixed>
     */
    private function failed(string|array $errors, array $extra = []): array
    {
        return $this->response(false, $errors, $extra);
    }

    /**
     * @return array{'success': bool, 'errors': list<string>, 'summary': array<string, mixed>} + array<string, mixed>
     */
    private function success(array $extra = []): array
    {
        return $this->response(true, [], $extra);
    }

    /**
     * @return array{'success': bool, 'errors': list<string>, 'summary': array<string, mixed>} + array<string, mixed>
     */
    private function response(bool $success, string|array $errors = [], array $extra = []): array
    {
        return array_merge([
            'success' => $success,
            'errors' => is_array($errors) ? $errors : [$errors],
            'summary' => $this->summary,
        ], $extra);
    }

    private function dependenciesAreInstalled(): bool
    {
        return function_exists('Laravel\Prompts\intro') &&
            class_exists(AgentDetector::class) &&
            class_exists(Chisel::class);
    }

    private function runInteractive(): int
    {
        intro('Configure your Laravel package');

        $this->metadata->collect();

        $languages = multiselect(
            'Package Languages',
            $this->languages->labels(),
            $this->flaggedLanguages() ?: $this->languages->keys(),
            required: true,
            info: fn (string $key) => $this->languages->get($key)->description ?? '',
        );

        $defaultFeatures = $this->flaggedFeatures() ?: $this->features->keys();

        $features = multiselect(
            'Package Features',
            $this->features->labels(),
            $defaultFeatures,
            info: fn (string $key) => $this->features->get($key)->description ?? '',
        );

        $tools = multiselect(
            'Package Tools',
            $this->tools->labels(),
            $this->flaggedTools() ?: $this->tools->keys(),
            info: fn (string $key) => $this->tools->get($key)->description ?? '',
        );

        $this->setupGithubConfig();

        if ($this->isGithubMode('create')) {
            info('<bg=green;options=bold;fg=black> GitHub URL </>');
            info('https://github.com/'.$this->metadata->packageName());
        }

        $result = spin(
            fn (): array => $this->configure([
                'languages' => $languages,
                'features' => $features,
                'tools' => $tools,
            ]),
            $this->isGithubMode('create') ? 'Creating GitHub repository and pushing the initial commit...' : 'Configuring the package...',
        );

        if (! $result['success']) {
            foreach ($result['errors'] as $message) {
                error((string) $message);
            }

            return self::FAILURE;
        }

        $installerSteps = [];

        if ($this->input->getOption('installer-dir')) {
            $installerSteps = [
                'You can start your local development using:',
                "`cd {$this->input->getOption('installer-dir')}`",
                "\e[1mNew to Laravel?\e[22m".' Check out our '.Element::link(
                    'https://laravel.com/docs/packages',
                    'package documentation',
                ).'.',
                Element::heading('Build something amazing!'),
            ];
        }

        if (($result['summary']['manual_steps'] ?? []) !== []) {
            callout(
                label: 'Next Steps',
                content: [
                    Element::bulletedList($result['summary']['manual_steps'], spaced: true),
                    ...$installerSteps,
                ],
            );
        }

        outro('Package configured successfully');

        return self::SUCCESS;
    }

    private function runNonInteractive(): int
    {
        $errors = $this->metadata->useDefaults();

        if ($errors !== []) {
            $this->writeJson($this->failed($errors));

            return self::FAILURE;
        }

        $result = $this->configure([
            'languages' => $this->flaggedLanguages() ?: $this->languages->keys(),
            'features' => $this->flaggedFeatures() ?: $this->features->keys(),
            'tools' => $this->flaggedTools() ?: $this->tools->keys(),
        ]);

        $this->writeJson($this->nonInteractivePayload($result));

        return $result['success'] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  array{success: bool, errors: list<string>, github?: array<string, mixed>, summary?: array<string, mixed>}  $result
     * @return array{message: string, success: bool, errors: list<string>, github: array<string, mixed>, summary: array<string, mixed>}
     */
    private function nonInteractivePayload(array $result): array
    {
        $success = $result['success'];

        return $this->response($success, $result['errors'], [
            'summary' => $result['summary'] ?? [],
        ]);
    }

    /** @return list<string> */
    private function flaggedLanguages(): array
    {
        return array_values(
            array_filter(
                $this->languages->keys(),
                fn (string $language): bool => (bool) $this->input()->getOption($this->keyToOption($language)),
            ),
        );
    }

    /** @return list<string> */
    private function flaggedFeatures(): array
    {
        return array_values(
            array_filter(
                $this->features->keys(),
                fn (string $feature): bool => (bool) $this->input()->getOption($this->keyToOption($feature)),
            ),
        );
    }

    /** @return list<string> */
    private function flaggedTools(): array
    {
        return array_values(
            array_filter(
                $this->tools->keys(),
                fn (string $tool): bool => (bool) $this->input()->getOption($this->keyToOption($tool)),
            ),
        );
    }

    private function keyToOption(string $key): string
    {
        return str_replace('_', '-', $key);
    }

    /** @param  array<string, mixed>  $payload */
    private function writeJson(array $payload): void
    {
        fwrite(STDOUT, json_encode($payload, JSON_UNESCAPED_SLASHES).PHP_EOL);
    }

    private function isGithubMode(string $mode): bool
    {
        return ($this->githubConfig['mode'] ?? 'skip') === $mode;
    }

    private function setupGithubConfig(): void
    {
        if (! $this->commandExists('gh')) {
            warning('GitHub CLI was not found. Repository creation will be skipped.');

            return;
        }

        if (! $this->ghIsAuthenticated()) {
            warning('GitHub CLI is not authenticated. Repository creation will be skipped.');

            return;
        }

        if (! confirm('Create a GitHub repository now?', false)) {
            return;
        }

        $visibility = (string) select(
            'Repository visibility',
            ['private' => 'Private', 'public' => 'Public'],
            'private',
        );

        $this->githubConfig = [
            'mode' => 'create',
            'visibility' => $visibility,
        ];
    }

    /** @return array{status: string, message: string, created_repositories: list<string>} */
    private function defaultGithubResult(): array
    {
        return [
            'status' => 'skipped',
            'message' => 'GitHub repository creation was skipped.',
            'created_repositories' => [],
        ];
    }

    private function providerPath(): string
    {
        return sprintf('%s/src/php/src/%sServiceProvider.php', $this->rootDir, $this->metadata->className());
    }

    private function goPackageName(): string
    {
        $name = (string) preg_replace('/[^a-z0-9]+/', '', strtolower($this->metadata->packageSlug()));

        return preg_match('/^[a-z]/', $name) === 1 ? $name : 'pkg'.$name;
    }

    private function rustCrateName(): string
    {
        return $this->slug($this->metadata->vendorSlug().'-'.$this->metadata->packageSlug());
    }

    /**
     * Files in the Rust and Go ports that carry Chisel feature markers.
     *
     * @return list<string>
     */
    private function portFiles(): array
    {
        $go = $this->goPackageName();

        return [
            'src/rust/src/lib.rs',
            'src/rust/src/provider.rs',
            'src/rust/tests/package.rs',
            'src/rust/README.md',
            "src/go/{$go}.go",
            "src/go/{$go}_test.go",
            'src/go/helpers_test.go',
            'src/go/README.md',
        ];
    }

    /**
     * Remove a feature from the Rust and Go ports.
     *
     * @param  list<string>  $paths
     * @param  list<string>  $cargoLines
     */
    private function removeFromPorts(string $feature, array $paths, array $cargoLines = []): void
    {
        foreach ($paths as $path) {
            $this->removePath($path);
        }

        foreach ($this->portFiles() as $file) {
            $this->removeChiselSection($file, $feature);
        }

        if ($cargoLines !== []) {
            $this->removeLinesContaining('Cargo.toml', $cargoLines);
        }
    }

    private function registerLanguages(): void
    {
        $readme = $this->rootDir.'/README.md';
        $agents = $this->rootDir.'/AGENTS.md';
        $workflow = $this->rootDir.'/.github/workflows/php.yml';

        $this->languages->add(
            Feature::from(
                key: 'php',
                label: 'PHP',
                description: 'Laravel package in src/php, installed with Composer',
            )->onRemove(fn () => [
                $this->removePath('src/php'),
                $this->removePath('composer.json'),
                $this->removePath('composer.lock'),
                $this->removePath('testbench.yaml'),
                $this->removePath('workbench'),
                $this->removePath('resources/boost'),
                $this->removePath('database/migrations/php'),
                $this->removePath('resources/views/php'),
                $this->removePath('.github/workflows/php.yml'),
                $this->removePath('.agents/skills/package-php'),
                $this->removePath('.agents/skills/package-scaffold'),
                $this->removePath('.agents/skills/package-testing'),
                $this->removePath('.agents/skills/package-compatibility'),
                $this->removePath('.agents/skills/package-generate-skill'),
                $this->removeDependabotEcosystem('composer'),
                $this->removeMarkdownSection($agents, 'PHP Package'),
                $this->removeLinesContaining($agents, ['package-php', 'package-scaffold', 'package-testing', 'package-compatibility', 'package-generate-skill']),
                $this->removeLinesContaining($readme, ['src/php']),
                $this->removeLinesContaining($this->rootDir.'/.gitattributes', ['export-ignore']),
                $this->removeLinesContaining($this->rootDir.'/.gitignore', ['# PHP', '/build', '/coverage/', 'phpunit', 'composer.lock']),
                $this->manualSteps[] = 'Delete `vendor/`: it only held the tools that configured this package.',
            ]),
        );

        $this->languages->add(
            Feature::from(
                key: 'rust',
                label: 'Rust',
                description: 'Laravel Rust crate in src/rust',
            )->onRemove(fn () => [
                $this->removePath('src/rust'),
                $this->removePath('Cargo.toml'),
                $this->removePath('Cargo.lock'),
                $this->removePath('target'),
                $this->removePath('database/migrations/rust'),
                $this->removePath('resources/views/rust'),
                $this->removePath('.github/workflows/rust.yml'),
                $this->removePath('.agents/skills/package-rust'),
                $this->removeDependabotEcosystem('cargo'),
                $this->removeMarkdownSection($agents, 'Rust Package'),
                $this->removeLinesContaining($agents, ['package-rust']),
                $this->removeLinesContaining($readme, ['src/rust']),
                $this->removeLinesContaining($workflow, ['rust', 'Cargo']),
                $this->removeLinesContaining($this->rootDir.'/.gitignore', ['# Rust', '/target', '/Cargo.lock']),
                $this->removeLinesContaining($this->rootDir.'/.gitattributes', ['rust', 'Cargo']),
            ]),
        );

        $this->languages->add(
            Feature::from(
                key: 'go',
                label: 'Go',
                description: 'Laravel Go module in src/go',
            )->onRemove(fn () => [
                $this->removePath('src/go'),
                $this->removePath('go.mod'),
                $this->removePath('go.sum'),
                $this->removePath('go.work'),
                $this->removePath('database/migrations/go'),
                $this->removePath('resources/views/go'),
                $this->removePath('resources/dist.go'),
                $this->removePath('.github/workflows/go.yml'),
                $this->removePath('.agents/skills/package-go'),
                $this->removeDependabotEcosystem('gomod'),
                $this->removeMarkdownSection($agents, 'Go Package'),
                $this->removeLinesContaining($agents, ['package-go']),
                $this->removeLinesContaining($readme, ['src/go']),
                $this->removeLinesContaining($workflow, ['/go', 'go.mod', 'go.sum', 'go.work', 'go.yml', 'dist.go']),
                $this->removeLinesContaining($this->rootDir.'/.gitattributes', ['/go', 'dist.go']),
                $this->removeLinesContaining($this->rootDir.'/.gitignore', ['# Go', '*.test', '/coverage.out']),
            ]),
        );
    }

    /**
     * Collapse a PHP-only package back to the conventional Laravel package layout.
     */
    private function flattenPhpPackage(): void
    {
        $this->removePath('spec');
        $this->removeMarkdownSection($this->rootDir.'/AGENTS.md', 'Languages');
        $this->removeLinesContaining($this->rootDir.'/.github/workflows/php.yml', ['paths-ignore:']);
        $this->removeLinesContaining($this->rootDir.'/.gitattributes', ['/spec', '/src/php/README.md']);
        $this->removeLinesContaining($this->rootDir.'/AGENTS.md', ['Lives in `src/php`']);
        $this->renamePath('.github/workflows/php.yml', '.github/workflows/tests.yml');
        $this->mergePhpReadme();

        $this->collapseLanguageDirectory('database/migrations');
        $this->collapseLanguageDirectory('resources/views');

        $source = $this->rootDir.'/src/php';
        $temporary = $this->rootDir.'/src-php';

        rename($source.'/src', $temporary);

        foreach (new FilesystemIterator($source, FilesystemIterator::SKIP_DOTS) as $item) {
            $this->movePath($item->getPathname(), $this->rootDir.'/'.$item->getFilename());
        }

        rmdir($source);
        rmdir($this->rootDir.'/src');
        rename($temporary, $this->rootDir.'/src');
        $this->trackRemoved('src/php');

        foreach ($this->textFiles($this->rootDir) as $file) {
            $contents = (string) file_get_contents($file);
            $updated = str_replace(
                [
                    ' --configuration=src/php/phpunit.xml.dist',
                    ' --configuration=src/php/phpstan.neon.dist',
                    ' --test-directory=src/php/tests',
                    ' --config=src/php/pint.json',
                    "__DIR__.'/../../../",
                    'database/migrations/php',
                    'resources/views/php',
                    'workflows/php.yml',
                    '/php.yml?',
                    ' for Laravel</h1>',
                    "## PHP Package\n\n\n",
                    'src/php/src',
                    'src/php/',
                ],
                ['', '', '', '', "__DIR__.'/../", 'database/migrations', 'resources/views', 'workflows/tests.yml', '/tests.yml?', '</h1>', "## Package Conventions\n\n", 'src', ''],
                $contents,
            );

            if (in_array($this->relativePath($file), ['phpunit.xml.dist', 'phpstan.neon.dist'], true)) {
                $updated = str_replace('../../', '', $updated);
            }

            if ($this->relativePath($file) === '.github/workflows/tests.yml') {
                $updated = str_replace('name: php', 'name: tests', $updated);
            }

            $this->replaceFileContents($file, $contents, $updated);
        }
    }

    /**
     * Replace the language index in the README with the PHP package's own README.
     */
    private function mergePhpReadme(): void
    {
        $readme = $this->rootDir.'/README.md';
        $phpReadme = $this->rootDir.'/src/php/README.md';

        if (! file_exists($readme) || ! file_exists($phpReadme)) {
            return;
        }

        $contents = (string) file_get_contents($readme);
        $php = rtrim((string) file_get_contents($phpReadme))."\n";

        $this->replaceFileContents(
            $readme,
            $contents,
            preg_replace_callback('/<!-- @languages -->.*?<!-- @end-languages -->\n/s', fn (): string => $php, $contents) ?? $contents,
        );

        $this->removePath('src/php/README.md');
    }

    /**
     * Turn `<path>/php` into `<path>` once PHP is the only language left.
     */
    private function collapseLanguageDirectory(string $path): void
    {
        $language = $this->rootDir.'/'.$path.'/php';

        if (! is_dir($language)) {
            return;
        }

        $temporary = $this->rootDir.'/'.$path.'-php';

        rename($language, $temporary);
        rmdir($this->rootDir.'/'.$path);
        rename($temporary, $this->rootDir.'/'.$path);
        $this->trackRemoved($path.'/php');
    }

    private function movePath(string $source, string $destination): void
    {
        if (! is_dir($source) || ! is_dir($destination)) {
            rename($source, $destination);

            return;
        }

        foreach (new FilesystemIterator($source, FilesystemIterator::SKIP_DOTS) as $item) {
            $this->movePath($item->getPathname(), $destination.'/'.$item->getFilename());
        }

        rmdir($source);
    }

    private function tidyGitignore(): void
    {
        $path = $this->rootDir.'/.gitignore';

        if (! file_exists($path)) {
            return;
        }

        $contents = (string) file_get_contents($path);
        $updated = ltrim(preg_replace('/\n{3,}/', "\n\n", $contents) ?? $contents, "\n");

        $this->replaceFileContents($path, $contents, $updated);
    }

    private function removeDependabotEcosystem(string $ecosystem): void
    {
        $path = $this->rootDir.'/.github/dependabot.yml';

        if (! file_exists($path)) {
            return;
        }

        $contents = (string) file_get_contents($path);
        $pattern = '/\n  - package-ecosystem: "'.preg_quote($ecosystem, '/').'".*?(?=\n\n  - package-ecosystem|\s*\z)/s';

        $this->replaceFileContents($path, $contents, preg_replace($pattern, '', $contents) ?? $contents);
    }

    /**
     * Format the ports, since longer names can move code past formatter limits.
     *
     * @param  list<string>  $selectedLanguages
     */
    private function formatPorts(array $selectedLanguages): void
    {
        if (in_array('rust', $selectedLanguages, true)) {
            $path = $this->rootDir.'/Cargo.toml';
            $contents = (string) file_get_contents($path);

            $this->replaceFileContents($path, $contents, str_replace("features = [\n] }", 'features = [] }', $contents));

            if (! $this->commandExists('cargo') || ! $this->runCommand(['cargo', 'fmt'])['success']) {
                $this->manualSteps[] = 'Run `cargo fmt`: Cargo was not available to format the Rust package.';
            }
        }

        if (in_array('go', $selectedLanguages, true)) {
            $directories = array_values(array_filter(
                $this->goDirectories(),
                fn (string $directory): bool => is_dir($this->rootDir.'/'.$directory),
            ));

            foreach ($directories as $directory) {
                foreach ($this->textFiles($this->rootDir.'/'.$directory) as $file) {
                    if (! str_ends_with($file, '.go')) {
                        continue;
                    }

                    $contents = (string) file_get_contents($file);

                    // gofmt allows a single blank line; removed sections can leave more.
                    $this->replaceFileContents($file, $contents, preg_replace('/\n{3,}/', "\n\n", $contents) ?? $contents);
                }
            }

            if ($directories !== [] && $this->commandExists('gofmt')) {
                $this->runCommand(['gofmt', '-w', ...$directories]);
            }
        }
    }

    /** @return list<string> */
    private function goDirectories(): array
    {
        return ['src/go', 'database/migrations/go', 'resources/views/go'];
    }

    private function registerFeatures(): void
    {
        $featureTest = $this->rootDir.'/src/php/tests/Feature/ExampleTest.php';
        $readme = $this->rootDir.'/src/php/README.md';
        $phpstan = $this->rootDir.'/src/php/phpstan.neon.dist';

        $this->features->add(
            Feature::from(
                key: 'config',
                label: 'Configuration file',
            )->onRemove(fn () => [
                $this->removePath('src/php/config'),
                $this->removeFromPorts('config', ['src/rust/src/config.rs']),
                $this->removeChiselSection($this->providerPath(), 'config'),
                $this->removeChiselSection($featureTest, 'config'),
                $this->removeMarkdownSection($readme, 'Publishing the Configuration File'),
                $this->removeLinesContaining($phpstan, ['        - config']),
            ]),
        );

        $this->features->add(
            Feature::from(
                key: 'routes',
                label: 'Routes',
            )->onRemove(fn () => [
                $this->removePath('src/php/routes'),
                $this->removeFromPorts('routes', ['src/rust/src/routes', 'src/go/routes.go']),
                $this->removeChiselSection($this->providerPath(), 'routes'),
                $this->removeLinesContaining($readme, ['route', 'Route']),
                $this->removeLinesContaining($phpstan, ['        - routes']),
            ]),
        );

        $this->features->add(
            Feature::from(
                key: 'views',
                label: 'Views',
            )->onRemove(fn () => [
                $this->removePath('resources/views/php'),
                $this->removeFromPorts(
                    'views',
                    ['resources/views/rust', 'resources/views/go', 'src/go/views.go'],
                    ['"/resources/views/rust/**",', '"minijinja",'],
                ),
                $this->removeChiselSection($this->providerPath(), 'views'),
                $this->removeChiselSection($featureTest, 'views'),
                $this->removeMarkdownSection($readme, 'Publishing the Views'),
            ]),
        );

        $this->features->add(
            Feature::from(
                key: 'translations',
                label: 'Translations',
            )->onRemove(fn () => [
                $this->removePath('src/php/lang'),
                $this->removeChiselSection($this->providerPath(), 'translations'),
                $this->removeChiselSection($featureTest, 'translations'),
                $this->removeMarkdownSection($readme, 'Publishing the Translations'),
            ]),
        );

        $this->features->add(
            Feature::from(
                key: 'commands',
                label: 'Commands',
            )->onRemove(fn () => [
                $this->removePath('src/php/src/Console/Commands'),
                $this->removeFromPorts('commands', ['src/rust/src/console', 'src/go/command.go']),
                $this->removeChiselSection($this->providerPath(), 'commands'),
                $this->removeChiselSection($featureTest, 'commands'),
                $this->removeLinesContaining($readme, ['command', 'Command']),
            ]),
        );

        $this->features->add(
            Feature::from(
                key: 'migrations',
                label: 'Migrations',
            )->onRemove(fn () => [
                $this->removePath('database/migrations/php'),
                $this->removeLinesContaining($this->rootDir.'/.github/workflows/rust.yml', ['Migration Formatter', 'database/migrations/rust/*.rs']),
                $this->removeFromPorts(
                    'migrations',
                    ['database/migrations/rust', 'database/migrations/go', 'src/rust/build.rs', 'src/go/migrations.go'],
                    ['build = ', '"/database/migrations/rust/**",', '"database",', '"database-sqlite",'],
                ),
                $this->removeChiselSection($this->providerPath(), 'migrations'),
                $this->removeMarkdownSection($readme, 'Publishing and Running the Migrations'),
                $this->removeLinesContaining($phpstan, ['        - ../../database']),
            ]),
        );

        $this->features->add(
            Feature::from(
                key: 'facade',
                label: 'Facade',
            )->onRemove(fn () => [
                $this->removePath('src/php/src/Facades'),
                $this->removeLinesContaining($readme, ['facade', 'Facade']),
            ]),
        );

        $this->features->add(
            Feature::from(
                key: 'assets',
                label: 'Assets',
            )->onRemove(fn () => [
                $this->removePath('resources/dist'),
                $this->removeFromPorts(
                    'assets',
                    ['resources/dist.go', 'src/go/assets.go'],
                    ['"/resources/dist/**",'],
                ),
                $this->removeLinesContaining($this->rootDir.'/.github/workflows/rust.yml', ['resources/dist']),
                $this->removeLinesContaining($this->rootDir.'/.github/workflows/go.yml', ['resources/dist']),
                $this->removeLinesContaining($this->rootDir.'/.github/workflows/php.yml', ['resources/dist']),
                $this->removeLinesContaining($this->rootDir.'/.gitattributes', ['resources/dist']),
                $this->removeLinesContaining($this->rootDir.'/AGENTS.md', ['`resources/dist`']),
                $this->removeChiselSection($this->providerPath(), 'assets'),
                $this->removeMarkdownSection($readme, 'Publishing the Public Assets'),
            ]),
        );

        $this->features->add(
            Feature::from(
                key: 'boost_skill',
                label: 'Boost Skill',
                description: 'Bundled AI skill for Laravel Boost',
            )->onRemove(fn () => [
                $this->removePath('resources/boost/skills'),
                $this->removePath('.agents/skills/package-generate-skill'),
                $this->removeLinesContaining($readme, ['Boost', 'boost']),
                $this->removeLinesContaining($this->rootDir.'/AGENTS.md', ['Boost', 'boost']),
            ]),
        );
    }

    private function registerTools(): void
    {
        $readme = $this->rootDir.'/README.md';

        $this->tools->add(
            Tool::from(
                key: 'dependabot',
                label: 'Dependabot',
                description: 'Automated dependency update pull requests',
                manualSteps: [
                    'Review Dependabot pull requests before merging. This package does not include an automatic merge workflow.',
                ],
            )
                ->onRemove(fn () => [
                    $this->removePath('.github/dependabot.yml'),
                    $this->removeLinesContaining($readme, ['Dependabot']),
                ]),
        );

        $this->tools->add(
            Tool::from(
                key: 'issue_template',
                label: 'Issue Template',
            )
                ->onRemove(fn () => $this->removePath(
                    '.github/ISSUE_TEMPLATE',
                )),
        );

        $this->tools->add(
            Tool::from(
                key: 'changelog',
                label: 'Changelog',
                description: 'Automated changelog generation via GitHub releases',
                manualSteps: [
                    'Create the release-note labels: `breaking`, `enhancement`, `bug`, `documentation`, `dependencies`, `maintenance`, `skip-changelog`, and `duplicate`.',
                    'Review branch protection for `main` — changelog automation requires GitHub Actions to commit `CHANGELOG.md` after a release.',
                ],
            )->onRemove(
                fn () => [
                    $this->removePath('CHANGELOG.md'),
                    $this->removePath('.github/workflows/update-changelog.yml'),
                    $this->removePath('.github/release.yml'),
                    $this->removeMarkdownSection($readme, 'Changelog'),
                    $this->removeLinesContaining($readme, ['changelog', 'CHANGELOG']),
                ],
            )
                ->onAdd(function (Tool $tool) {
                    if (! $this->ghRepoExists($this->metadata->packageName())) {
                        return;
                    }

                    $labels = [
                        'breaking',
                        'enhancement',
                        'bug',
                        'documentation',
                        'dependencies',
                        'maintenance',
                        'skip-changelog',
                        'duplicate',
                    ];
                    $allSucceeded = true;

                    foreach ($labels as $label) {
                        $result = $this->runCommand([
                            'gh',
                            'label',
                            'create',
                            $label,
                            '--force',
                            '--repo',
                            $this->metadata->packageName(),
                        ]);

                        if (! $result['success']) {
                            $allSucceeded = false;
                        }
                    }

                    if ($allSucceeded) {
                        $tool->removeManualStep(0);
                    }
                }),
        );

        $this->tools->add(
            Tool::from(
                key: 'funding',
                label: 'Funding',
            )->onRemove(fn () => $this->removePath('.github/FUNDING.yml')),
        );

        $this->tools->add(
            Tool::from(
                key: 'security_policy',
                label: 'Security Policy',
            )->onRemove(fn () => [
                $this->removePath('.github/SECURITY.md'),
                $this->removeMarkdownSection($readme, 'Security Vulnerabilities'),
            ]),
        );
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{success: bool, errors: list<string>, github: array<string, mixed>, summary: array<string, mixed>}
     */
    private function configure(array $options): array
    {
        $selectedLanguages = array_values($options['languages'] ?? $this->languages->keys());
        $hasPhp = in_array('php', $selectedLanguages, true);
        $selectedFeatures = array_values(
            $options['features'] ?? $this->features->keys(),
        );
        $selectedTools = array_values($options['tools'] ?? $this->tools->keys());

        $github = $this->defaultGithubResult();

        $this->summary = [
            'metadata' => $this->metadata->toArray(),
            'selected_languages' => $selectedLanguages,
            'selected_features' => $selectedFeatures,
            'selected_tools' => $selectedTools,
            'removed_paths' => [],
            'modified_files' => [],
            'manual_steps' => [],
        ];

        $this->replacePackageReadme();
        $this->replacePackageAgentsMarkdown();
        $this->replacePlaceholders();
        $this->renamePackageFiles();
        $this->removeLanguageMarkers();

        if ($hasPhp) {
            $this->updateComposerJson($selectedFeatures);
        }

        $this->removePath('.agents/skills/skeleton-development');

        foreach (array_diff($this->languages->keys(), $selectedLanguages) as $languageToRemove) {
            $this->languages->get($languageToRemove)->remove();
        }

        $this->tidyGitignore();

        foreach (array_diff($this->features->keys(), $selectedFeatures) as $featureToRemove) {
            $this->features->get($featureToRemove)->remove();
        }

        foreach (array_diff($this->tools->keys(), $selectedTools) as $toolToRemove) {
            $this->tools->get($toolToRemove)->remove();
        }

        $this->removeChiselMarkers($selectedFeatures);
        $this->cleanupEmptyDirectories();
        $this->formatPorts($selectedLanguages);

        if ($selectedLanguages === ['php']) {
            $this->flattenPhpPackage();
        }

        $this->linkClaudeGuidance();

        if ($hasPhp) {
            $pintConfig = file_exists($this->rootDir.'/src/php/pint.json') ? 'src/php/pint.json' : 'pint.json';
            $formatResult = $this->runCommand([PHP_BINARY, 'vendor/bin/pint', '--config='.$pintConfig]);

            if (! $formatResult['success']) {
                return $this->failed('Code formatting failed: '.$formatResult['output']);
            }

            $this->removeConfigureDependencies();
        }

        if ($this->isGithubMode('create')) {
            $github = $this->createGitHubRepository($this->githubConfig);

            if (! $github['success']) {
                return $this->failed($github['errors'] ?? 'GitHub repository creation failed.', ['github' => $github]);
            }
        }

        foreach ($selectedTools as $toolToAdd) {
            $this->tools->get($toolToAdd)->add();
        }

        $this->summary['manual_steps'] = [...$this->tools->manualSteps(), ...$this->manualSteps];

        if (! $this->isGithubMode('create')) {
            $this->removeConfigureScript();
        }

        if ($hasPhp) {
            $this->runCommand([...$this->composerCommand(), 'dump-autoload', '--quiet']);
        }

        sort($this->summary['modified_files']);
        sort($this->summary['removed_paths']);

        return $this->success(['summary' => $this->summary]);
    }

    private function removeConfigureScript(): void
    {
        $this->removePath('configure.php');
        $this->removePath('src/php/configure.php');
    }

    private function configureScriptPath(): string
    {
        return file_exists($this->rootDir.'/src/php/configure.php')
            ? $this->rootDir.'/src/php/configure.php'
            : $this->rootDir.'/configure.php';
    }

    /**
     * The package README lists every language between markers; keep the list, drop the markers.
     */
    private function removeLanguageMarkers(): void
    {
        $readme = $this->rootDir.'/README.md';
        $contents = (string) file_get_contents($readme);

        if ($this->selectedLanguagesAreOnlyPhp()) {
            return;
        }

        $this->replaceFileContents(
            $readme,
            $contents,
            preg_replace('/<!-- @(end-)?languages -->\n/', '', $contents) ?? $contents,
        );
    }

    private function selectedLanguagesAreOnlyPhp(): bool
    {
        return ($this->summary['selected_languages'] ?? []) === ['php'];
    }

    private function replacePlaceholders(): void
    {
        $replacements = $this->replacements();
        $placeholderPattern =
            '/'.
            implode(
                '|',
                array_map(
                    static fn (string $placeholder): string => preg_quote(
                        $placeholder,
                        '/',
                    ),
                    array_keys($replacements),
                ),
            ).
            '/';

        foreach ($this->textFiles($this->rootDir) as $file) {
            $contents = file_get_contents($file);

            if ($contents === false) {
                continue;
            }

            if ($this->isGoPortFile($file)) {
                // Go identifiers cannot contain dashes, so the package name gets its own form.
                $contents = preg_replace(
                    '/(?<=ackage )skeleton|\bskeleton(?=\.[A-Z]| ")/',
                    $this->goPackageName(),
                    $contents,
                ) ?? $contents;
            }

            $updated = preg_replace_callback(
                $placeholderPattern,
                fn (array $matches): string => $replacements[(string) $matches[0]],
                $contents,
            ) ?? $contents;

            $this->replaceFileContents($file, (string) file_get_contents($file), $updated);
        }
    }

    private function isGoPortFile(string $path): bool
    {
        $relativePath = $this->relativePath($path);

        return str_starts_with($relativePath, 'src/go/') ||
            str_starts_with($relativePath, 'database/migrations/go/') ||
            str_starts_with($relativePath, 'resources/views/go/') ||
            str_starts_with($relativePath, '.agents/skills/package-go/');
    }

    /**
     * @return array<string, string>
     */
    private function replacements(): array
    {
        $vendorNamespace = $this->metadata->vendorNamespace();
        $className = $this->metadata->className();
        $packageName = $this->metadata->packageNameHuman();
        $vendorSlug = $this->metadata->vendorSlug();
        $packageSlug = $this->metadata->packageSlug();

        return [
            'vendor-name-skeleton' => $this->rustCrateName(),
            'vendor_name_skeleton' => $this->snake($this->rustCrateName()),
            'SKELETON' => strtoupper($this->snake($packageSlug)),
            ':author_name' => $this->metadata->authorName(),
            ':author_email' => $this->metadata->authorEmail(),
            ':author_username' => $vendorSlug,
            ':vendor_name' => $this->headline($vendorSlug),
            ':vendor_slug' => $vendorSlug,
            ':vendor_namespace' => $vendorNamespace,
            ':package_name' => $packageName,
            ':package_slug' => $packageSlug,
            ':package_description' => $this->metadata->packageDescription(),
            ':class_name' => $className,
            'vendor-name/skeleton' => $vendorSlug.'/'.$packageSlug,
            'vendor-name' => $vendorSlug,
            'Author Name' => $this->metadata->authorName(),
            'author@example.com' => $this->metadata->authorEmail(),
            'VendorName\\Skeleton' => $vendorNamespace.'\\'.$className,
            'VendorName' => $vendorNamespace,
            'SkeletonServiceProvider' => $className.'ServiceProvider',
            'SkeletonCommand' => $className.'Command',
            'Skeleton' => $className,
            'skeleton_placeholder' => $this->snake($packageSlug).'_placeholder',
            'skeleton' => $packageSlug,
        ];
    }

    /**
     * @return list<string>
     */
    private function textFiles(string $dir): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $dir,
                RecursiveDirectoryIterator::SKIP_DOTS,
            ),
        );

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $relativePath = $this->relativePath($file->getPathname(), $dir);

            if (
                $this->isSkippedPath($relativePath) ||
                in_array($relativePath, ['configure.php', 'src/php/configure.php'], true)
            ) {
                continue;
            }

            $handle = fopen($file->getPathname(), 'rb');

            if ($handle === false) {
                continue;
            }

            $contents = fread($handle, 1024);
            fclose($handle);

            if ($contents === false || str_contains($contents, "\0")) {
                continue;
            }

            $files[] = $file->getPathname();
        }

        return $files;
    }

    private function isSkippedPath(string $relativePath): bool
    {
        $toSkip = [
            '.git',
            'vendor',
            'node_modules',
            'workbench',
            '.phpunit.cache',
            'bootstrap/cache',
            'target',
            'Cargo.lock',
            'go.sum',
        ];

        foreach ($toSkip as $skip) {
            if ($relativePath === $skip || str_starts_with($relativePath, $skip.'/')) {
                return true;
            }
        }

        return false;
    }

    private function renamePackageFiles(): void
    {
        $className = $this->metadata->className();
        $packageSlug = $this->metadata->packageSlug();
        $tableName = $this->snake($packageSlug).'_placeholder';

        $goPackage = $this->goPackageName();

        $toRename = [
            'src/php/src/Skeleton.php' => "src/php/src/{$className}.php",
            'src/php/src/SkeletonServiceProvider.php' => "src/php/src/{$className}ServiceProvider.php",
            'src/php/src/Facades/Skeleton.php' => "src/php/src/Facades/{$className}.php",
            'src/php/src/Console/Commands/SkeletonCommand.php' => "src/php/src/Console/Commands/{$className}Command.php",
            'src/go/skeleton.go' => "src/go/{$goPackage}.go",
            'src/go/skeleton_test.go' => "src/go/{$goPackage}_test.go",
            'src/php/config/skeleton.php' => "src/php/config/{$packageSlug}.php",
            'src/php/routes/skeleton.php' => "src/php/routes/{$packageSlug}.php",
            'resources/boost/skills/skeleton' => "resources/boost/skills/{$packageSlug}-development",
        ];

        foreach ($toRename as $from => $to) {
            $this->renamePath($from, $to);
        }

        $migrationPaths = [
            ...(glob($this->rootDir.'/database/migrations/php/*create_skeleton_placeholder_table.php') ?: []),
            ...(glob($this->rootDir.'/database/migrations/rust/*create_skeleton_placeholder_table.rs') ?: []),
            ...(glob($this->rootDir.'/database/migrations/go/*create_skeleton_placeholder_table.go') ?: []),
        ];

        foreach ($migrationPaths as $migration) {
            $destination = implode('/', [
                dirname($migration),
                str_replace(
                    'create_skeleton_placeholder_table',
                    "create_{$tableName}_table",
                    basename($migration),
                ),
            ]);
            rename($migration, $destination);
            $this->trackRemoved($migration);
            $this->trackModified($destination);
        }
    }

    /**
     * @param  list<string>  $selectedFeatures
     */
    private function updateComposerJson(array $selectedFeatures): void
    {
        $path = $this->rootDir.'/composer.json';
        $composer = json_decode(
            (string) file_get_contents($path),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $namespace = implode('\\', [
            $this->metadata->vendorNamespace(),
            $this->metadata->className(),
        ]).'\\';

        $composer['name'] = $this->metadata->packageName();
        $composer['description'] = $this->metadata->packageDescription();
        $composer['keywords'] = array_values(
            array_unique([
                'laravel',
                ...explode('/', $this->metadata->packageName()),
            ]),
        );
        $composer['homepage'] = 'https://github.com/'.$this->metadata->packageName();
        $composer['authors'] = [
            [
                'name' => $this->metadata->authorName(),
                'email' => $this->metadata->authorEmail(),
                'role' => 'Developer',
            ],
        ];
        $composer['scripts']['clear'] = [
            '@php vendor/bin/testbench package:purge-skeleton --ansi',
        ];

        unset($composer['scripts']['post-install-cmd']);
        unset($composer['scripts']['post-update-cmd']);

        $composer['autoload']['psr-4'] = [$namespace => 'src/php/src/'];
        $composer['autoload-dev']['psr-4'] =
            [$namespace.'Tests\\' => 'src/php/tests/'] +
            array_filter(
                $composer['autoload-dev']['psr-4'] ?? [],
                fn (string $key): bool => ! str_starts_with(
                    $key,
                    'VendorName\\Skeleton\\',
                ),
                ARRAY_FILTER_USE_KEY,
            );
        $composer['extra']['laravel']['providers'] = [
            rtrim($namespace, '\\').
                '\\'.
                $this->metadata->className().
                'ServiceProvider',
        ];

        if (! in_array('facade', $selectedFeatures)) {
            unset($composer['extra']['laravel']['aliases']);
        } else {
            $composer['extra']['laravel']['aliases'] = [
                $this->metadata->className() => rtrim($namespace, '\\').
                    '\\Facades\\'.
                    $this->metadata->className(),
            ];
        }

        if (($composer['extra']['laravel'] ?? []) === []) {
            unset($composer['extra']['laravel']);
        }

        file_put_contents(
            $path,
            json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).
                PHP_EOL,
        );

        $this->trackModified($path);
    }

    private function removeConfigureDependencies(): void
    {
        $result = $this->runCommand([
            ...$this->composerCommand(),
            'remove',
            '--dev',
            '--no-install',
            '--no-scripts',
            '--no-audit',
            '--quiet',
            'laravel/agent-detector',
            'laravel/chisel',
            'laravel/prompts',
        ]);

        if ($result['success']) {
            $this->trackModified('composer.lock');
        }
    }

    /** @return list<string> */
    private function composerCommand(): array
    {
        $composerBinary = getenv('COMPOSER_BINARY');

        return $composerBinary !== false
            ? [PHP_BINARY, $composerBinary]
            : ['composer'];
    }

    private function removeMarkdownSection(string $path, string $heading): void
    {
        $absolutePath = $this->absolutePath($path);

        if (! file_exists($absolutePath)) {
            return;
        }

        $contents = (string) file_get_contents($absolutePath);
        $pattern =
            '/\n##+ '.preg_quote($heading, '/').'\n.*?(?=\n##+ |\z)/s';
        $updated = preg_replace($pattern, '', $contents) ?? $contents;

        $this->replaceFileContents($absolutePath, $contents, $updated);
    }

    /**
     * @param  list<string>  $selectedFeatures
     */
    private function removeChiselMarkers(array $selectedFeatures): void
    {
        $featureTest = $this->rootDir.'/src/php/tests/Feature/ExampleTest.php';

        if (empty($selectedFeatures)) {
            $this->removeChiselSection($this->providerPath(), 'any-features');
        } else {
            $this->removeChiselSectionMarkers($this->providerPath(), 'any-features');
        }

        foreach ($selectedFeatures as $section) {
            $this->removeChiselSectionMarkers($this->providerPath(), $section);
            $this->removeChiselSectionMarkers($featureTest, $section);

            foreach ($this->portFiles() as $file) {
                $this->removeChiselSectionMarkers($file, $section);
            }
        }
    }

    private function removeChiselSection(string $path, string $tag): void
    {
        $this->rewriteWithChisel(
            $path,
            fn (string $relativePath) => $this->chisel()
                ->file($relativePath)
                ->removeSection($tag),
        );
    }

    private function removeChiselSectionMarkers(string $path, string $tag): void
    {
        $this->rewriteWithChisel(
            $path,
            fn (string $relativePath) => $this->chisel()
                ->file($relativePath)
                ->removeSectionMarkers($tag),
        );
    }

    /**
     * @param  list<string>  $needles
     */
    private function removeLinesContaining(string $path, array $needles): void
    {
        $absolutePath = $this->absolutePath($path);

        if (! file_exists($absolutePath)) {
            return;
        }

        $contents = (string) file_get_contents($absolutePath);
        $relativePath = $this->relativePath($absolutePath);

        foreach ($needles as $needle) {
            $this->chisel()->file($relativePath)->removeLinesContaining($needle);
        }

        $updated = (string) file_get_contents($absolutePath);

        if ($updated !== $contents) {
            $this->trackModified($absolutePath);
        }
    }

    private function replaceFileContents(string $path, string $contents, string $updated): void
    {
        if ($updated === $contents) {
            return;
        }

        $this->chisel()
            ->file($this->relativePath($this->absolutePath($path)))
            ->replace($contents, $updated);

        $this->trackModified($path);
    }

    private function rewriteWithChisel(string $path, callable $callback): void
    {
        $absolutePath = $this->absolutePath($path);

        if (! file_exists($absolutePath)) {
            return;
        }

        $contents = (string) file_get_contents($absolutePath);

        $callback($this->relativePath($absolutePath));

        if ((string) file_get_contents($absolutePath) !== $contents) {
            $this->trackModified($absolutePath);
        }
    }

    private function removePath(string $relativePath): void
    {
        $path = $this->rootDir.'/'.$relativePath;

        if (! file_exists($path) && ! is_link($path)) {
            return;
        }

        if (is_link($path)) {
            unlink($path);
            $this->trackRemoved($relativePath);

            return;
        }

        if (! is_dir($path)) {
            $this->chisel()->file($relativePath)->delete();
            $this->trackRemoved($relativePath);

            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $path,
                RecursiveDirectoryIterator::SKIP_DOTS,
            ),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            $item->isDir() && ! $item->isLink()
                ? rmdir($item->getPathname())
                : unlink($item->getPathname());
        }

        rmdir($path);

        $this->trackRemoved($relativePath);
    }

    private function chisel(): Chisel
    {
        return $this->chisel ??= Chisel::in($this->rootDir);
    }

    private function absolutePath(string $path): string
    {
        $normalizedPath = str_replace('\\', '/', $path);
        $normalizedRoot = str_replace('\\', '/', $this->rootDir);

        return str_starts_with($normalizedPath, $normalizedRoot.'/')
            ? $path
            : $this->rootDir.'/'.$path;
    }

    private function renamePath(string $from, string $to): void
    {
        $source = $this->rootDir.'/'.$from;
        $destination = $this->rootDir.'/'.$to;

        if (! file_exists($source) || $source === $destination) {
            return;
        }

        if (! is_dir(dirname($destination))) {
            mkdir(dirname($destination), 0755, true);
        }

        rename($source, $destination);
        $this->trackRemoved($from);
        $this->trackModified($to);
    }

    private function replacePackageReadme(): void
    {
        if (! file_exists($this->rootDir.'/README_PACKAGE.md')) {
            return;
        }

        $this->removePath('README.md');
        $this->renamePath('README_PACKAGE.md', 'README.md');
    }

    private function replacePackageAgentsMarkdown(): void
    {
        if (! file_exists($this->rootDir.'/AGENTS_PACKAGE.md')) {
            return;
        }

        $this->removePath('AGENTS.md');
        $this->renamePath('AGENTS_PACKAGE.md', 'AGENTS.md');
    }

    private function linkClaudeGuidance(): void
    {
        $this->linkOrCopyPath('AGENTS.md', 'CLAUDE.md');
        $this->linkOrCopyPath('.agents', '.claude');
    }

    private function linkOrCopyPath(string $from, string $to): void
    {
        $source = $this->rootDir.'/'.$from;
        $destination = $this->rootDir.'/'.$to;

        if (! file_exists($source)) {
            return;
        }

        $this->removePath($to);

        if (! is_dir(dirname($destination))) {
            mkdir(dirname($destination), 0755, true);
        }

        if (@symlink($from, $destination)) {
            $this->trackModified($to);

            return;
        }

        $this->copyPath($source, $destination);
        $this->trackModified($to);
    }

    private function copyPath(string $source, string $destination): void
    {
        if (! is_dir($source)) {
            copy($source, $destination);

            return;
        }

        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $source,
                RecursiveDirectoryIterator::SKIP_DOTS,
            ),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $item) {
            $target = $destination.'/'.substr($item->getPathname(), strlen($source) + 1);

            if ($item->isDir()) {
                if (! is_dir($target)) {
                    mkdir($target, 0755, true);
                }

                continue;
            }

            copy($item->getPathname(), $target);
        }
    }

    private function cleanupEmptyDirectories(): void
    {
        foreach (
            [
                'resources/boost',
                'resources/views',
                'resources/dist',
                'resources',
                'database/migrations',
                'database',
                'src/php/src/Console',
                '.github/workflows',
                '.github',
            ] as $relativePath
        ) {
            $path = $this->rootDir.'/'.$relativePath;

            if (
                is_dir($path) &&
                iterator_count(
                    new FilesystemIterator(
                        $path,
                        FilesystemIterator::SKIP_DOTS,
                    ),
                ) === 0
            ) {
                rmdir($path);
                $this->trackRemoved($relativePath);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $github
     * @return array<string, mixed>
     */
    private function createGitHubRepository(array $github): array
    {
        $visibility = match ($github['visibility'] ?? '') {
            'public' => 'public',
            default => 'private',
        };
        $repository = $this->metadata->packageName();
        $commands = [];
        $runner = $github['runner'] ?? null;
        $configurePath = $this->configureScriptPath();
        $configureContents = file_exists($configurePath)
            ? file_get_contents($configurePath)
            : false;
        $createCommand = [
            'gh',
            'repo',
            'create',
            $repository,
            '--'.$visibility,
            '--source=.',
            '--remote=origin',
        ];
        $insideGitCommand = ['git', 'rev-parse', '--is-inside-work-tree'];
        $commands[] = $insideGitCommand;
        $insideGitResult = $this->runGitHubCommand($insideGitCommand, $runner);

        if (! ($insideGitResult['success'] ?? false)) {
            $initCommand = ['git', 'init'];
            $commands[] = $initCommand;
            $initResult = $this->runGitHubCommand($initCommand, $runner);

            if (! ($initResult['success'] ?? false)) {
                return $this->failed(
                    'Git repository initialization failed: '.(string) ($initResult['output'] ?? ''),
                    [
                        'command' => $initCommand,
                        'commands' => $commands,
                    ],
                );
            }
        }

        $removeOriginCommand = ['git', 'remote', 'remove', 'origin'];
        $commands[] = $removeOriginCommand;
        $this->runGitHubCommand($removeOriginCommand, $runner);

        $commands[] = $createCommand;
        $result = $this->runGitHubCommand($createCommand, $runner);

        if (! ($result['success'] ?? false)) {
            return $this->failed(
                'GitHub repository creation failed: '.(string) ($result['output'] ?? ''),
                [
                    'command' => $createCommand,
                    'commands' => $commands,
                ],
            );
        }

        $this->removeConfigureScript();

        $gitCommands = [
            ['git', 'add', '--all'],
            [
                'git',
                '-c',
                'user.name='.$this->metadata->authorName(),
                '-c',
                'user.email='.$this->metadata->authorEmail(),
                'commit',
                '-m',
                'Initial commit',
            ],
            ['git', 'branch', '-M', 'main'],
            ['git', 'push', '-u', 'origin', 'main'],
        ];

        foreach ($gitCommands as $gitCommand) {
            $commands[] = $gitCommand;
            $gitResult = $this->runGitHubCommand($gitCommand, $runner);

            if (! ($gitResult['success'] ?? false)) {
                $this->restoreConfigureScript(
                    $configurePath,
                    $configureContents,
                );

                return $this->failed(
                    'Initial commit push failed: '.(string) ($gitResult['output'] ?? ''),
                    [
                        'command' => $gitCommand,
                        'commands' => $commands,
                        'created_repositories' => [
                            'https://github.com/'.$repository,
                        ],
                    ],
                );
            }
        }

        return $this->success(
            [
                'command' => $createCommand,
                'commands' => $commands,
                'created_repositories' => ['https://github.com/'.$repository],
            ],
        );
    }

    private function restoreConfigureScript(string $path, string|false $contents): void
    {
        if ($contents === false || file_exists($path)) {
            return;
        }

        if (! is_dir(dirname($path))) {
            $path = $this->rootDir.'/configure.php';
        }

        file_put_contents($path, $contents);
    }

    private function isNonInteractive(): bool
    {
        return $this->input()->getOption('no-interaction') ||
            getenv('COMPOSER_NO_INTERACTION') === '1' ||
            ! $this->stdinIsInteractive() ||
            AgentDetector::detect()->isAgent;
    }

    private function hasNonInteractiveSignals(): bool
    {
        return getenv('COMPOSER_NO_INTERACTION') === '1' ||
            ! $this->stdinIsInteractive() ||
            in_array('--no-interaction', $_SERVER['argv'] ?? []) ||
            in_array('-n', $_SERVER['argv'] ?? []);
    }

    private function stdinIsInteractive(): bool
    {
        return defined('STDIN') && stream_isatty(STDIN);
    }

    private function definition(): InputDefinition
    {
        return $this->definition ??= $this->getInputDefinition();
    }

    private function getInputDefinition(): InputDefinition
    {
        $featureOptions = array_map(
            fn (string $key) => new InputOption(
                $this->keyToOption($key),
                null,
                InputOption::VALUE_NONE,
                sprintf('Include %s', $this->features->get($key)->label),
            ),
            $this->features->keys(),
        );

        $languageOptions = array_map(
            fn (string $key) => new InputOption(
                $this->keyToOption($key),
                null,
                InputOption::VALUE_NONE,
                sprintf('Include the %s package', $this->languages->get($key)->label),
            ),
            $this->languages->keys(),
        );

        $toolOptions = array_map(
            fn (string $key) => new InputOption(
                $this->keyToOption($key),
                null,
                InputOption::VALUE_NONE,
                sprintf('Include %s', $this->tools->get($key)->label),
            ),
            $this->tools->keys(),
        );

        $metadataOptions = array_map(
            fn (string $key, array $field) => new InputOption(
                str_replace('_', '-', $key),
                null,
                InputOption::VALUE_OPTIONAL,
                $field['label'],
            ),
            array_keys($this->metadata->fields()),
            array_values($this->metadata->fields()),
        );

        return new InputDefinition([
            new InputOption('no-interaction', 'n', InputOption::VALUE_NONE, 'Run non-interactively with all defaults'),
            new InputOption('ansi', null, InputOption::VALUE_NONE, 'Force ANSI output'),
            new InputOption('no-ansi', null, InputOption::VALUE_NONE, 'Disable ANSI output'),
            new InputOption('verbose', 'v', InputOption::VALUE_NONE, 'Increase verbosity of output'),
            new InputOption('quiet', 'q', InputOption::VALUE_NONE, 'Quiet mode'),
            new InputOption('installer-dir', null, InputOption::VALUE_REQUIRED, 'Directory specified by the Laravel installer'),
            ...$languageOptions,
            ...$featureOptions,
            ...$toolOptions,
            ...$metadataOptions,
            new InputOption('help', 'h', InputOption::VALUE_NONE, 'Show usage information'),
        ]);
    }

    private function input(): ArgvInput
    {
        return $this->input ??= new ArgvInput(null, $this->definition());
    }

    private function printHelp(): void
    {
        $suppressed = ['no-ansi', 'quiet'];

        $lines = ['Usage: php src/php/configure.php [options]', '', 'Options:'];

        foreach ($this->definition()->getOptions() as $option) {
            if (in_array($option->getName(), $suppressed, true)) {
                continue;
            }

            $shortcut = $option->getShortcut() ? sprintf('-%s, ', $option->getShortcut()) : '    ';
            $lines[] = sprintf('  %s--%-24s%s', $shortcut, $option->getName(), $option->getDescription());
        }

        fwrite(STDOUT, implode(PHP_EOL, $lines).PHP_EOL);
    }

    private function trackModified(string $path): void
    {
        $this->addToSummaryByKey('modified_files', $this->relativePath($path));
    }

    private function trackRemoved(string $path): void
    {
        $this->addToSummaryByKey('removed_paths', $this->relativePath($path));
    }

    private function addToSummaryByKey(string $key, string $value): void
    {
        $this->summary[$key][] = $value;
        $this->summary[$key] = array_values(
            array_unique($this->summary[$key]),
        );
    }

    private function relativePath(string $path, ?string $dir = null): string
    {
        $dir = str_replace('\\', '/', $dir ?? $this->rootDir);
        $path = str_replace('\\', '/', $path);

        if (! str_starts_with($path, $dir.'/')) {
            return ltrim(preg_replace('#^\./#', '', $path) ?? $path, '/');
        }

        $relativePath = ltrim(substr($path, strlen($dir)), '/');

        return preg_replace('#^\./#', '', $relativePath) ?? $relativePath;
    }
}

if (
    PHP_SAPI === 'cli' &&
    realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__
) {
    exit((new LaravelPackageSkeletonConfigurator(dirname(__DIR__, 2)))->run());
}
