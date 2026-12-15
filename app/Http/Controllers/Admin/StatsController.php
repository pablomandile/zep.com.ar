<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AppStats;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatsController extends Controller
{
    /**
     * Uso de la app: totales, clics por día y ranking de links o de usuarios.
     */
    public function index(Request $request, AppStats $stats): Response
    {
        $days = (int) $request->query('days', '30');
        $days = in_array($days, [7, 30, 90, 365], true) ? $days : 30;
        $tab = $request->query('tab') === 'users' ? 'users' : 'links';
        $sort = $request->query('sort');
        $sort = is_string($sort) && in_array($sort, AppStats::SORTS, true) ? $sort : 'period';
        $search = trim((string) $request->query('search'));

        $to = now()->endOfDay();
        $from = now()->subDays($days - 1)->startOfDay();

        return Inertia::render('admin/Stats', [
            // Closure: al cambiar de pestaña u orden solo se recarga la tabla.
            'summary' => fn () => $stats->summary($from, $to),
            'links' => $tab === 'links' ? $stats->links($from, $to, $sort, $search) : null,
            'users' => $tab === 'users' ? $stats->users($from, $to, $sort, $search) : null,
            'filters' => ['days' => $days, 'tab' => $tab, 'sort' => $sort, 'search' => $search],
        ]);
    }
}
