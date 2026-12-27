<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Node extends Model
{
    protected $fillable = ['site_id', 'name', 'address', 'is_healthy', 'weight'];
    protected function casts(): array { return ['is_healthy' => 'boolean', 'weight' => 'integer']; }
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
}
