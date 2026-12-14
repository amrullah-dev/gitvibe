<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Throwable;

class PersonaAnalyzerService
{
    private const TIMEZONE = 'Asia/Jakarta';

    private const NOCTURNAL_SAMPLE = 15;

    /**
     * @param  array<string, mixed>  $user
     * @param  list<array<string, mixed>>  $repos
     * @return array{
     *     metrics: array{hype: int, grind: int, nocturnal: int, hygiene: int},
     *     overall: int,
     *     top_language: string|null,
     *     language_count: int,
     *     stats: array{repos: int, own_repos: int, stars: int, followers: int},
     *     persona: array{title: string, tagline: string, emoji: string}
     * }
     */
    public function analyze(array $user, array $repos): array
    {
        $ownRepos = array_values(array_filter($repos, fn (array $r) => empty($r['fork'])));
        $totalStars = (int) array_sum(array_map(fn (array $r) => (int) ($r['stargazers_count'] ?? 0), $ownRepos));
        $followers = (int) ($user['followers'] ?? 0);

        [$topLanguage, $languageCount] = $this->languages($ownRepos);

        $metrics = [
            'hype' => $this->hype($followers, $totalStars),
            'grind' => $this->grind($ownRepos),
            'nocturnal' => $this->nocturnal($repos),
            'hygiene' => $this->hygiene($repos),
        ];

        $overall = (int) round(array_sum($metrics) / count($metrics));

        return [
            'metrics' => $metrics,
            'overall' => $overall,
            'top_language' => $topLanguage,
            'language_count' => $languageCount,
            'stats' => [
                'repos' => (int) ($user['public_repos'] ?? count($repos)),
                'own_repos' => count($ownRepos),
                'stars' => $totalStars,
                'followers' => $followers,
            ],
            'persona' => $this->persona($metrics, $overall, $topLanguage, $languageCount, count($ownRepos)),
        ];
    }

    /** Log scale: ~10 → 25, ~100 → 50, ~1k → 75, 10k+ → 100. */
    private function hype(int $followers, int $stars): int
    {
        return $this->clamp(log10(1 + $followers + $stars) * 25);
    }

    /**
     * 60 pts for volume of original repos, 40 pts for repos pushed in the last 90 days.
     *
     * @param  list<array<string, mixed>>  $ownRepos
     */
    private function grind(array $ownRepos): int
    {
        $cutoff = CarbonImmutable::now()->subDays(90);
        $active = count(array_filter($ownRepos, function (array $r) use ($cutoff) {
            $pushed = $this->parseDate($r['pushed_at'] ?? null);

            return $pushed !== null && $pushed->greaterThan($cutoff);
        }));

        return $this->clamp(min(60, count($ownRepos) * 2) + min(40, $active * 8));
    }

    /**
     * Share of the latest pushes that happened between 22:00 and 04:00 WIB.
     *
     * @param  list<array<string, mixed>>  $repos
     */
    private function nocturnal(array $repos): int
    {
        $pushes = array_values(array_filter(array_map(
            fn (array $r) => $this->parseDate($r['pushed_at'] ?? null),
            $repos,
        )));

        if ($pushes === []) {
            return 0;
        }

        usort($pushes, fn (CarbonImmutable $a, CarbonImmutable $b) => $b <=> $a);
        $sample = array_slice($pushes, 0, self::NOCTURNAL_SAMPLE);

        $lateNight = count(array_filter($sample, function (CarbonImmutable $pushedAt) {
            $hour = (int) $pushedAt->setTimezone(self::TIMEZONE)->format('G');

            return $hour >= 22 || $hour < 4;
        }));

        return $this->clamp($lateNight / count($sample) * 100);
    }

    /** @param  list<array<string, mixed>>  $repos */
    private function hygiene(array $repos): int
    {
        if ($repos === []) {
            return 0;
        }

        $described = count(array_filter(
            $repos,
            fn (array $r) => is_string($r['description'] ?? null) && trim($r['description']) !== '',
        ));

        return $this->clamp($described / count($repos) * 100);
    }

    /**
     * @param  list<array<string, mixed>>  $ownRepos
     * @return array{0: string|null, 1: int}
     */
    private function languages(array $ownRepos): array
    {
        $counts = [];
        foreach ($ownRepos as $repo) {
            $lang = $repo['language'] ?? null;
            if (is_string($lang) && $lang !== '') {
                $counts[$lang] = ($counts[$lang] ?? 0) + 1;
            }
        }

        if ($counts === []) {
            return [null, 0];
        }

        arsort($counts);

        return [(string) array_key_first($counts), count($counts)];
    }

    /**
     * @param  array{hype: int, grind: int, nocturnal: int, hygiene: int}  $m
     * @return array{title: string, tagline: string, emoji: string}
     */
    private function persona(array $m, int $overall, ?string $topLang, int $langCount, int $ownRepoCount): array
    {
        $lang = $topLang ?? 'Code';

        return match (true) {
            $ownRepoCount === 0 || $overall < 15 => [
                'title' => 'The Ghost Lurker',
                'tagline' => 'Akunnya ada, commit-nya entah di mana. Mungkin lagi sibuk nge-star repo orang sambil bilang "nanti aku bikin juga".',
                'emoji' => '👻',
            ],
            $m['nocturnal'] >= 50 => [
                'title' => "The 2 AM {$lang} Alchemist",
                'tagline' => "Kode terbaiknya lahir pas orang lain tidur. Kopi sachet, lampu kamar mati, dan {$lang} yang entah kenapa jalan di percobaan ke-17.",
                'emoji' => '🦇',
            ],
            $m['hype'] >= 70 => [
                'title' => 'Open-Source Rockstar',
                'tagline' => 'Push sekali, notifikasi star bunyi terus. Issue-nya lebih ramai dari grup WhatsApp keluarga.',
                'emoji' => '🎸',
            ],
            $ownRepoCount >= 30 && $m['hygiene'] < 40 => [
                'title' => 'Repo Hoarder',
                'tagline' => 'Bikin repo itu gampang, nyelesainnya urusan nanti. Separuh isinya "test-project-final-v2-beneran".',
                'emoji' => '📦',
            ],
            $langCount >= 6 => [
                'title' => 'Framework Hopper',
                'tagline' => "Baru hafal satu framework, udah pindah ke yang lebih hype. {$langCount} bahasa dicoba, semuanya \"cuma buat belajar\".",
                'emoji' => '🐸',
            ],
            $m['hygiene'] < 25 => [
                'title' => 'Silent Cowboy Coder',
                'tagline' => 'Description? README? Itu buat orang yang ragu. Push langsung ke main, dokumentasinya ada di kepala.',
                'emoji' => '🤠',
            ],
            default => [
                'title' => "{$lang} Pragmatic Builder",
                'tagline' => "Nggak banyak drama, nggak ikut-ikutan tren. Pakai {$lang}, kerjaan beres, pulang tepat waktu.",
                'emoji' => '🛠️',
            ],
        };
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private function clamp(float|int $value): int
    {
        return (int) max(0, min(100, round($value)));
    }
}
