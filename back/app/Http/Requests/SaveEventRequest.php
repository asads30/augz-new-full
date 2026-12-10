<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function i18n(string $key, bool $required, int $max): array
    {
        return [
            $key          => [$required ? 'required' : 'nullable', 'array'],
            "{$key}.ru"   => [$required ? 'required' : 'nullable', 'string', "max:{$max}"],
            "{$key}.uz"   => ['nullable', 'string', "max:{$max}"],
            "{$key}.en"   => ['nullable', 'string', "max:{$max}"],
        ];
    }

    public function rules(): array
    {
        $id = $this->route('event')?->id;
        return array_merge(
            $this->i18n('title', true, 200),
            $this->i18n('summary', false, 400),
            $this->i18n('description', false, 10000),
            $this->i18n('location', false, 300),
            [
                'slug'                  => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('events', 'slug')->ignore($id)],
                'type'                  => ['required', Rule::in(Event::TYPES)],
                'format'                => ['required', Rule::in(Event::FORMATS)],
                'starts_at'             => ['required', 'date'],
                'ends_at'               => ['nullable', 'date', 'after:starts_at'],
                'online_url'            => ['nullable', 'url', 'max:500'],
                'recording_url'         => ['nullable', 'url', 'max:500'],
                'image'                 => ['nullable', 'string', 'max:500'],
                'speakers'              => ['nullable', 'array', 'max:10'],
                'speakers.*.name'       => ['required', 'string', 'max:120'],
                'speakers.*.role'       => ['nullable', 'array'],
                'speakers.*.role.*'     => ['nullable', 'string', 'max:200'],
                'speakers.*.photo'      => ['nullable', 'string', 'max:500'],
                'price'                 => ['nullable', 'integer', 'min:0', 'max:1000000000'],
                'capacity'              => ['nullable', 'integer', 'min:1', 'max:100000'],
                'registration_enabled'  => ['boolean'],
                'registration_deadline' => ['nullable', 'date'],
                'is_active'             => ['boolean'],
            ],
        );
    }

    public function messages(): array
    {
        return [
            'slug.regex'      => 'Адрес: латинские буквы, цифры и дефисы',
            'slug.unique'     => 'Такой адрес уже занят',
            'ends_at.after'   => 'Окончание должно быть позже начала',
            'title.ru.required' => 'Нужно название на русском',
        ];
    }
}
