<?php

declare(strict_types=1);

// The Laravel installer and Composer start configuration with PHP; the installer builds a PHP package unless a language is given.
$arguments = array_slice($argv, 1);

if (array_intersect($arguments, ['--php', '--rust', '--go']) === [] && preg_grep('/^--installer-dir(=|$)/', $arguments) !== []) {
    $arguments[] = '--php';
}

$bash = 'bash';

// Windows puts WSL's bash on the path, so prefer the one that ships with Git for Windows.
if (PHP_OS_FAMILY === 'Windows') {
    foreach (['ProgramW6432', 'ProgramFiles', 'ProgramFiles(x86)'] as $variable) {
        $path = getenv($variable).'\Git\bin\bash.exe';

        if (getenv($variable) !== false && is_file($path)) {
            $bash = $path;

            break;
        }
    }
}

$process = proc_open([$bash, 'configure.sh', ...$arguments], [STDIN, STDOUT, STDERR], $pipes, __DIR__);

exit($process === false ? 1 : proc_close($process));
