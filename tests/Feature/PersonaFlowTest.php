<?php

namespace Tests\Feature;

use App\Models\ProfileCheck;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersonaFlowTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGitHub(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.github.com/users/octocat/repos*' => Http::response([
                ['name' => 'hello', 'fork' => false, 'stargazers_count' => 120, 'language' => 'PHP',
                    'description' => 'Hello world', 'pushed_at' => '2026-12-01T16:30:00Z'],
                ['name' => 'night', 'fork' => false, 'stargazers_count' => 5, 'language' => 'PHP',
                    'description' => '', 'pushed_at' => '2026-12-02T17:00:00Z'],
                ['name' => 'forked', 'fork' => true, 'stargazers_count' => 999, 'language' => 'Go',
                    'description' => 'fork', 'pushed_at' => '2026-11-01T03:00:00Z'],
            ]),
            'api.github.com/users/octocat' => Http::response([
                'login' => 'octocat', 'name' => 'The Octocat', 'followers' => 50, 'public_repos' => 3,
                'avatar_url' => 'https://avatars.githubusercontent.com/u/583231',
            ]),
            'api.github.com/users/*' => Http::response(['message' => 'Not Found'], 404),
            'github.com/octocat.png*' => Http::response('PNGBYTES', 200, ['Content-Type' => 'image/png']),
        ]);
    }

    public function test_home_page_renders_form_and_recent_checks(): void
    {
        ProfileCheck::create([
            'username' => 'someone', 'name' => 'Some One', 'avatar_url' => 'https://example.com/a.png',
            'persona_title' => 'Repo Hoarder', 'overall_score' => 42,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Cek Vibe')
            ->assertSee('Repo Hoarder');
    }

    public function test_search_cleans_input_and_redirects(): void
    {
        $this->post('/search', ['username' => '  @octo cat '])
            ->assertRedirect('/u/octocat');
    }

    public function test_search_rejects_invalid_username(): void
    {
        $this->post('/search', ['username' => '../etc/passwd'])
            ->assertSessionHasErrors('username');
    }

    public function test_result_page_shows_card_and_saves_check(): void
    {
        $this->fakeGitHub();

        $this->get('/u/octocat')
            ->assertOk()
            ->assertSee('id="persona-card"', false)
            ->assertSee('The Octocat')
            ->assertSee('/avatar/octocat')
            ->assertSee('Download Kartu (PNG)');

        $check = ProfileCheck::firstWhere('username', 'octocat');
        $this->assertNotNull($check);
        $this->assertSame('The Octocat', $check->name);
    }

    public function test_unknown_user_redirects_home_with_error(): void
    {
        $this->fakeGitHub();

        $this->get('/u/ghost-user-xyz')
            ->assertRedirect(route('home'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('profile_checks', 0);
    }

    public function test_avatar_proxy_returns_png(): void
    {
        $this->fakeGitHub();

        $this->get('/avatar/octocat')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }
}
