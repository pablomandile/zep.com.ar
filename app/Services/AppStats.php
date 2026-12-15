<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\Link;
use App\Models\LinkClick;
use App\Models\User;
use App\Services\Concerns\CountsClicksPerDay;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\Builder as BuilderContract;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Uso de toda la app, para el admin. Los links eliminados no cuentan en ningún
 * número: así las tarjetas coinciden con la suma de las tablas.
 */
class AppStats
{
    use CountsClicksPerDay;

    public const SORTS = ['period', 'total', 'recent'];

    private const PER_PAGE = 25;

    /**
     * @return array<string, mixed>
     */
    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $clicks = LinkClick::query()
            ->whereBetween('clicked_at', [$from, $to])
            ->whereHas('link');

        return [
            'period_clicks' => (clone $clicks)->count(),
            'total_clicks' => (int) Link::query()->sum('clicks_count'),
            'unique_visitors' => (clone $clicks)->distinct()->count('ip_hash'),
            'links' => Link::query()->count(),
            'new_links' => Link::query()->whereBetween('created_at', [$from, $to])->count(),
            'users' => User::query()->count(),
            'new_users' => User::query()->whereBetween('created_at', [$from, $to])->count(),
            'pending_users' => User::query()->where('status', UserStatus::Pending)->count(),
            'per_day' => $this->clicksPerDay((clone $clicks)->toBase(), $from, $to),
        ];
    }

    /**
     * Los links con los clics que recibió cada uno.
     *
     * @return LengthAwarePaginator<int, Link>
     */
    public function links(CarbonInterface $from, CarbonInterface $to, string $sort, string $search): LengthAwarePaginator
    {
        return Link::query()
            ->with('user:id,name,email')
            ->withCount(['clicks as period_clicks' => fn (BuilderContract $q) => $q->whereBetween('clicked_at', [$from, $to])])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('code', 'like', "%{$search}%")
                ->orWhere('original_url', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))))
            ->orderByDesc(match ($sort) {
                'total' => 'clicks_count',
                'recent' => 'last_clicked_at',
                default => 'period_clicks',
            })
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Los usuarios con los links que crearon y los clics que recibieron.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function users(CarbonInterface $from, CarbonInterface $to, string $sort, string $search): LengthAwarePaginator
    {
        $inPeriod = fn (BuilderContract $q) => $q->whereBetween('clicked_at', [$from, $to]);

        return User::query()
            ->select(['id', 'name', 'email', 'status'])
            ->withCount([
                'links',
                'links as clicked_links_count' => fn (BuilderContract $q) => $q->whereHas('clicks', $inPeriod),
                'clicks as period_clicks' => $inPeriod,
            ])
            ->withSum('links as total_clicks', 'clicks_count')
            ->withMax('links as last_link_at', 'created_at')
            ->withCasts(['total_clicks' => 'integer', 'last_link_at' => 'datetime'])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderByDesc(match ($sort) {
                'total' => 'total_clicks',
                'recent' => 'last_link_at',
                default => 'period_clicks',
            })
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }
}
