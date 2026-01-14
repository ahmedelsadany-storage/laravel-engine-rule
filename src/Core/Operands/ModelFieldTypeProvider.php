<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

use Illuminate\Database\Eloquent\Model;

final class ModelFieldTypeProvider implements FieldTypeProviderInterface
{
    public function typeOf(string $modelClass, string $field): ?string
    {
        if (!class_exists($modelClass)) return null;

        /** @var Model $model */
        $model = new $modelClass();

        $casts = method_exists($model, 'getCasts') ? (array)$model->getCasts() : [];
        $cast = $casts[$field] ?? null;

        if (is_string($cast)) {
            $c = strtolower($cast);

            if (str_contains($c, 'immutable_datetime') || str_contains($c, 'datetime')) return 'datetime';
            if (str_contains($c, 'immutable_date') || $c === 'date') return 'date';

            if (in_array($c, ['int','integer','real','float','double','decimal'], true)) return 'number';
            if (in_array($c, ['bool','boolean'], true)) return 'boolean';
            if (in_array($c, ['array','collection','json','object'], true)) return 'json';
        }

        if (method_exists($model, 'usesTimestamps') && $model->usesTimestamps()) {
            if ($field === $model->getCreatedAtColumn() || $field === $model->getUpdatedAtColumn()) return 'datetime';
        }

        if (method_exists($model, 'getDates')) {
            $dates = (array)$model->getDates();
            if (in_array($field, $dates, true)) return 'datetime';
        }

        return null;
    }
}
