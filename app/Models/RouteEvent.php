<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteEvent extends Model
{
    protected $fillable = ['mode', 'site_id', 'node_id', 'status', 'message'];
    public function site(): BelongsTo { return $this->belongsTo(Site::class); }
    public function node(): BelongsTo { return $this->belongsTo(Node::class); }
}
