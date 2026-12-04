<?php

namespace App\Core;

/**
 * Plain-PHP templates in views/. Every template sees its data as variables, plus $site (Settings) and $this (the View).
 *
 *   // controller
 *   return view('public/services/index', ['services' => $services]);
 *
 *   // views/public/services/index.php
 *   <?php $this->layout('layouts/public', ['title' => 'Services']) ?>
 *   <?php $this->start('head') ?><meta ...><?php $this->stop() ?>
 *   <h1><?= e($title) ?></h1>
 *   <?= component('components/service-card', ['service' => $s]) ?>
 *
 *   // views/layouts/public.php prints the page and the child's output:
 *   <?= $this->section('content') ?>   <?= $this->section('head') ?>
 *
 * Always print user data with e(). Layouts may themselves use $this->layout() (nesting).
 */
class View
{
    private ?string $layoutName = null;

    private array $layoutData = [];

    /** @var array<string,string> */
    private array $sections = [];

    /** @var list<string> */
    private array $sectionStack = [];

    public function __construct(private string $name, private array $data = []) {}

    public static function make(string $name, array $data = []): string
    {
        return (new self($name, $data))->render();
    }

    public function render(): string
    {
        $content = $this->renderFile($this->name, $this->data);
        // A template that sets a layout is wrapped by it; the layout may set another layout.
        while ($this->layoutName !== null) {
            $this->sections['content'] = $content;
            $layout = $this->layoutName;
            $data = array_merge($this->data, $this->layoutData);
            $this->layoutName = null;
            $this->layoutData = [];
            $this->data = $data;
            $content = $this->renderFile($layout, $data);
        }

        return $content;
    }

    private function renderFile(string $name, array $data): string
    {
        $file = BASE_PATH.'/views/'.$name.'.php';
        if (! is_file($file)) {
            throw new \RuntimeException("View [{$name}] not found.");
        }
        $data['site'] ??= settings();
        $level = ob_get_level();
        ob_start();
        try {
            (function () use ($file, $data) {
                extract($data, EXTR_SKIP);
                require $file;
            })->call($this);
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }

        return (string) ob_get_clean();
    }

    /** Wrap this template in a layout. */
    public function layout(string $name, array $data = []): void
    {
        $this->layoutName = $name;
        $this->layoutData = $data;
    }

    public function start(string $section): void
    {
        $this->sectionStack[] = $section;
        ob_start();
    }

    public function stop(): void
    {
        $name = array_pop($this->sectionStack);
        $this->sections[$name] = ($this->sections[$name] ?? '').ob_get_clean();
    }

    public function section(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    public function hasSection(string $name): bool
    {
        return isset($this->sections[$name]) && trim($this->sections[$name]) !== '';
    }

    /** Renders another template with the given data (without layouts). */
    public function insert(string $name, array $data = []): string
    {
        return self::make($name, $data);
    }
}
