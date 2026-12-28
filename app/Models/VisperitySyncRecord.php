<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisperitySyncRecord extends Model
{
    protected $table = 'visperity_sync_records';

    protected $fillable = [
        'entity_type',
        'entity_id',
        'external_id',
        'ai_record_id',
        'title',
        'last_method',
        'last_status',
        'last_success',
        'last_error',
        'indexed_at',
        'last_synced_at',
    ];

    protected $casts = [
        'entity_id'      => 'integer',
        'last_status'    => 'integer',
        'last_success'   => 'boolean',
        'indexed_at'     => 'datetime',
        'last_synced_at' => 'datetime',
    ];
}
