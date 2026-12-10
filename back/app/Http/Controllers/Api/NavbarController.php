<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NavbarLinkResource;
use App\Models\NavbarLink;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NavbarController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $links = NavbarLink::whereNull('parent_id')->with('children')->orderBy('position')
            // магазин скрыт до запуска (SHOP_PUBLIC=false) — пункт меню не отдаём
            ->when(! config('shop.public'), fn ($q) => $q->where('href', '!=', '/shop'))
            // реестр скрыт до запуска (REGISTRY_PUBLIC=false) — пункт «Реестр» с подменю не отдаём
            ->when(! config('registry.public'), fn ($q) => $q->where('href', '!=', '/members'))
            ->get();

        return NavbarLinkResource::collection($links);
    }
}
