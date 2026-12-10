<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewsArticleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lang = $request->query('lang', 'ru');
        $translations = $this->translations ?? [];
        $tr = ($lang !== 'ru' && isset($translations[$lang])) ? $translations[$lang] : [];

        return [
            'id'           => $this->id,
            'title'        => $tr['title']   ?? $this->title,
            'excerpt'      => $tr['excerpt'] ?? $this->excerpt,
            'content'      => $tr['content'] ?? $this->content,
            'image'        => $this->resolveImage(),
            'og_image'     => $this->ogImage(),
            'is_featured'  => $this->is_featured,
            'category'     => $this->category,
            'source'       => $this->source,
            'source_url'   => $this->source_url,
            'tags'         => $this->tags ?? [],
            'views'        => $this->views,
            'published_at' => $this->published_at?->toIso8601String(),
            'created_at'   => $this->created_at->toIso8601String(),
            'updated_at'   => $this->updated_at->toIso8601String(),
            // Full translations only for admin endpoints
            'translations' => $this->when(
                $request->routeIs('admin.*'),
                $translations,
            ),
        ];
    }

    /** Для превью в соцсетях: JPEG-копия обложки, если она WebP и копия есть (WebImage, og=1). */
    private function ogImage(): string
    {
        $url = $this->resolveImage();
        if (! str_ends_with(strtolower($url), '.webp') || ! str_contains($url, '/storage/')) return $url;
        $jpg = substr(explode('/storage/', $url, 2)[1], 0, -5).'.jpg';
        return \Illuminate\Support\Facades\Storage::disk('public')->exists($jpg) ? substr($url, 0, -5).'.jpg' : $url;
    }

    private function resolveImage(): string
    {
        if (!$this->image) return config('app.frontend_url', config('app.url')) . '/og-default.jpeg';
        if (str_starts_with($this->image, 'http') || str_starts_with($this->image, '/')) {
            return $this->image;
        }
        return rtrim(config('app.url'), '/') . '/storage/' . $this->image;
    }
}
