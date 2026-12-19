<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $categoryId = $this->route('category') ? $this->route('category')->id : null;

        return [
            'name' => 'required|string|min:2|max:255',
            'code' => [
                'required',
                'string',
                'max:5',
                'alpha_num',
                Rule::unique('categories', 'code')->ignore($categoryId),
            ],
            'type' => 'required|in:asset,consumable',
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Category name is required.',
            'name.min' => 'Category name must be at least 2 characters.',
            'code.required' => 'Category code is required.',
            'code.max' => 'Category code cannot exceed 5 characters.',
            'code.alpha_num' => 'Category code must contain only letters and numbers.',
            'code.unique' => 'This category code is already taken.',
            'type.required' => 'Category type is required.',
            'type.in' => 'Category type must be either asset or consumable.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper($this->code),
        ]);
    }
}
