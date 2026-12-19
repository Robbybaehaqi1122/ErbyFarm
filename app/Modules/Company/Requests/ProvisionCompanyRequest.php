<?php

namespace App\Modules\Company\Requests;

use App\Modules\User\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ProvisionCompanyRequest extends FormRequest
{
    /**
     * Only the platform developer may provision a company.
     */
    public function authorize(): bool
    {
        return $this->user()?->hasRole(Role::Developer->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'confirmed', Password::defaults()],
            'admin_phone' => ['nullable', 'string', 'max:255'],
            'admin_address' => ['nullable', 'string'],
            'admin_state' => ['nullable', 'string', 'max:255'],
            'admin_zip_code' => ['nullable', 'string', 'max:20'],
            'admin_country' => ['nullable', 'string', 'max:255'],
            'admin_language' => ['nullable', 'string', 'max:255'],
            'admin_timezone' => ['nullable', 'string', 'max:255'],
            'admin_currency' => ['nullable', 'string', 'max:10'],
        ];
    }
}
