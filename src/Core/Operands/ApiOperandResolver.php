<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class ApiOperandResolver implements OperandResolverInterface
{
    public function __construct(private readonly ValueCaster $caster) {}

    public function supports(string $type): bool { return $type === 'api'; }

    public function resolve(RuleContext $ctx, array $operand): Value
    {
        $source = $operand['source'] ?? null;
        $path = $operand['path'] ?? null;
        $select = $operand['select'] ?? null; // optional JSON pointer-like dot path
        $ttl = (int)($operand['ttl'] ?? 60);

        if (!is_string($source) || !is_string($path)) {
            throw new \InvalidArgumentException('api operand requires source and path');
        }

        $sources = (array) config('rule-engine.api_sources', []);
        $cfg = $sources[$source] ?? null;

        if (!$cfg) {
            throw new \InvalidArgumentException("Unknown api source: {$source}");
        }

        $base = rtrim((string)($cfg['base_url'] ?? ''), '/');
        $timeout = (float)($cfg['timeout'] ?? 2.0);
        $allowed = (array)($cfg['allowed_paths'] ?? []);

        // SSRF safety: path must be in allowlist
        if ($allowed && !in_array($path, $allowed, true)) {
            throw new \InvalidArgumentException("api path not allowed for source {$source}: {$path}");
        }

        $url = $base.$path;
        $cacheKey = 'rule_engine_api:'.md5($url);

        $data = Cache::remember($cacheKey, $ttl, function () use ($url, $timeout) {
            $res = Http::timeout($timeout)->acceptJson()->get($url);
            if (!$res->successful()) {
                throw new \RuntimeException("api request failed: {$url} ({$res->status()})");
            }
            return $res->json();
        });

        $raw = $data;

        if (is_string($select) && $select !== '') {
            $raw = data_get($data, $select);
        }

        return $this->caster->cast($raw, null);
    }
}
