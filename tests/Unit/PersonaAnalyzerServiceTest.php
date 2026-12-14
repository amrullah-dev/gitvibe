<?php

namespace Tests\Unit;

use App\Services\PersonaAnalyzerService;
use PHPUnit\Framework\TestCase;

class PersonaAnalyzerServiceTest extends TestCase
{
    public function test_user_without_repos_is_ghost_lurker(): void
    {
        $result = (new PersonaAnalyzerService())->analyze(['followers' => 0], []);

        $this->assertSame('The Ghost Lurker', $result['persona']['title']);
        $this->assertSame(0, $result['overall']);
        $this->assertNull($result['top_language']);
    }

    public function test_late_night_pushes_make_an_alchemist(): void
    {
        // 16:00–20:59 UTC = 23:00–03:59 WIB
        $repos = array_map(fn (int $i) => [
            'fork' => false,
            'stargazers_count' => 1,
            'language' => 'PHP',
            'description' => 'repo ' . $i,
            'pushed_at' => sprintf('2026-12-%02dT17:15:00Z', $i + 1),
        ], range(0, 9));

        $result = (new PersonaAnalyzerService())->analyze(['followers' => 3], $repos);

        $this->assertSame(100, $result['metrics']['nocturnal']);
        $this->assertSame(100, $result['metrics']['hygiene']);
        $this->assertSame('The 2 AM PHP Alchemist', $result['persona']['title']);
        $this->assertSame('PHP', $result['top_language']);
        $this->assertSame(1, $result['language_count']);
    }

    public function test_metrics_stay_within_bounds(): void
    {
        $repos = array_map(fn (int $i) => [
            'fork' => false,
            'stargazers_count' => 50000,
            'language' => 'Lang' . ($i % 8),
            'description' => null,
            'pushed_at' => '2026-12-10T05:00:00Z',
        ], range(1, 100));

        $result = (new PersonaAnalyzerService())->analyze(['followers' => 100000], $repos);

        foreach ($result['metrics'] as $value) {
            $this->assertGreaterThanOrEqual(0, $value);
            $this->assertLessThanOrEqual(100, $value);
        }
        $this->assertSame('Open-Source Rockstar', $result['persona']['title']);
        $this->assertSame(8, $result['language_count']);
    }
}
