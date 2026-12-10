<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\NavbarLinkResource;
use App\Models\NavbarLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

use Illuminate\Support\Facades\Cache;

class NavbarController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        // родитель, затем его вложенные пункты
        $all = NavbarLink::orderBy('position')->get();
        $links = $all->whereNull('parent_id')->flatMap(fn ($p) => collect([$p])->concat($all->where('parent_id', $p->id)))->values();
        return NavbarLinkResource::collection($links);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'label'    => ['required', 'array'],
            'label.ru' => ['required', 'string', 'max:200'],
            'label.uz' => ['nullable', 'string', 'max:200'],
            'label.en' => ['nullable', 'string', 'max:200'],
            'href'     => ['required', 'string', 'max:500'],
            // один уровень вложенности: родитель — только пункт верхнего уровня
            'parent_id' => ['nullable', 'integer', Rule::exists('navbar_links', 'id')->whereNull('parent_id')],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['position'] ??= (NavbarLink::max('position') ?? 0) + 1;

        $link = NavbarLink::create($data);

        Cache::forget('navbar_links');

        return (new NavbarLinkResource($link))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(Request $request, NavbarLink $navbarLink): NavbarLinkResource
    {
        $data = $request->validate([
            'label'    => ['sometimes', 'array'],
            'label.ru' => ['required_with:label', 'string', 'max:200'],
            'label.uz' => ['nullable', 'string', 'max:200'],
            'label.en' => ['nullable', 'string', 'max:200'],
            'href'     => ['sometimes', 'string', 'max:500'],
            'parent_id' => ['nullable', 'integer', Rule::exists('navbar_links', 'id')->whereNull('parent_id'), Rule::notIn([$navbarLink->id])],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        // у пункта со вложенными нельзя сделать родителя
        if (! empty($data['parent_id']) && $navbarLink->children()->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['parent_id' => 'У пункта есть вложенные ссылки — его нельзя вложить в другой']);
        }
        $navbarLink->update($data);

        Cache::forget('navbar_links');

        return new NavbarLinkResource($navbarLink->fresh());
    }

    public function destroy(NavbarLink $navbarLink): JsonResponse
    {
        $navbarLink->delete();

        Cache::forget('navbar_links');

        return response()->json(['message' => 'Link deleted.']);
    }
}
