<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Actions;

class BuiltInActionsMetadata
{
    public static function list(): array
    {
        return [
            [
                'type' => 'send_notification',
                'name' => 'Send Notification',
                'description' => 'Send a notification to a user',
                'parameters' => [
                    ['name' => 'title', 'type' => 'string', 'description' => 'Notification title. Supports placeholders like {{order.id}}', 'required' => true, 'example' => 'High COD Order'],
                    ['name' => 'message', 'type' => 'string', 'description' => 'Notification message. Supports placeholders like {{order.id}}', 'required' => true, 'example' => 'Order {{order.id}} has COD cost {{order.cod_cost}}'],
                ],
            ],
            [
                'type' => 'notify_operation_and_admin',
                'name' => 'Notify Operation and Admin',
                'description' => 'Send notification to all operation and admin users',
                'parameters' => [
                    ['name' => 'title', 'type' => 'string', 'description' => 'Notification title.', 'required' => true, 'example' => 'High COD Order'],
                    ['name' => 'message', 'type' => 'string', 'description' => 'Notification message.', 'required' => true, 'example' => 'Order {{order.id}} has COD cost larger than 1k'],
                ],
            ],
            [
                'type' => 'send_email',
                'name' => 'Send Email',
                'description' => 'Send an email',
                'parameters' => [
                    ['name' => 'to', 'type' => 'string | array', 'description' => 'Email recipient(s). Can be a single email or array of emails', 'required' => true, 'example' => ['admin@example.com','support@example.com']],
                    ['name' => 'subject', 'type' => 'string', 'description' => 'Email subject.', 'required' => true, 'example' => 'Order Alert'],
                    ['name' => 'content', 'type' => 'string', 'description' => 'Email body content.', 'required' => true, 'example' => 'This is the email content...'],
                ],
            ],
        ];
    }
}
