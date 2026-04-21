<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NodeCapture extends Model
{
    protected $fillable = [
        'node_id',
        'source_type',
        'status',
        'image_path',
        'captured_at',
        'error_message',
    ];

    protected $casts = [
        'captured_at' => 'datetime',
    ];

    public function node(): BelongsTo
    {
        return $this->belongsTo(Node::class);
    }
}
