<?php

declare(strict_types=1);

namespace App\Modules\Football\Presentation\Http\Requests;

use App\Modules\Football\Domain\DTOs\TeamFilters;
use Illuminate\Foundation\Http\FormRequest;

final class ListTeamsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'competition' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function toFilters(): TeamFilters
    {
        return new TeamFilters(
            search: $this->filled('search') ? $this->string('search')->trim()->toString() : null,
            competitionId: $this->filled('competition') ? $this->integer('competition') : null,
            perPage: $this->integer('per_page', 20),
        );
    }
}
