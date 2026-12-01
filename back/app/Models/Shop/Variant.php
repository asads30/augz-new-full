<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Variant extends Model
{
    protected $table = 'shop_variants';

    protected $fillable = [
        'product_id', 'format', 'language', 'label', 'label_translations', 'price', 'in_stock',
        'pdf_path', 'image', 'sort_order',
    ];

    protected $casts = [
        'label_translations' => 'array',
        'in_stock'           => 'boolean',
    ];

    protected $hidden = ['pdf_path'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function isDigital(): bool
    {
        return $this->format === 'digital';
    }

    /** Электронные версии всегда в наличии, если загружен PDF. */
    public function available(): bool
    {
        if ($this->isDigital()) return (bool) $this->pdf_path;
        return $this->in_stock && $this->product->in_stock;
    }

    /** «Печатная · RU», «PDF · UZ», «M», «DXIU» — для заказа и чека. */
    public function labelIn(string $locale): string
    {
        $fmt = [
            'print'   => ['ru' => 'Печатная', 'uz' => 'Bosma', 'en' => 'Print'],
            'digital' => ['ru' => 'PDF', 'uz' => 'PDF', 'en' => 'PDF'],
        ];
        $lang = ['ru' => ['ru' => 'на русском', 'uz' => 'rus tilida', 'en' => 'Russian'],
                 'uz' => ['ru' => 'на узбекском', 'uz' => "o'zbek tilida", 'en' => 'Uzbek']];
        $parts = [];
        if (isset($fmt[$this->format])) $parts[] = $fmt[$this->format][$locale] ?? $fmt[$this->format]['ru'];
        if ($this->language && isset($lang[$this->language])) $parts[] = $lang[$this->language][$locale] ?? $lang[$this->language]['ru'];
        $label = ($locale !== 'ru' ? ($this->label_translations[$locale] ?? '') : '') ?: $this->label;
        if ($label) $parts[] = $label;
        return implode(' · ', $parts);
    }
}
