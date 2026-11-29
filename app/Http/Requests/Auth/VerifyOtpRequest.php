<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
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
        $code = $this->input('code');

        $this->merge([
            'code' => is_scalar($code) ? trim((string) $code) : '',
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     * Sinadyang lenient: ang format (digits:6) ay tinitingnan ng OtpService::verifyOtp
     * dahil ang mali ay failed attempt (hit ang limiter), hindi simpleng validation error.
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:64'],
        ];
    }
}
