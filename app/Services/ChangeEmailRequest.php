<?php

namespace App\Http\Requests;

use App\Support\Normalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeEmailRequest extends FormRequest
{
    protected $redirectRoute = 'admin.settings';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $new_email = $this->input('new_email');

        $this->merge([
            'new_email' => is_string($new_email) ? Normalizer::normalizeEmail($new_email) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'new_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'current_password' => ['required', 'string', 'max:255'],
        ];
    }
}