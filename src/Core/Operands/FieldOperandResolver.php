<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Operands;

use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class FieldOperandResolver implements OperandResolverInterface
{
    public function __construct(
        private readonly FieldTypeProviderInterface $types,
        private readonly ValueCaster $caster,
    ) {}

    public function supports(string $type): bool { return $type === 'field'; }

    public function resolve(RuleContext $ctx, array $operand): Value
    {
        $path = (string)($operand['path'] ?? '');

        $raw = data_get([
            'after' => $ctx->after,
            'before' => $ctx->before,
            'model' => $ctx->model,
        ], $path);

        $field = $path;
        if (str_contains($path, '.')) {
            $parts = explode('.', $path);
            $field = end($parts);
        }

        $hint = $this->types->typeOf($ctx->modelType, (string)$field);
        return $this->caster->cast($raw, $hint);
    }
}
