<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FooterColumnResource;
use App\Models\FooterColumn;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class FooterController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        // реестр скрыт до запуска (REGISTRY_PUBLIC=false) — его ссылки в футере не отдаём
        $hideRegistry = ! config('registry.public');
        $columns = FooterColumn::with(['links' => fn ($q) => $q->when($hideRegistry, fn ($w) => $w
            ->whereNot(fn ($x) => $x->whereIn('href', ['/members', '/partners', '/verify'])
                ->orWhere('href', 'like', '/members/%')->orWhere('href', 'like', '/partners/%')->orWhere('href', 'like', '/verify/%')))])
            ->orderBy('position')->get();

        return FooterColumnResource::collection($columns);
    }
}
