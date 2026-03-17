<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SystemLog extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'action',
        'resource',
        'resource_id',
        'description',
        'payload_before',
        'payload_after',
        'ip_address',
        'user_agent'
    ];

    protected $casts = [
        'payload_before' => 'array',
        'payload_after' => 'array',
    ];

    protected $dispatchesEvents = [
        'created' => \App\Events\SystemLogCreated::class,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
