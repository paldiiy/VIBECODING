<?php

namespace App\Http\Requests;

use App\Enums\Priority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:8', 'max:150'],
            'category_id' => [
                'required', 'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'location_id' => [
                'required', 'integer',
                Rule::exists('locations', 'id')->where('is_active', true),
            ],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.max' => 'Maksimal 3 lampiran per tiket.',
            'photos.*.max' => 'Ukuran tiap lampiran maksimal 2 MB.',
            'photos.*.mimes' => 'Lampiran harus berupa JPG, PNG, atau PDF.',
            'title.min' => 'Judul minimal 8 karakter agar mudah dipahami teknisi.',
            'description.min' => 'Deskripsi minimal 20 karakter.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'category_id' => 'kategori',
            'location_id' => 'lokasi',
            'description' => 'deskripsi',
            'priority' => 'prioritas',
            'photos' => 'lampiran',
        ];
    }
}
