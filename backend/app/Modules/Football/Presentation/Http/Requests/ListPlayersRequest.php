<?php

declare(strict_types=1);

namespace App\Modules\Football\Presentation\Http\Requests;

use App\Modules\Football\Domain\DTOs\PlayerFilters;
use Illuminate\Foundation\Http\FormRequest;

final class ListPlayersRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'team' => ['nullable', 'integer', 'min:1'],
            'position' => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function toFilters(): PlayerFilters
    {
        return new PlayerFilters(
            search: $this->filled('search') ? $this->string('search')->trim()->toString() : null,
            teamId: $this->filled('team') ? $this->integer('team') : null,
            position: $this->filled('position') ? $this->string('position')->trim()->toString() : null,
            perPage: $this->integer('per_page', 20),
        );
    }
}
