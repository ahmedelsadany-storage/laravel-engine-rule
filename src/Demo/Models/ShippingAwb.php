<?php

namespace Storageitsolutions\LaravelRuleEngine\Demo\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingAwb extends Model
{
    protected $table = 'shipping_awbs';

    protected $fillable = [
        'payment_type',
        'issue_fees',
        'shipping_city',
        'consignee_city',
        'shipping_company',
        'user_id',
    ];

    protected $casts = [
        'issue_fees' => 'boolean',
    ];
}
