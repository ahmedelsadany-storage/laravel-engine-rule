<?php

namespace Storageitsolutions\LaravelRuleEngine\Demo;

use Illuminate\Support\Facades\Log;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

class DemoActions
{
    /**
     * Example action: set fees and store price_after_fees into context results.
     */
    public function make_fees(RuleContext $ctx, array $params = []): array
    {
        $amount = (float)($params['amount'] ?? 0);
        $currency = (string)($params['currency'] ?? 'SAR');

        $price = (float) data_get($ctx->after, 'price', 0);
        $priceAfter = $price - $amount;

        return [
            'fees' => $amount,
            'fees_currency' => $currency,
            'price_after_fees' => $priceAfter,
        ];
    }

    /**
     * Example action: calculate price_after_fees if fees exists in results already.
     */
    public function calculate_price_after_fees(RuleContext $ctx, array $params = []): array
    {
        $price = (float) data_get($ctx->after, 'price', 0);
        $fees = (float) data_get($ctx->meta['results'] ?? [], 'fees', 0);

        return [
            'price_after_fees' => $price - $fees,
        ];
    }

    public function cashback(RuleContext $ctx, array $params = []): array
    {
        $amount = (float)($params['amount'] ?? 0);
        return ['cashback' => $amount];
    }

    public function notify(RuleContext $ctx, array $params = []): array
    {
        return ['notified' => true, 'message' => (string)($params['message'] ?? 'ok')];
    }

    /**
     * Send notification action: sends notification with email, title, and description.
     * 
     * @param RuleContext $ctx The rule context
     * @param array $params Parameters:
     *   - email: string|array - Email address(es) to send notification to
     *   - title: string - Notification title
     *   - description: string - Notification description/message
     * @return array Result with notification status
     */
    public function send_notification(RuleContext $ctx, array $params = []): array
    {
        Log::info('Sending notification', $params);
        $email = $params['email'] ?? null;
        $title = (string)($params['title'] ?? 'Notification');
        $description = (string)($params['description'] ?? '');

        // Normalize email to array
        $emails = is_array($email) ? $email : ($email ? [$email] : []);

        // In a real implementation, you would send the notification here
        // For demo purposes, we just return the notification details
        return [
            'sent' => true,
            'emails' => $emails,
            'title' => $title,
            'description' => $description,
            'count' => count($emails),
        ];
    }
}
