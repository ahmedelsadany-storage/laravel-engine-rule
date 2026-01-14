<?php

namespace Storageitsolutions\LaravelRuleEngine\Registries;

use ReflectionClass;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class ActionRegistry
{
    /** @var array<string, callable> */
    private array $actions = [];

    /** @var array<string, array{label: array{en: string, ar: string}}> */
    private array $actionMeta = [];

    private bool $booted = false;

    public function register(string $name, callable $handler, ?array $meta = null): void
    {
        if ($name === '' || str_starts_with($name, '__')) {
            throw new \InvalidArgumentException('Invalid action name.');
        }
        $this->actions[$name] = $handler;
        if ($meta) {
            $label = $meta['label'] ?? $name;
            if (is_string($label)) {
                $label = ['en' => $meta['name_en'] ?? $label, 'ar' => $meta['name_ar'] ?? $label];
            }
            $this->actionMeta[$name] = ['label' => $label];
        } elseif (!isset($this->actionMeta[$name])) {
            $this->actionMeta[$name] = ['label' => ['en' => $name, 'ar' => $name]];
        }
    }

    private function boot(): void
    {
        if ($this->booted) return;
        $this->booted = true;

        // Register config-based actions
        $configActions = (array) config('rule-engine.actions', []);
        foreach ($configActions as $name => $actionDef) {
            if (!is_string($name) || $name === '' || str_starts_with($name, '__')) continue;

            if (is_callable($actionDef)) {
                // Direct callable
                $this->actions[$name] = $actionDef;
                $this->actionMeta[$name] = ['label' => ['en' => $name, 'ar' => $name]];
            } elseif (is_array($actionDef)) {
                // Normalize label
                $label = $actionDef['label'] ?? $name;
                if (is_string($label)) {
                    $label = [
                        'en' => $actionDef['name_en'] ?? $label,
                        'ar' => $actionDef['name_ar'] ?? $label,
                    ];
                } elseif (!is_array($label) || !isset($label['en'])) {
                    $label = [
                        'en' => $actionDef['name_en'] ?? $name,
                        'ar' => $actionDef['name_ar'] ?? $name,
                    ];
                }

                // Array definition with callable
                if (isset($actionDef['callable']) && is_callable($actionDef['callable'])) {
                    $this->actions[$name] = $actionDef['callable'];
                    $this->actionMeta[$name] = ['label' => $label];
                }
                // Array definition with class method
                elseif (isset($actionDef['class']) && isset($actionDef['method'])) {
                    $class = $actionDef['class'];
                    $method = $actionDef['method'];
                    $this->actions[$name] = function(RuleContext $ctx, array $params = []) use ($class, $method) {
                        $instance = app($class);
                        return $instance->{$method}($ctx, $params);
                    };
                    $this->actionMeta[$name] = ['label' => $label];
                }
            }
        }
    }

    public function has(string $name): bool
    {
        $this->boot();
        return array_key_exists($name, $this->actions);
    }

    public function call(string $name, RuleContext $ctx, array $params = []): mixed
    {
        $this->boot();
        if (!$this->has($name)) {
            throw new \InvalidArgumentException("Action not registered: {$name}");
        }

        $handler = $this->actions[$name];

        return $handler($ctx, $params);
    }

    /**
     * Register all public methods from a class instance as actions.
     */
    public function registerFromObject(object $instance, ?array $only = null): void
    {
        $ref = new ReflectionClass($instance);

        foreach ($ref->getMethods(\ReflectionMethod::IS_PUBLIC) as $m) {
            $name = $m->getName();
            if (str_starts_with($name, '__')) continue;
            if ($only && !in_array($name, $only, true)) continue;

            $this->register($name, fn(RuleContext $ctx, array $params = []) => $instance->{$name}($ctx, $params));
            
            // Set default meta if not already set
            if (!isset($this->actionMeta[$name])) {
                $this->actionMeta[$name] = ['label' => ['en' => $name, 'ar' => $name]];
            }
        }
    }

    /**
     * Get action metadata including multi-language names.
     */
    public function meta(string $name): ?array
    {
        $this->boot();
        return $this->actionMeta[$name] ?? null;
    }

    /**
     * Get all actions with metadata.
     */
    public function allMeta(): array
    {
        $this->boot();
        $result = [];
        foreach ($this->actions as $name => $callable) {
            $meta = $this->actionMeta[$name] ?? ['label' => ['en' => $name, 'ar' => $name]];
            $result[] = array_merge(['name' => $name], $meta);
        }
        return $result;
    }

    /** @return array<int,string> */
    public function names(): array
    {
        $this->boot();
        return array_values(array_keys($this->actions));
    }
}
