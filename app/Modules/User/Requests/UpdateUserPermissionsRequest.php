<?php

namespace App\Modules\User\Requests;

use App\Modules\User\Enums\ModulePermission;
use App\Modules\User\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserPermissionsRequest extends FormRequest
{
    /**
     * Only the platform developer may configure per-user module access.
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
            'permissions' => ['present', 'array'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::in(ModulePermission::values())],
        ];
    }
}
