<?php

namespace Tests\Feature;

use App\Models\Link;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminStatsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $ana;

    private User $beto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Admin', 'email' => 'admin@zep.test']);
        $this->ana = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.com']);
        $this->beto = User::factory()->create(['name' => 'Beto', 'email' => 'beto@example.com']);
    }

    public function test_only_the_admin_can_see_it()
    {
        $this->get(route('admin.stats.index'))->assertRedirect(route('login'));
        $this->actingAs($this->ana)->get(route('admin.stats.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.stats.index'))->assertOk();
    }

    public function test_summary_counts_the_period_and_ignores_deleted_links()
    {
        $this->linkWithClicks($this->ana, 'aaa', recent: 3, old: 2);
        $this->linkWithClicks($this->ana, 'bbb', recent: 1, old: 0);
        $this->linkWithClicks($this->ana, 'del', recent: 5, old: 5)->delete();
        User::factory()->pending()->create(['created_at' => now()->subYear()]);

        $this->stats()->assertInertia(fn (Assert $page) => $page
            ->component('admin/Stats')
            ->where('summary.period_clicks', 4)
            ->where('summary.total_clicks', 6)
            // Cada link repite los mismos visitantes: 3 distintos en el período.
            ->where('summary.unique_visitors', 3)
            ->where('summary.links', 2)
            ->where('summary.new_links', 2)
            ->where('summary.users', 4)
            ->where('summary.new_users', 3)
            ->where('summary.pending_users', 1)
            ->has('summary.per_day', 30)
            ->where('summary.per_day.29.clicks', 4)
            ->where('summary.per_day.28.clicks', 0)
            ->has('links.data', 2)
            ->where('users', null));
    }

    public function test_links_show_their_clicks_and_can_be_sorted()
    {
        $this->linkWithClicks($this->ana, 'aaa', recent: 3, old: 0);
        $this->linkWithClicks($this->beto, 'bbb', recent: 1, old: 9);
        $this->linkWithClicks($this->beto, 'ccc', recent: 0, old: 0);

        $this->stats()->assertInertia(fn (Assert $page) => $page
            ->where('links.data.0.code', 'aaa')
            ->where('links.data.0.period_clicks', 3)
            ->where('links.data.0.clicks_count', 3)
            ->where('links.data.0.user.email', 'ana@example.com')
            ->where('links.data.1.code', 'bbb')
            ->where('links.data.1.period_clicks', 1)
            ->where('links.data.1.clicks_count', 10)
            ->where('links.data.2.code', 'ccc')
            ->where('links.data.2.period_clicks', 0));

        $this->stats(['sort' => 'total'])->assertInertia(fn (Assert $page) => $page
            ->where('links.data.0.code', 'bbb'));

        // Con un año de rango entran también los viejos.
        $this->stats(['days' => 365])->assertInertia(fn (Assert $page) => $page
            ->where('links.data.0.code', 'bbb')
            ->where('links.data.0.period_clicks', 10));
    }

    public function test_users_show_their_links_and_clicks()
    {
        $this->linkWithClicks($this->ana, 'aaa', recent: 2, old: 1);
        $this->linkWithClicks($this->ana, 'bbb', recent: 0, old: 4);
        $this->linkWithClicks($this->ana, 'del', recent: 5, old: 0)->delete();

        $this->stats(['tab' => 'users'])->assertInertia(fn (Assert $page) => $page
            ->where('links', null)
            ->has('users.data', 3)
            ->where('users.data.0.email', 'ana@example.com')
            ->where('users.data.0.links_count', 2)
            ->where('users.data.0.clicked_links_count', 1)
            ->where('users.data.0.period_clicks', 2)
            ->where('users.data.0.total_clicks', 7)
            ->whereNot('users.data.0.last_link_at', null)
            ->where('users.data.1.email', 'beto@example.com')
            ->where('users.data.1.links_count', 0)
            ->where('users.data.1.period_clicks', 0)
            ->where('users.data.1.last_link_at', null));
    }

    public function test_search_filters_both_tabs()
    {
        $this->linkWithClicks($this->ana, 'aaa', recent: 1, old: 0);
        $this->linkWithClicks($this->beto, 'bbb', recent: 1, old: 0);

        $this->stats(['search' => 'beto@'])->assertInertia(fn (Assert $page) => $page
            ->has('links.data', 1)
            ->where('links.data.0.code', 'bbb'));

        $this->stats(['tab' => 'users', 'search' => 'Ana'])->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.email', 'ana@example.com'));
    }

    public function test_invalid_parameters_fall_back_to_the_defaults()
    {
        $this->stats(['days' => 9999, 'tab' => 'otra', 'sort' => 'password'])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters', ['days' => 30, 'tab' => 'links', 'sort' => 'period', 'search' => '']));
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function stats(array $query = [])
    {
        return $this->actingAs($this->admin)->get(route('admin.stats.index', $query))->assertOk();
    }

    /**
     * Un link con clics de hoy ($recent) y de hace 60 días ($old).
     */
    private function linkWithClicks(User $user, string $code, int $recent, int $old): Link
    {
        $link = Link::factory()->for($user)->create(['code' => $code]);

        foreach ([[$recent, now()], [$old, now()->subDays(60)]] as [$count, $date]) {
            for ($i = 0; $i < $count; $i++) {
                $link->clicks()->create(['clicked_at' => $date, 'ip_hash' => hash('sha256', (string) $i)]);
            }
        }

        $link->forceFill(['clicks_count' => $recent + $old])->save();

        return $link;
    }
}
