<?php

namespace Storageitsolutions\LaravelRuleEngine\Registries;

use ReflectionClass;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class CallbackRegistry
{
    private ?object $callbacks = null;

    public function useCallbacks(object $callbacks): void
    {
        $this->callbacks = $callbacks;
    }

    // Backward compatible alias
    public function use(object $callbacks): void
    {
        $this->useCallbacks($callbacks);
    }

    public function has(string $method): bool
    {
        if (!$this->callbacks) return false;
        if ($method === '' || str_starts_with($method, '__')) return false;
        return method_exists($this->callbacks, $method);
    }

    public function call(string $method, RuleContext $ctx, array $params = []): mixed
    {
        if (!$this->callbacks) {
            throw new \RuntimeException('No callbacks instance is configured. Call RuleEngine::useCallbacks() or set rule-engine.ui.callbacks_class.');
        }
        if ($method === '' || str_starts_with($method, '__')) {
            throw new \InvalidArgumentException('Invalid callback method name.');
        }
        if (!method_exists($this->callbacks, $method)) {
            throw new \InvalidArgumentException("Callback method not found: {$method}");
        }

        $ref = new ReflectionClass($this->callbacks);
        $m = $ref->getMethod($method);
        if (!$m->isPublic()) {
            throw new \InvalidArgumentException("Callback method is not public: {$method}");
        }

        // Convention: callback(RuleContext $ctx, array $params): mixed
        return $this->callbacks->{$method}($ctx, $params);
    }

    /** @return array<int,string> */
    public function names(): array
    {
        if (!$this->callbacks) return [];
        $ref = new ReflectionClass($this->callbacks);
        $out = [];
        foreach ($ref->getMethods(\ReflectionMethod::IS_PUBLIC) as $m) {
            $n = $m->getName();
            if (str_starts_with($n, '__')) continue;
            $out[] = $n;
        }
        return $out;
    }
}
