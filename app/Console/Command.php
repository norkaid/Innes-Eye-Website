<?php

namespace App\Console;

/**
 * Base class for `php bin/innes <name>` commands. Subclasses set $name and $description and implement handle().
 * Arguments: $this->argument(0); options: --force → $this->option('force'), --file=x → $this->option('file').
 */
abstract class Command
{
    public string $name = '';

    public string $description = '';

    /** @var list<string> */
    protected array $arguments = [];

    /** @var array<string,string|bool> */
    protected array $options = [];

    /** @var resource */
    protected $input;

    abstract public function handle(): int;

    /** @param list<string> $argv */
    public function run(array $argv, $input = null): int
    {
        $this->input = $input ?? STDIN;
        foreach ($argv as $arg) {
            if (str_starts_with($arg, '--')) {
                [$k, $v] = array_pad(explode('=', substr($arg, 2), 2), 2, true);
                $this->options[$k] = $v;
            } else {
                $this->arguments[] = $arg;
            }
        }

        return $this->handle();
    }

    public function argument(int $i, ?string $default = null): ?string
    {
        return $this->arguments[$i] ?? $default;
    }

    public function option(string $name, mixed $default = null): mixed
    {
        return $this->options[$name] ?? $default;
    }

    public function line(string $text = ''): void
    {
        echo $text.PHP_EOL;
    }

    public function info(string $text): void
    {
        echo (\App\Console\posix_isatty_safe() ? "\033[32m".$text."\033[0m" : $text).PHP_EOL;
    }

    public function warn(string $text): void
    {
        echo (\App\Console\posix_isatty_safe() ? "\033[33m".$text."\033[0m" : $text).PHP_EOL;
    }

    public function error(string $text): void
    {
        fwrite(STDERR, (\App\Console\posix_isatty_safe() ? "\033[31m".$text."\033[0m" : $text).PHP_EOL);
    }

    public function ask(string $question, ?string $default = null): string
    {
        echo $question.($default !== null ? " [{$default}]" : '').': ';
        $answer = trim((string) fgets($this->input));

        return $answer === '' ? (string) $default : $answer;
    }

    /** Asks without echoing the typed text (passwords, keys). */
    public function secret(string $question): string
    {
        echo $question.': ';
        $tty = $this->input === STDIN && \App\Console\posix_isatty_safe() && PHP_OS_FAMILY !== 'Windows';
        if ($tty) {
            shell_exec('stty -echo');
        }
        $answer = trim((string) fgets($this->input));
        if ($tty) {
            shell_exec('stty echo');
            echo PHP_EOL;
        }

        return $answer;
    }

    public function confirm(string $question, bool $default = false): bool
    {
        $answer = strtolower($this->ask($question.' (yes/no)', $default ? 'yes' : 'no'));

        return in_array($answer, ['y', 'yes'], true);
    }

    /** @param list<string> $choices */
    public function choice(string $question, array $choices, ?string $default = null): string
    {
        $this->line($question);
        foreach ($choices as $i => $c) {
            $this->line("  [{$i}] {$c}");
        }
        $answer = $this->ask('Choose', $default);

        if (in_array($answer, $choices, true)) {
            return $answer;
        }

        if (ctype_digit($answer) && isset($choices[(int) $answer])) {
            return $choices[(int) $answer];
        }

        // An unknown answer falls back to the default (an index or a choice).
        return $default !== null && ctype_digit($default) && isset($choices[(int) $default]) ? $choices[(int) $default] : (string) $default;
    }
}

function posix_isatty_safe(): bool
{
    return function_exists('posix_isatty') && @posix_isatty(STDOUT);
}
