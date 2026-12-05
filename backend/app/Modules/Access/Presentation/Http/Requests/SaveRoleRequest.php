<?php

declare(strict_types=1);

namespace App\Modules\Access\Presentation\Http\Requests;

use App\Modules\Access\Domain\DTOs\RoleData;
use App\Modules\Access\Domain\Enums\PermissionName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Used to create (POST) and update (PUT) roles.
 */
final class SaveRoleRequest extends FormRequest
{
    /**
     * @return array<string, list<string|ValidationRule|object>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:50', 'regex:/^[a-z0-9][a-z0-9_-]*$/',
                Rule::unique('roles', 'name')->where('guard_name', 'api')->ignore($this->route('role')),
            ],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::in(PermissionName::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'The name may only contain lowercase letters, numbers, dashes and underscores.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => mb_strtolower(trim($this->input('name')))]);
        }
    }

    public function toRoleData(): RoleData
    {
        return new RoleData(
            name: $this->string('name')->toString(),
            permissions: array_values($this->array('permissions')),
        );
    }
}
