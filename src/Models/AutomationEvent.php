<?php

namespace Storageitsolutions\LaravelRuleEngine\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AutomationEvent extends Model
{
    use SoftDeletes;

    protected $table = 'automation_events';

    public const CREATED_AT = 'createdAt';
    public const UPDATED_AT = 'updatedAt';
    public const DELETED_AT = 'deletedAt';

    protected $fillable = [
        'event',
        'user_id',
        'name',
        'description',
        'parameters',
        'availableActions',
        'enabled',
    ];

    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'parameters' => 'array',
        'availableActions' => 'array',
        'enabled' => 'boolean',
    ];
}
