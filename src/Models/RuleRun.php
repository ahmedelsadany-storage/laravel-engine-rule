<?php

namespace Storageitsolutions\LaravelRuleEngine\Models;

use Illuminate\Database\Eloquent\Model;

class RuleRun extends Model
{
    protected $table = 'rule_runs';

    protected $fillable = [
        'rule_id',
        'model_type',
        'model_id',
        'event',
        'trigger_key',
        'matched',
        'duration_ms',
        'action_results',
        'error',
    ];

    protected $casts = [
        'matched' => 'boolean',
        'duration_ms' => 'integer',
        'action_results' => 'array',
    ];
}
