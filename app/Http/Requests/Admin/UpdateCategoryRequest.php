<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryGroup;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Category $category */
        $category = $this->route('category');

        return [
            'name' => [
                'required', 'string', 'min:3', 'max:80',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'group' => ['required', Rule::enum(CategoryGroup::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama kategori',
            'group' => 'grup',
        ];
    }
}
