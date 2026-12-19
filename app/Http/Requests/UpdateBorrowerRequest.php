<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateBorrowerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::user() && (Auth::user()->role === 'admin' || Auth::user()->role === 'staff');
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $borrowerId = $this->route('borrower') ? $this->route('borrower')->id : null;

        return [
            'npp' => [
                'required',
                'string',
                'max:20',
                Rule::unique('borrowers', 'npp')->ignore($borrowerId),
            ],
            'name' => 'required|string|min:2|max:255',
            'division' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
        ];
    }

    /**
     * Get custom error messages.
     */
    public function messages(): array
    {
        return [
            'npp.required' => 'NPP is required.',
            'npp.unique' => 'This NPP is already registered.',
            'npp.max' => 'NPP must not exceed 20 characters.',
            'name.required' => 'Borrower name is required.',
            'name.min' => 'Borrower name must be at least 2 characters.',
            'name.max' => 'Borrower name must not exceed 255 characters.',
            'division.required' => 'Division is required.',
            'division.max' => 'Division must not exceed 100 characters.',
            'phone.max' => 'Phone number must not exceed 20 characters.',
        ];
    }

    /**
     * Get custom attribute names.
     */
    public function attributes(): array
    {
        return [
            'npp' => 'NPP',
            'name' => 'borrower name',
            'division' => 'division',
            'phone' => 'phone number',
        ];
    }
}
