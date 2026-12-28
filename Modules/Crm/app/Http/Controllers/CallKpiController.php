<?php

namespace Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Modules\Auth\Services\RoleService;
use Modules\Crm\Services\CallStatsService;
use Modules\Crm\Services\TelephonyQueue;

/** Call dashboard: a telecaller sees only their own calls, the CRM incharge sees every telecaller. */
class CallKpiController extends Controller
{
    private const MAX_DAYS = 366;

    public function index(Request $request): View
    {
        $user = $request->user();
        $roleId = (int) $user->getActiveRoleId();
        $showAll = RoleService::isIncharge($roleId);
        [$from, $to] = $this->period($request);

        $callers = $showAll ? CallStatsService::callers() : collect();
        $selected = $showAll ? $callers->firstWhere('emp_code', (string) $request->query('telecaller')) : null;

        $userIds = match (true) {
            !$showAll           => [TelephonyQueue::userIdOf($user)],
            $selected !== null  => [(int) $selected->user_id],
            default             => null,
        };
        $stats = new CallStatsService($from, $to, $userIds);

        return view('crm::kpi.callkpi', [
            'user'       => $user,
            'roleId'     => $roleId,
            'activeTab'  => 'callkpi',
            'showAll'    => $showAll,
            'from'       => $from,
            'to'         => $to,
            'presets'    => $this->presets(),
            'callers'    => $callers,
            'selected'   => $selected,
            'totals'     => $stats->totals(),
            'timeline'   => $stats->timeline(),
            'rows'       => $showAll ? $this->telecallerRows($selected ? collect([$selected]) : $callers, $stats->totalsByUser()) : collect(),
            'recent'     => $stats->recentCalls(),
        ]);
    }

    /**
     * One row per telecaller, most talk time first. Telecallers without calls stay in the list with zeros.
     *
     * @return Collection<int, object>
     */
    private function telecallerRows(Collection $callers, Collection $totals): Collection
    {
        $names = $callers->keyBy('user_id');

        return $names->keys()->merge($totals->keys())->unique()
            ->map(fn (int|string $userId) => (object) [
                'emp_code'        => $names->get($userId)?->emp_code,
                'name'            => $names->get($userId)?->name ?? 'Unknown user',
                'calls'           => (int) ($totals->get($userId)?->calls ?? 0),
                'answered'        => (int) ($totals->get($userId)?->answered ?? 0),
                'not_answered'    => (int) ($totals->get($userId)?->not_answered ?? 0),
                'talk_seconds'    => (int) ($totals->get($userId)?->talk_seconds ?? 0),
                'average_seconds' => (int) ($totals->get($userId)?->average_seconds ?? 0),
                'longest_seconds' => (int) ($totals->get($userId)?->longest_seconds ?? 0),
                'last_call_at'    => $totals->get($userId)?->last_call_at,
            ])
            ->sortBy([['talk_seconds', 'desc'], ['calls', 'desc'], ['name', 'asc']])
            ->values();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(Request $request): array
    {
        $from = $this->date($request->query('from')) ?? today();
        $to = $this->date($request->query('to')) ?? today();
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > self::MAX_DAYS) {
            $from = $to->copy()->subDays(self::MAX_DAYS);
        }

        return [$from->startOfDay(), $to->endOfDay()];
    }

    private function date(mixed $value): ?Carbon
    {
        if (!is_string($value) || !Carbon::hasFormat($value, 'Y-m-d')) {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $value);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    private function presets(): array
    {
        $today = today()->toDateString();

        return [
            'Today'       => [$today, $today],
            'Yesterday'   => [today()->subDay()->toDateString(), today()->subDay()->toDateString()],
            'Last 7 days' => [today()->subDays(6)->toDateString(), $today],
            'This month'  => [today()->startOfMonth()->toDateString(), $today],
        ];
    }
}
