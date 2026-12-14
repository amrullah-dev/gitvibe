<?php

namespace App\Http\Controllers;

use App\Models\ProfileCheck;
use App\Services\GitHubFetcherService;
use App\Services\PersonaAnalyzerService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class PersonaController extends Controller
{
    public function __construct(
        private readonly GitHubFetcherService $fetcher,
        private readonly PersonaAnalyzerService $analyzer,
    ) {}

    public function home(): View
    {
        $recent = ProfileCheck::query()->latest('updated_at')->limit(8)->get();

        return view('home', ['recent' => $recent]);
    }

    public function search(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => preg_replace('/[@\s]+/u', '', (string) $request->input('username', '')),
        ]);

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:39', 'regex:' . GitHubFetcherService::USERNAME_PATTERN],
        ], [
            'username.required' => 'Username GitHub wajib diisi.',
            'username.max' => 'Username GitHub maksimal 39 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, dan tanda hubung.',
        ]);

        return redirect()->route('result', ['username' => $validated['username']]);
    }

    public function result(string $username): View|RedirectResponse
    {
        $data = $this->fetcher->fetch($username);

        if ($data === null) {
            return redirect()->route('home')
                ->with('error', "User GitHub \"{$username}\" tidak ditemukan atau API GitHub sedang membatasi request. Coba lagi nanti.");
        }

        $user = $data['user'];
        $analysis = $this->analyzer->analyze($user, $data['repos']);

        ProfileCheck::updateOrCreate(
            ['username' => $user['login']],
            [
                'name' => $user['name'] ?? null,
                'avatar_url' => (string) ($user['avatar_url'] ?? ''),
                'persona_title' => $analysis['persona']['title'],
                'overall_score' => $analysis['overall'],
            ],
        );

        return view('result', [
            'user' => $user,
            'analysis' => $analysis,
        ]);
    }

    /**
     * Same-origin avatar proxy so html-to-image can embed the picture without CORS errors.
     */
    public function avatar(string $username): Response
    {
        $encoded = Cache::remember('github:avatar:' . strtolower($username), 3600, function () use ($username) {
            try {
                $response = Http::withHeaders(['User-Agent' => 'GitVibe'])
                    ->timeout(10)
                    ->get("https://github.com/{$username}.png", ['size' => 200]);
            } catch (ConnectionException) {
                return null;
            }

            return $response->successful() ? base64_encode($response->body()) : null;
        });

        abort_if(! is_string($encoded), 404);

        return response(base64_decode($encoded), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
