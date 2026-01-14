<?php

namespace Storageitsolutions\LaravelRuleEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AutomationRule extends Model
{
    use SoftDeletes;

    protected $table = 'automation_rules';

    public const CREATED_AT = 'createdAt';
    public const UPDATED_AT = 'updatedAt';
    public const DELETED_AT = 'deletedAt';

    protected $fillable = [
        'name',
        'description',
        'event',
        'owner_id',
        'conditions',
        'conditionOperator',
        'actions',
        'priority',
        'enabled',
        'stop_on_match',
    ];

    protected $casts = [
        'conditions' => 'array',
        'actions' => 'array',
        'priority' => 'float',
        'enabled' => 'boolean',
        'stop_on_match' => 'boolean',
    ];
}
