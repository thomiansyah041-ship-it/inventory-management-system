<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBrandRequest extends FormRequest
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
        $brandId = $this->route('brand') ? $this->route('brand')->id : null;

        return [
            'name' => 'required|string|min:2|max:255',
            'code' => [
                'required',
                'string',
                'max:5',
                'alpha_num',
                Rule::unique('brands', 'code')->ignore($brandId),
            ],
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Brand name is required.',
            'name.min' => 'Brand name must be at least 2 characters.',
            'code.required' => 'Brand code is required.',
            'code.max' => 'Brand code cannot exceed 5 characters.',
            'code.alpha_num' => 'Brand code must contain only letters and numbers.',
            'code.unique' => 'This brand code is already taken.',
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
