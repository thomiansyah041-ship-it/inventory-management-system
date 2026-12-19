<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateStaffRequest extends FormRequest
{
  /**
   * Determine if the user is authorized to make this request.
   */
  public function authorize(): bool
  {
    return Auth::user()->hasRole('admin');
  }

  /**
   * Get the validation rules that apply to the request.
   */
  public function rules(): array
  {
    $userId = $this->route('staff') ? $this->route('staff')->id : null;

    return [
      'name' => 'required|string|min:2|max:255',
      'email' => [
        'required',
        'email',
        Rule::unique('users', 'email')->ignore($userId),
      ],
      'password' => [
        'nullable',
        'confirmed',
        Password::min(8)
          ->letters()
          ->mixedCase()
          ->numbers()
          ->symbols()
      ],
      'role' => 'required|in:staff,admin',
      'is_active' => 'boolean',
    ];
  }

  /**
   * Get custom error messages.
   */
  public function messages(): array
  {
    return [
      'name.required' => 'Staff name is required.',
      'name.min' => 'Staff name must be at least 2 characters.',
      'email.required' => 'Email address is required.',
      'email.email' => 'Please provide a valid email address.',
      'email.unique' => 'This email is already registered.',
      'password.confirmed' => 'Password confirmation does not match.',
      'role.required' => 'Please select a role.',
      'role.in' => 'Role must be either staff or admin.',
    ];
  }

  /**
   * Prepare the data for validation.
   */
  protected function prepareForValidation(): void
  {
    // Remove password from validation if it's empty (not being updated)
    if (empty($this->password)) {
      $this->request->remove('password');
      $this->request->remove('password_confirmation');
    }
  }
}
