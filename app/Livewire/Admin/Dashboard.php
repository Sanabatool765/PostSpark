<?php

namespace App\Livewire\Admin;

use App\Models\Generation;
use App\Models\SavedPost;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    /**
     * Real week-over-week % change for a model's `created_at` volume.
     * Returns null when the prior week has no records, since a percentage
     * change against a zero baseline isn't a meaningful number.
     */
    private function weeklyTrend(string $model): ?array
    {
        $now = Carbon::now();
        $thisWeekStart = $now->copy()->subDays(7);
        $lastWeekStart = $now->copy()->subDays(14);

        $thisWeek = $model::where('created_at', '>=', $thisWeekStart)->count();
        $lastWeek = $model::whereBetween('created_at', [$lastWeekStart, $thisWeekStart])->count();

        if ($lastWeek === 0) {
            return null;
        }

        $change = (($thisWeek - $lastWeek) / $lastWeek) * 100;

        return [
            'direction' => $change > 0 ? 'up' : ($change < 0 ? 'down' : 'flat'),
            'percent' => (int) round(abs($change)),
        ];
    }

    public function render()
    {
        // Credits can sit in a user's personal balance or in a team's shared pool
        // (see items 7 — Team accounts), so "held" must total both to stay accurate.
        $stats = [
            'total_users' => User::count(),
            'total_generations' => Generation::count(),
            'total_saved_posts' => SavedPost::count(),
            'total_credits' => User::sum('credits') + Team::sum('credits'),
        ];

        $trends = [
            'total_users' => $this->weeklyTrend(User::class),
            'total_generations' => $this->weeklyTrend(Generation::class),
            'total_saved_posts' => $this->weeklyTrend(SavedPost::class),
        ];

        $since = Carbon::now()->subDays(6)->startOfDay();

        $counts = Generation::selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->where('created_at', '>=', $since)
            ->groupBy('day')
            ->pluck('total', 'day');

        $dailyGenerations = collect(range(6, 0))->map(function ($daysAgo) use ($counts) {
            $date = Carbon::now()->subDays($daysAgo)->format('Y-m-d');

            return [
                'label' => Carbon::parse($date)->format('D'),
                'count' => (int) ($counts[$date] ?? 0),
            ];
        })->values();

        // Each successful generation deducts exactly one credit (see Generator::generate()),
        // so total generations ever made = total credits ever spent.
        $creditsUsed = $stats['total_generations'];
        $creditsRemaining = $stats['total_credits'];
        $creditsPool = $creditsUsed + $creditsRemaining;
        $creditsUsedPercent = $creditsPool > 0 ? (int) round(($creditsUsed / $creditsPool) * 100) : 0;

        $recentUsers = User::latest()->take(8)->get()->map(fn ($u) => [
            'type' => 'user',
            'text' => "{$u->name} joined PostSpark",
            'time' => $u->created_at,
        ]);

        $recentGenerations = Generation::with('user')->latest()->take(8)->get()->map(fn ($g) => [
            'type' => 'generation',
            'text' => ($g->user->name ?? 'A user')." generated a {$g->platform} post",
            'time' => $g->created_at,
        ]);

        $recentSaved = SavedPost::with('user')->latest()->take(8)->get()->map(fn ($s) => [
            'type' => 'saved',
            'text' => ($s->user->name ?? 'A user').' saved a post',
            'time' => $s->created_at,
        ]);

        $activity = $recentUsers->concat($recentGenerations)->concat($recentSaved)
            ->sortByDesc('time')
            ->take(8)
            ->values();

        $recentUsersTable = User::latest()->take(5)->get();

        $hour = Carbon::now()->hour;
        $greeting = match (true) {
            $hour < 12 => 'Morning',
            $hour < 17 => 'Afternoon',
            default => 'Evening',
        };

        return view('livewire.admin.dashboard', [
            'stats' => $stats,
            'trends' => $trends,
            'dailyGenerations' => $dailyGenerations,
            'creditsUsed' => $creditsUsed,
            'creditsRemaining' => $creditsRemaining,
            'creditsUsedPercent' => $creditsUsedPercent,
            'activity' => $activity,
            'recentUsersTable' => $recentUsersTable,
            'greeting' => $greeting,
            'adminFirstName' => explode(' ', auth()->user()->name)[0],
            'today' => Carbon::now()->format('l, j F Y'),
        ]);
    }
}
