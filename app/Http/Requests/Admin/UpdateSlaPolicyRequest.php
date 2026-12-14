<?php

namespace App\Http\Requests\Admin;

use App\Enums\Priority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSlaPolicyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'policies' => ['required', 'array'],
            'policies.*.response_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'policies.*.resolution_hours' => ['required', 'integer', 'min:1', 'max:1440'],
        ];

        foreach (Priority::cases() as $priority) {
            $rules["policies.{$priority->value}"] = ['required', 'array'];
        }

        return $rules;
    }

    /**
     * Pastikan target penyelesaian tidak lebih cepat dari target respons.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach (Priority::cases() as $priority) {
                    $values = $this->input("policies.{$priority->value}");

                    if (! is_array($values)) {
                        continue;
                    }

                    if ((int) $values['resolution_hours'] < (int) $values['response_hours']) {
                        $validator->errors()->add(
                            "policies.{$priority->value}.resolution_hours",
                            "Target selesai {$priority->label()} tidak boleh lebih cepat dari target diambil.",
                        );
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'policies.required' => 'Kebijakan SLA wajib diisi untuk setiap prioritas.',
            'policies.*.response_hours.required' => 'Target diambil wajib diisi.',
            'policies.*.response_hours.integer' => 'Target diambil harus berupa angka jam.',
            'policies.*.response_hours.min' => 'Target diambil minimal 1 jam.',
            'policies.*.response_hours.max' => 'Target diambil maksimal 720 jam.',
            'policies.*.resolution_hours.required' => 'Target selesai wajib diisi.',
            'policies.*.resolution_hours.integer' => 'Target selesai harus berupa angka jam.',
            'policies.*.resolution_hours.min' => 'Target selesai minimal 1 jam.',
            'policies.*.resolution_hours.max' => 'Target selesai maksimal 1440 jam.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'policies.*.response_hours' => 'target diambil',
            'policies.*.resolution_hours' => 'target selesai',
        ];
    }
}
