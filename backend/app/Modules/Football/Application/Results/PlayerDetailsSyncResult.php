<?php

declare(strict_types=1);

namespace App\Modules\Football\Application\Results;

final readonly class PlayerDetailsSyncResult
{
    /**
     * @param  ?int  $retryAfterSeconds  set when the run stopped early (quota used up or provider down)
     */
    public function __construct(
        public int $synced,
        public int $remaining,
        public ?int $retryAfterSeconds = null,
    ) {}

    public function isFinished(): bool
    {
        return $this->remaining === 0;
    }
}
