<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Публичные поля мероприятия; в админке (api/admin/*) — плюс служебные. Ссылка на трансляцию наружу не отдаётся. */
class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $taken = $this->registrations_taken ?? $this->takenSeats();
        $past = $this->isPast();
        $admin = $request->is('api/admin/*');

        return [
            'id'          => $this->id,
            'slug'        => $this->slug,
            'title'       => $this->title,
            'summary'     => $this->summary,
            'description' => $this->description,
            'type'        => $this->type,
            'format'      => $this->format,
            'starts_at'   => $this->starts_at?->toIso8601String(),
            'ends_at'     => $this->ends_at?->toIso8601String(),
            'location'    => $this->location,
            'image'       => $this->image,
            'speakers'    => $this->speakers ?? [],
            'price'       => $this->price ?: null,
            'capacity'    => $this->capacity,
            'spots_left'  => $this->capacity ? max(0, $this->capacity - $taken) : null,
            'is_past'     => $past,
            'registration'  => $this->registrationBlock($taken) ?? 'open', // open|disabled|closed|full
            'recording_url' => $past ? $this->recording_url : null,
            'has_online_link' => (bool) $this->online_url,
            $this->mergeWhen($admin, fn () => [
                'online_url'            => $this->online_url,
                'recording_url'         => $this->recording_url,
                'registration_enabled'  => $this->registration_enabled,
                'registration_deadline' => $this->registration_deadline?->toIso8601String(),
                'is_active'             => $this->is_active,
                'registrations_count'   => $taken,
                'registrations_new'     => $this->registrations_new ?? null,
            ]),
        ];
    }
}
