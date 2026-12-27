<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    protected $fillable = ['name', 'city', 'code', 'is_healthy', 'weight'];
    protected function casts(): array { return ['is_healthy' => 'boolean', 'weight' => 'integer']; }
    public function nodes(): HasMany { return $this->hasMany(Node::class); }
}
