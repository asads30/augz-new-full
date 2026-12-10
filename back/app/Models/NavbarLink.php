<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavbarLink extends Model
{
    protected $fillable = ['parent_id', 'label', 'href', 'position'];

    protected $casts = [
        'label' => 'array',
    ];

    public function children(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }
}
