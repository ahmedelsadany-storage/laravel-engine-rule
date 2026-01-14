<?php

namespace Storageitsolutions\LaravelRuleEngine\Callbacks;

use Carbon\CarbonImmutable;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

/**
 * Sample callbacks you can copy/extend in your app.
 *
 * Tip:
 *   class RuleCallbacks extends SampleRuleCallbacks {}
 */
abstract class SampleRuleCallbacks extends AbstractRuleCallbacks
{
    /**
     * Get a value from context (after > before), using dot path.
     * params: ['path' => 'price', 'default' => null, 'source' => 'after'|'before']
     */
    public function ctx_get(RuleContext $ctx, array $params = []): mixed
    {
        $path = (string)($params['path'] ?? '');
        $default = $params['default'] ?? null;
        $source = (string)($params['source'] ?? 'after');

        $bag = $source === 'before' ? ($ctx->before ?? []) : ($ctx->after ?? []);
        return data_get($bag, $path, $default);
    }

    /**
     * Return "today" as CarbonImmutable (date).
     */
    public function today(RuleContext $ctx, array $params = []): CarbonImmutable
    {
        return CarbonImmutable::today();
    }

    /**
     * Return "now" as CarbonImmutable (datetime).
     */
    public function now(RuleContext $ctx, array $params = []): CarbonImmutable
    {
        return CarbonImmutable::now();
    }

    /**
     * Example value callback: return list of KSA cities.
     */
    public function ksa_cities(RuleContext $ctx, array $params = []): array
    {
        return ['الرياض', 'الدمام', 'جدة', 'مكة', 'المدينة'];
    }

    /**
     * Example action callback: cashback
     * params: ['amount' => 20, 'currency' => 'SAR']
     */
    public function cashback(RuleContext $ctx, array $params = []): array
    {
        $amount = (float)($params['amount'] ?? 0);
        $currency = (string)($params['currency'] ?? 'SAR');

        // you can implement real logic in your app (wallet, ledger, etc.)
        return [
            'cashback_amount' => $amount,
            'cashback_currency' => $currency,
        ];
    }

    /**
     * Example export helper: apply fees only for export computed columns.
     * params: ['fees' => 30, 'source_price_path' => 'price']
     *
     * returns array merged into export row (when action_results.mode=merge)
     */
    public function apply_fees_export(RuleContext $ctx, array $params = []): array
    {
        $fees = (float)($params['fees'] ?? 0);
        $pricePath = (string)($params['source_price_path'] ?? 'price');

        $price = (float) data_get($ctx->after ?? [], $pricePath, 0);

        return [
            'fees' => $fees,
            'price_after_fees' => max(0, $price - $fees),
        ];
    }
}
