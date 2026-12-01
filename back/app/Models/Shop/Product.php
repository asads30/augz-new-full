<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $table = 'shop_products';

    protected $fillable = [
        'slug', 'kind', 'title', 'description', 'translations', 'images', 'in_stock', 'is_visible',
        'ikpu', 'package_code', 'vat_percent', 'sort_order',
    ];

    protected $casts = [
        'translations' => 'array',
        'images'       => 'array',
        'in_stock'     => 'boolean',
        'is_visible'   => 'boolean',
    ];

    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Название на нужном языке (RU — основное поле). */
    public function titleIn(string $locale): string
    {
        if ($locale === 'ru') return $this->title;
        return ($this->translations[$locale]['title'] ?? '') ?: $this->title;
    }

    public function descriptionIn(string $locale): string
    {
        if ($locale === 'ru') return (string) $this->description;
        return ($this->translations[$locale]['description'] ?? '') ?: (string) $this->description;
    }
}
