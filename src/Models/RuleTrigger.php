<?php

namespace Storageitsolutions\LaravelRuleEngine\Models;

use Illuminate\Database\Eloquent\Model;

class RuleTrigger extends Model
{
    protected $table = 'rule_triggers';

    protected $fillable = [
        'key',
        'label',
        'definition',
        'is_active',
    ];

    protected $casts = [
        'definition' => 'array',
        'is_active' => 'boolean',
    ];
}
