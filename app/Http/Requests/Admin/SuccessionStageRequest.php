<?php

namespace App\Http\Requests\Admin;

use App\Support\Normalizer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SuccessionStageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation (): void
    {
        $first_name = $this->input('firstname');
        $last_name = $this->input('lastname');
        $email = $this->input('email');
        $password = $this->input('password');

        $this->merge([
            'firstname' => is_string($first_name) ? trim($first_name) :null,
            'lastname' => is_string($last_name) ? trim($last_name) :null,
            'email' => is_string($email) ? Normalizer::normalizeEmail($email) :null,
            'password' => is_string($password) ? $password :null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'firstname' => ['nullable', 'string', 'max:255'],
            'lastname' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
        ];
    }
}
