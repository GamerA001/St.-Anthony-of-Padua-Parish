<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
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
     * Sanitation lang. Ang password policy at `confirmed` ay tinitingnan sa
     * PasswordResetService::resetPassword (sa loob ng lock, kasama ang limiter hit).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => ['nullable', 'string', 'max:255'],
            'password_confirmation' => ['nullable', 'string', 'max:255'],
        ];
    }
}
