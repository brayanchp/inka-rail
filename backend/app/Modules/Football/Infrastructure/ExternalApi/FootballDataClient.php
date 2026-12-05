<?php

declare(strict_types=1);

namespace App\Modules\Football\Infrastructure\ExternalApi;

use App\Modules\Football\Domain\Contracts\FootballDataProviderInterface;
use App\Modules\Football\Domain\DTOs\CompetitionImport;
use App\Modules\Football\Domain\DTOs\PlayerData;
use App\Modules\Football\Domain\Exceptions\CompetitionNotAvailableException;
use App\Shared\Domain\Exceptions\ExternalRateLimitExceededException;
use App\Shared\Domain\Exceptions\ExternalServiceUnavailableException;
use App\Shared\Domain\Exceptions\ResourceNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\Response;
use Psr\Log\LoggerInterface;

/**
 * The single class that talks to football-data.org (v4).
 */
final readonly class FootballDataClient implements FootballDataProviderInterface
{
    public const string SERVICE = 'football-data.org';

    private const int DEFAULT_RETRY_AFTER = 60;

    public function __construct(
        private Http $http,
        private FootballDataRateLimiter $rateLimiter,
        private FootballDataMapper $mapper,
        private LoggerInterface $logger,
        private string $baseUrl,
        private ?string $token,
        private int $timeoutSeconds,
    ) {}

    public function fetchCompetitions(): array
    {
        $response = $this->send('/competitions');
        $this->failOnUnexpectedStatus($response);

        return array_map($this->mapper->competition(...), $response->json('competitions', []));
    }

    public function fetchCompetitionTeams(string $competition): CompetitionImport
    {
        $response = $this->send('/competitions/'.rawurlencode($competition).'/teams');

        if ($response->notFound()) {
            throw new ResourceNotFoundException('competition', $competition);
        }

        if ($response->forbidden()) {
            throw new CompetitionNotAvailableException($competition);
        }

        $this->failOnUnexpectedStatus($response);

        return $this->mapper->competitionImport($response->json());
    }

    /**
     * Only used by background jobs, so it runs with background priority in the rate limiter.
     */
    public function fetchPlayer(int $playerId): PlayerData
    {
        $response = $this->send('/persons/'.$playerId, background: true);

        if ($response->notFound()) {
            throw new ResourceNotFoundException('player', $playerId);
        }

        $this->failOnUnexpectedStatus($response);

        return $this->mapper->player($response->json());
    }

    /**
     * @throws ExternalRateLimitExceededException
     * @throws ExternalServiceUnavailableException
     */
    private function send(string $path, bool $background = false): Response
    {
        if ($this->token === null || $this->token === '') {
            $this->logger->error('football-data.org token is missing: set FOOTBALL_DATA_TOKEN in backend/.env');
            throw new ExternalServiceUnavailableException(self::SERVICE);
        }

        $this->rateLimiter->acquire($background);

        try {
            $response = $this->http
                ->baseUrl($this->baseUrl)
                ->withHeaders(['X-Auth-Token' => $this->token])
                ->acceptJson()
                ->timeout($this->timeoutSeconds)
                ->get($path);
        } catch (ConnectionException $e) {
            $this->logger->warning('football-data.org is unreachable', ['path' => $path, 'error' => $e->getMessage()]);
            throw new ExternalServiceUnavailableException(self::SERVICE, $e);
        }

        $resetIn = $this->intHeader($response, 'X-RequestCounter-Reset');
        $this->rateLimiter->syncWithProvider($this->intHeader($response, 'X-RequestsAvailable'), $resetIn);

        if ($response->tooManyRequests()) {
            $retryAfter = $resetIn ?? self::DEFAULT_RETRY_AFTER;
            $this->rateLimiter->blockFor($retryAfter);
            throw new ExternalRateLimitExceededException(self::SERVICE, $retryAfter);
        }

        return $response;
    }

    /**
     * Anything other than success at this point is a provider/config problem, not the user's.
     */
    private function failOnUnexpectedStatus(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $this->logger->error('football-data.org answered with an unexpected status', [
            'status' => $response->status(),
            'body' => mb_substr($response->body(), 0, 500),
        ]);

        throw new ExternalServiceUnavailableException(self::SERVICE);
    }

    private function intHeader(Response $response, string $name): ?int
    {
        $value = $response->header($name);

        return is_numeric($value) ? (int) $value : null;
    }
}
