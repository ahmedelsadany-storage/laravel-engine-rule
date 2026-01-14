<?php

namespace Storageitsolutions\LaravelRuleEngine\Registries;

use ReflectionClass;
use ReflectionMethod;
use Storageitsolutions\LaravelRuleEngine\Attributes\RuleFact;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\ValueCaster;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class FactRegistry
{
    /** @var array<string,array{key:string,label:string,type:string,models:array,triggers:array,class:string,method:string}> */
    private array $facts = [];

    private bool $booted = false;

    public function __construct(private readonly ValueCaster $caster) {}

    private function boot(): void
    {
        if ($this->booted) return;
        $this->booted = true;

        // 1. Register config-based facts first
        $configFacts = (array) config('rule-engine.facts', []);
        foreach ($configFacts as $key => $factDef) {
            if (!is_string($key) || $key === '') continue;
            
            // Support both array format and closure format
            if (is_array($factDef)) {
                $this->registerConfigFact($key, $factDef);
            } elseif (is_callable($factDef)) {
                $this->facts[$key] = [
                    'key' => $key,
                    'label' => $factDef['label'] ?? $key,
                    'type' => $factDef['type'] ?? 'text',
                    'models' => array_values($factDef['models'] ?? []),
                    'triggers' => array_values($factDef['triggers'] ?? []),
                    'callable' => $factDef,
                    'is_config' => true,
                ];
            }
        }

        // 2. Register class-based facts (backward compatibility)
        $classes = (array) config('rule-engine.fact_classes', []);
        foreach ($classes as $class) {
            if (!is_string($class) || $class === '' || !class_exists($class)) continue;

            $ref = new ReflectionClass($class);

            foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
                foreach ($m->getAttributes(RuleFact::class) as $attr) {
                    /** @var RuleFact $meta */
                    $meta = $attr->newInstance();

                    // Don't override config-based facts
                    if (isset($this->facts[$meta->key])) continue;

                    // Normalize label to array format
                    $label = $meta->label;
                    if (is_string($label)) {
                        $label = ['en' => $label ?: $meta->key, 'ar' => $label ?: $meta->key];
                    } elseif (!is_array($label) || !isset($label['en'])) {
                        $label = ['en' => $meta->key, 'ar' => $meta->key];
                    }

                    $this->facts[$meta->key] = [
                        'key' => $meta->key,
                        'label' => $label,
                        'type' => $meta->type ?: 'text',
                        'models' => array_values($meta->models ?? []),
                        'triggers' => array_values($meta->triggers ?? []),
                        'class' => $class,
                        'method' => $m->getName(),
                    ];
                }
            }
        }
    }

    /**
     * Register a fact from config array definition.
     * 
     * Supported formats:
     * - ['path' => 'awb.type', 'label' => 'Type', 'type' => 'text'] - Simple data path
     * - ['callable' => fn($ctx) => ...] - Custom closure
     * - ['class' => MyClass::class, 'method' => 'getType'] - Class method
     */
    private function registerConfigFact(string $key, array $def): void
    {
        // Normalize label to array format
        $label = $def['label'] ?? $key;
        if (is_string($label)) {
            $label = [
                'en' => $def['name_en'] ?? $label,
                'ar' => $def['name_ar'] ?? $label,
            ];
        } elseif (!is_array($label) || !isset($label['en'])) {
            $label = [
                'en' => $def['name_en'] ?? $key,
                'ar' => $def['name_ar'] ?? $key,
            ];
        }

        $fact = [
            'key' => $key,
            'label' => $label,
            'type' => $def['type'] ?? 'text',
            'models' => array_values($def['models'] ?? []),
            'triggers' => array_values($def['triggers'] ?? []),
            'is_config' => true,
        ];

        // Simple data path resolution
        if (isset($def['path'])) {
            $paths = is_array($def['path']) ? $def['path'] : [$def['path']];
            $fact['paths'] = $paths;
        }
        // Custom callable
        elseif (isset($def['callable']) && is_callable($def['callable'])) {
            $fact['callable'] = $def['callable'];
        }
        // Class method
        elseif (isset($def['class']) && isset($def['method'])) {
            $fact['class'] = $def['class'];
            $fact['method'] = $def['method'];
        }
        // Default: try key as path
        else {
            $fact['paths'] = [$key, str_replace('.', '.', $key)];
        }

        $this->facts[$key] = $fact;
    }

    public function allMeta(): array
    {
        $this->boot();
        return array_values($this->facts);
    }

    public function exists(string $key): bool
    {
        $this->boot();
        return isset($this->facts[$key]);
    }

    public function meta(string $key): ?array
    {
        $this->boot();
        return $this->facts[$key] ?? null;
    }

    public function typeOf(string $key): ?string
    {
        $m = $this->meta($key);
        return $m['type'] ?? null;
    }

    public function call(string $key, RuleContext $ctx, array $params = []): mixed
    {
        $this->boot();
        $meta = $this->facts[$key] ?? null;
        if (!$meta) throw new \InvalidArgumentException("Unknown fact: {$key}");

        // Config-based fact with paths
        if (isset($meta['paths'])) {
            foreach ($meta['paths'] as $path) {
                $value = data_get($ctx->after, $path);
                if ($value !== null) {
                    return $value;
                }
            }
            return null;
        }

        // Config-based fact with callable
        if (isset($meta['callable']) && is_callable($meta['callable'])) {
            return call_user_func($meta['callable'], $ctx, $params);
        }

        // Config-based fact with class method OR Class-based fact (backward compatibility)
        if (isset($meta['class']) && isset($meta['method'])) {
            $instance = app($meta['class']);
            return $instance->{$meta['method']}($ctx, $params);
        }

        throw new \InvalidArgumentException("Invalid fact definition for: {$key}");
    }

    /**
     * Filter facts for UI by trigger key.
     */
    public function forTrigger(?string $triggerKey): array
    {
        $this->boot();
        if (!$triggerKey) return $this->allMeta();

        $out = [];
        foreach ($this->facts as $f) {
            if (!empty($f['triggers']) && !in_array($triggerKey, $f['triggers'], true)) continue;
            $out[] = $f;
        }
        return $out;
    }
}
