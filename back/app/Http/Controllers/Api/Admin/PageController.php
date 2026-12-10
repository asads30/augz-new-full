<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePageRequest;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class PageController extends Controller
{
    private const KNOWN_SLUGS = ['home', 'about', 'news', 'services', 'membership', 'markets', 'contacts', 'report', 'tenderzone', 'regulations'];

    public function show(string $slug): JsonResponse
    {
        if (! in_array($slug, self::KNOWN_SLUGS, true)) {
            return response()->json(['message' => 'Page not found.'], 404);
        }

        $page = Page::where('slug', $slug)->firstOrFail();

        return response()->json(['slug' => $slug, 'content' => $page->content]);
    }

    public function update(UpdatePageRequest $request, string $slug): JsonResponse
    {
        if (! in_array($slug, self::KNOWN_SLUGS, true)) {
            return response()->json(['message' => 'Page not found.'], 404);
        }

        $page = Page::firstOrCreate(['slug' => $slug], ['content' => []]);
        // Сохраняем содержимое целиком: правила UpdatePageRequest проверяют известные поля, но не
        // должны их фильтровать — validated() отбрасывал всё без правил (фон первого экрана главной,
        // блок FAQ), и правки из админки молча пропадали.
        $page->update(['content' => $request->input('content')]);

        Cache::forget("page:{$slug}");

        return response()->json(['slug' => $slug, 'content' => $page->content]);
    }
}
