<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Area extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
    ];

    protected static function booted()
    {
        static::deleting(function ($area) {
            // Jika area dihapus (soft delete), hapus juga semua node di dalamnya
            if (! $area->isForceDeleting()) {
                foreach ($area->nodes as $node) {
                    $node->delete();
                }
            }
        });
    }

    public function nodes()
    {
        return $this->hasMany(Node::class);
    }

}
