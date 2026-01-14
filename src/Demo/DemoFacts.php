<?php

namespace Storageitsolutions\LaravelRuleEngine\Demo;


use Storageitsolutions\LaravelRuleEngine\RuleContext;
use Storageitsolutions\LaravelRuleEngine\Attributes\RuleFact;

/**
 * Example Facts for ShippingAwb.
 * Use these as reference for building your own facts classes.
 */
class DemoFacts
{
    #[RuleFact(key: 'awb.type', label: ['en' => 'Shipping Type', 'ar' => 'نوع الشحن'], type: 'text')]
    public function awbType(RuleContext $ctx): mixed
    {
        // Try nested path first (awb.type), then direct (type)
        return data_get($ctx->after, 'awb.type') ?? data_get($ctx->after, 'type');
    }

    #[RuleFact(key: 'awb.price', label: 'Price', type: 'number')]
    public function awbPrice(RuleContext $ctx): mixed
    {
        // Try nested path first (awb.price), then direct (price)
        return data_get($ctx->after, 'awb.price') ?? data_get($ctx->after, 'price');
    }

    #[RuleFact(key: 'awb.user_id', label: 'User ID', type: 'number')]
    public function awbUserId(RuleContext $ctx): mixed
    {
        // Try nested path first (awb.user_id), then direct (user_id)
        return data_get($ctx->after, 'awb.user_id') ?? data_get($ctx->after, 'user_id');
    }

    #[RuleFact(key: 'awb.shipper_city', label: 'Shipper City', type: 'text')]
    public function awbShipperCity(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'shipper_city');
    }

    #[RuleFact(key: 'awb.shipping_city', label: 'Shipping City', type: 'text')]
    public function awbShippingCity(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'shipping_city') ?? data_get($ctx->after, 'awb.shipping_city');
    }

    #[RuleFact(key: 'awb.consignee_city', label: 'Consignee City', type: 'text')]
    public function awbConsigneeCity(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'consignee_city') ?? data_get($ctx->after, 'awb.consignee_city');
    }

    #[RuleFact(key: 'awb.shipping_company', label: 'Shipping Company', type: 'text')]
    public function awbShippingCompany(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'shipping_company') ?? data_get($ctx->after, 'awb.shipping_company');
    }

    #[RuleFact(key: 'awb.issue_fees', label: 'Issue Fees', type: 'boolean')]
    public function awbIssueFees(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'issue_fees') ?? data_get($ctx->after, 'awb.issue_fees');
    }

    #[RuleFact(key: 'awb.payment_type', label: 'Payment Type', type: 'text')]
    public function awbPaymentType(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'payment_type') ?? data_get($ctx->after, 'awb.payment_type');
    }

    // Order Facts
    #[RuleFact(key: 'order.payment_type', label: 'Payment Type', type: 'enum')]
    public function orderPaymentType(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'order.payment_type') ?? data_get($ctx->after, 'payment_type');
    }

    #[RuleFact(key: 'order.issue_fees', label: 'Issue Fees', type: 'boolean')]
    public function orderIssueFees(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'order.issue_fees') ?? data_get($ctx->after, 'issue_fees');
    }

    #[RuleFact(key: 'order.shipping_city', label: 'Shipping City', type: 'text')]
    public function orderShippingCity(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'order.shipping_city') ?? data_get($ctx->after, 'shipping_city');
    }

    #[RuleFact(key: 'order.consignee_city', label: 'Consignee City', type: 'text')]
    public function orderConsigneeCity(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'order.consignee_city') ?? data_get($ctx->after, 'consignee_city');
    }

    #[RuleFact(key: 'order.user_id', label: 'User ID', type: 'number')]
    public function orderUserId(RuleContext $ctx): mixed
    {
        return data_get($ctx->after, 'order.user_id') ?? data_get($ctx->after, 'user_id');
    }
}
