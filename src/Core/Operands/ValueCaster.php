<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use DateTimeInterface;

final class ValueCaster
{
    public function cast(mixed $raw, ?string $hintType = null): Value
    {
        $type = $hintType ?? $this->detect($raw);

        if ($type === 'date' || $type === 'datetime') {
            return new Value($this->toCarbonImmutable($raw), $type);
        }

        if ($type === 'number') {
            if (is_int($raw) || is_float($raw)) return new Value($raw, 'number');
            if (is_string($raw) && is_numeric($raw)) return new Value(0 + $raw, 'number');
            return new Value($raw, $type);
        }

        if ($type === 'boolean') return new Value((bool)$raw, 'boolean');
        if ($type === 'array') return new Value((array)$raw, 'array');
        if ($type === 'text') return new Value(is_null($raw) ? '' : (string)$raw, 'text');

        return new Value($raw, $type);
    }

    public function detect(mixed $v): string
    {
        if (is_array($v)) return 'array';
        if (is_bool($v)) return 'boolean';
        if (is_int($v) || is_float($v)) return 'number';
        if (is_string($v) && is_numeric($v)) return 'number';
        if ($v instanceof DateTimeInterface) return 'datetime';
        return 'text';
    }

    private function toCarbonImmutable(mixed $raw): CarbonImmutable
    {
        if ($raw instanceof CarbonImmutable) return $raw;
        if ($raw instanceof Carbon) return CarbonImmutable::instance($raw);

        if ($raw instanceof DateTimeInterface) {
            try {
                return CarbonImmutable::instance($raw);
            } catch (\Throwable $e) {
                return CarbonImmutable::parse($raw->format('Y-m-d H:i:s'));
            }
        }

        return CarbonImmutable::parse((string)$raw);
    }
}
