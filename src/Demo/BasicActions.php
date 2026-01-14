<?php

namespace Storageitsolutions\LaravelRuleEngine\Demo;

use Storageitsolutions\LaravelRuleEngine\RuleContext;

class BasicActions
{
    public function send_notification(RuleContext $ctx, array $params = []): array
    {
        Log::info('Sending notification', $params);
        return [
            'notification' => [
                'email' => (string)($params['email'] ?? ''),
                'description' => (string)($params['description'] ?? ''),
            ],
        ];
    }

    public function send_email(RuleContext $ctx, array $params = []): array
    {
        Log::info('Sending email', $params);
        return [
            'email' => [
                'to' => $params['to'] ?? null,
                'subject' => (string)($params['subject'] ?? ''),
                'content' => (string)($params['content'] ?? ''),
            ],
        ];
    }
}
