<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GitHubFetcherService
{
    public const USERNAME_PATTERN = '/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,38})$/';

    private const API_BASE = 'https://api.github.com';

    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Fetch a GitHub user profile together with their latest public repositories.
     *
     * @return array{user: array<string, mixed>, repos: list<array<string, mixed>>}|null
     */
    public function fetch(string $username): ?array
    {
        if (! self::isValidUsername($username)) {
            return null;
        }

        $user = $this->cached("github:user:" . strtolower($username), "/users/{$username}");

        if (! is_array($user) || ! isset($user['login'])) {
            return null;
        }

        $repos = $this->cached(
            "github:repos:" . strtolower($username),
            "/users/{$username}/repos",
            ['per_page' => 100, 'sort' => 'updated'],
        );

        return [
            'user' => $user,
            'repos' => is_array($repos) ? array_values($repos) : [],
        ];
    }

    public static function isValidUsername(string $username): bool
    {
        return preg_match(self::USERNAME_PATTERN, $username) === 1;
    }

    /**
     * A cached null counts as a miss in Cache::remember, so failed lookups are retried next time.
     *
     * @param  array<string, scalar>  $query
     * @return array<mixed>|null
     */
    private function cached(string $key, string $path, array $query = []): ?array
    {
        return Cache::remember($key, self::CACHE_TTL_SECONDS, fn () => $this->get($path, $query));
    }

    /**
     * @param  array<string, scalar>  $query
     * @return array<mixed>|null
     */
    private function get(string $path, array $query = []): ?array
    {
        try {
            $response = $this->client()->get(self::API_BASE . $path, $query);
        } catch (ConnectionException $e) {
            Log::warning('GitHub API connection failed', ['path' => $path, 'error' => $e->getMessage()]);

            return null;
        }

        if ($response->failed()) {
            if ($response->status() !== 404) {
                Log::warning('GitHub API request failed', ['path' => $path, 'status' => $response->status()]);
            }

            return null;
        }

        $data = $response->json();

        return is_array($data) ? $data : null;
    }

    private function client(): PendingRequest
    {
        $client = Http::acceptJson()
            ->withHeaders([
                'User-Agent' => 'GitVibe',
                'X-GitHub-Api-Version' => '2022-11-28',
            ])
            ->timeout(10);

        $token = config('services.github.token');

        return is_string($token) && $token !== '' ? $client->withToken($token) : $client;
    }
}
