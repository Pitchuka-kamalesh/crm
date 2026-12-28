<?php

namespace Modules\Crm\Services;

use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Collection;
use Modules\Auth\Models\RoleAssigned;
use Modules\Auth\Models\User;
use Modules\Crm\Models\CallLog;

/** Call counts and talk time from crm.call_logs. Talk time runs from the student's answer to the end of the call. */
class CallStatsService
{
    private const TOTALS = "
        count(*) AS calls,
        count(answered_at) AS answered,
        count(*) FILTER (WHERE answered_at IS NULL AND status IN ('no_answer', 'busy', 'failed')) AS not_answered,
        COALESCE(sum(duration) FILTER (WHERE answered_at IS NOT NULL), 0) AS talk_seconds,
        COALESCE(max(duration) FILTER (WHERE answered_at IS NOT NULL), 0) AS longest_seconds,
        COALESCE(round(avg(duration) FILTER (WHERE answered_at IS NOT NULL AND duration > 0)), 0) AS average_seconds,
        max(created_at) AS last_call_at";

    /**
     * @param array<int, int>|null $userIds null = every user
     */
    public function __construct(
        private readonly Carbon $from,
        private readonly Carbon $to,
        private readonly ?array $userIds = null,
    ) {
    }

    /**
     * Everyone who is a telecaller or has made a call, keyed by the user id used in crm.call_logs.
     *
     * @return Collection<int, object{user_id: int, emp_code: string, name: string}>
     */
    public static function callers(): Collection
    {
        $digits = new Expression("regexp_replace(phnno, '\\D', '', 'g')");

        return User::with('employee')
            ->where(fn (Builder $q) => $q->where('role_id', 4)->where('is_active', true))
            ->orWhereIn('usercode', RoleAssigned::select('emp_id')
                ->where('roles_role_id', 4)
                ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhere('end_date', '>=', now()->toDateString())))
            ->orWhereIn($digits, CallLog::selectRaw('user_id::text'))
            ->get()
            ->map(fn (User $user) => (object) [
                'user_id'  => TelephonyQueue::userIdOf($user),
                'emp_code' => (string) $user->usercode,
                'name'     => trim((string) $user->employee?->full_name) ?: (string) $user->usercode,
            ])
            ->sortBy('name')
            ->keyBy('user_id');
    }

    public function totals(): CallLog
    {
        return $this->calls()->selectRaw(self::TOTALS)->first();
    }

    /**
     * @return Collection<int, CallLog> totals keyed by user id
     */
    public function totalsByUser(): Collection
    {
        return $this->calls()->selectRaw('user_id,' . self::TOTALS)->groupBy('user_id')->get()->keyBy('user_id');
    }

    /**
     * Totals per hour for a single day, otherwise per day. Periods without calls are included as zero.
     *
     * @return array{unit: string, labels: array<int, string>, talk: array<int, int>, answered: array<int, int>, not_answered: array<int, int>}
     */
    public function timeline(): array
    {
        $hourly = $this->from->isSameDay($this->to);
        $format = $hourly ? 'YYYY-MM-DD HH24' : 'YYYY-MM-DD';
        $rows = $this->calls()
            ->selectRaw("to_char(created_at, '{$format}') AS period," . self::TOTALS)
            ->groupBy('period')
            ->get()
            ->keyBy('period');

        $timeline = ['unit' => $hourly ? 'hour' : 'day', 'labels' => [], 'talk' => [], 'answered' => [], 'not_answered' => []];
        $time = $this->from->copy();
        $end = $this->to;
        if ($hourly) {
            // office hours, widened when somebody called earlier or later
            $hours = $rows->keys()->map(fn (string $period) => (int) substr($period, -2));
            $time->setTime(min(9, $hours->min() ?? 9), 0);
            $end = $this->from->copy()->setTime(max(18, $hours->max() ?? 18), 0);
        }
        while ($time <= $end) {
            $row = $rows->get($time->format($hourly ? 'Y-m-d H' : 'Y-m-d'));
            $timeline['labels'][] = $time->format($hourly ? 'g A' : 'd M');
            $timeline['talk'][] = (int) ($row->talk_seconds ?? 0);
            $timeline['answered'][] = (int) ($row->answered ?? 0);
            $timeline['not_answered'][] = (int) ($row->not_answered ?? 0);
            $hourly ? $time->addHour() : $time->addDay();
        }

        return $timeline;
    }

    public function recentCalls(int $perPage = 25): LengthAwarePaginator
    {
        return $this->calls()
            ->select('id', 'user_id', 'destination', 'status', 'answered_at', 'duration', 'created_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** 3725 => "1h 02m 05s" */
    public static function formatSeconds(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . 's';
        }
        if ($seconds < 3600) {
            return sprintf('%dm %02ds', intdiv($seconds, 60), $seconds % 60);
        }

        return sprintf('%dh %02dm %02ds', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    private function calls(): Builder
    {
        return CallLog::whereBetween('created_at', [$this->from, $this->to])
            ->when($this->userIds !== null, fn (Builder $q) => $q->whereIn('user_id', $this->userIds));
    }
}
