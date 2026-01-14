<?php

namespace Storageitsolutions\LaravelRuleEngine\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'rules';

    protected $fillable = [
        'name',
        'trigger_key',
        'model',
        'event',
        'priority',
        'stop_on_match',
        'conditions',
        'actions',
        'is_active',
    ];

    protected $casts = [
        'priority' => 'integer',
        'stop_on_match' => 'boolean',
        'conditions' => 'array',
        'actions' => 'array',
        'is_active' => 'boolean',
    ];
}
