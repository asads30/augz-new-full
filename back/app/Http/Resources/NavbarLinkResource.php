<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NavbarLinkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'parent_id' => $this->parent_id,
            'label'    => $this->label,
            'href'     => $this->href,
            'position' => $this->position,
            // вложенные пункты (выпадающее меню) — только в публичном ответе, где они загружены
            'children' => $this->whenLoaded('children', fn () => self::collection($this->children)),
        ];
    }
}
