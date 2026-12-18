<?php

namespace Core;

class View
{
    private static ?string $layout = null;
    private static array $sections = [];
    private static ?string $currentSection = null;
    private static array $stacks = [];
    private static ?string $currentStack = null;

    public static function render(string $viewName, array $data = []): void
    {
        self::$layout = null;
        self::$sections = [];
        self::$currentSection = null;
        self::$stacks = [];
        self::$currentStack = null;

        $content = self::evaluate($viewName, $data);

        if (self::$layout !== null) {
            $layoutName = self::$layout;
            self::$layout = null;
            echo self::evaluate($layoutName, $data);
        } else {
            echo $content;
        }
    }

    public static function evaluate(string $viewName, array $data = []): string
    {
        $path = BASE_PATH . '/views/' . str_replace('.', '/', $viewName) . '.php';
        if (!is_file($path)) {
            throw new \RuntimeException("View [{$viewName}] not found at {$path}");
        }

        // Make $errors always available in views
        if (!array_key_exists('errors', $data)) {
            $data['errors'] = Session::errors();
        }

        extract($data, EXTR_SKIP);
        ob_start();
        include $path;
        return (string) ob_get_clean();
    }

    public static function extend(string $layout): void
    {
        self::$layout = $layout;
    }

    public static function section(string $name, ?string $inlineValue = null): void
    {
        if ($inlineValue !== null) {
            self::$sections[$name] = $inlineValue;
            return;
        }
        self::$currentSection = $name;
        ob_start();
    }

    public static function endSection(): void
    {
        if (self::$currentSection !== null) {
            self::$sections[self::$currentSection] = (string) ob_get_clean();
            self::$currentSection = null;
        }
    }

    public static function yieldSection(string $name, string $default = ''): string
    {
        return self::$sections[$name] ?? $default;
    }

    public static function push(string $stackName): void
    {
        self::$currentStack = $stackName;
        ob_start();
    }

    public static function endPush(): void
    {
        if (self::$currentStack !== null) {
            self::$stacks[self::$currentStack][] = (string) ob_get_clean();
            self::$currentStack = null;
        }
    }

    public static function stack(string $stackName): string
    {
        return implode("\n", self::$stacks[$stackName] ?? []);
    }

    public static function includePartial(string $viewName, array $data = []): void
    {
        echo self::evaluate($viewName, $data);
    }

    public static function crudModalStart(string $id, string $title, string $size = 'md', ?string $formId = null): void
    {
        $GLOBALS['_crud_modal_stack'][] = compact('id', 'title', 'size', 'formId');
        ob_start();
    }

    public static function crudModalEnd(): void
    {
        $slot = (string) ob_get_clean();
        $props = array_pop($GLOBALS['_crud_modal_stack']);
        $props['slot'] = $slot;
        echo self::evaluate('components.crud-modal', $props);
    }
}
