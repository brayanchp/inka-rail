<?php

declare(strict_types=1);

namespace App\Modules\Access\Presentation\Http\Requests;

use App\Modules\Access\Domain\DTOs\UserFilters;
use Illuminate\Foundation\Http\FormRequest;

final class ListUsersRequest extends FormRequest
{
    private const int DEFAULT_PER_PAGE = 15;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function toFilters(): UserFilters
    {
        $status = $this->input('status');

        return new UserFilters(
            search: $this->filled('search') ? $this->string('search')->trim()->toString() : null,
            role: $this->filled('role') ? $this->string('role')->toString() : null,
            isActive: $status === null ? null : $status === 'active',
            perPage: $this->integer('per_page', self::DEFAULT_PER_PAGE),
        );
    }
}
