<?php

namespace Src\IntegrationLog\Infrastructure\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Src\IntegrationLog\Domain\Enums\LogStatus;
use Src\IntegrationLog\Domain\Enums\LogSystem;
use Src\IntegrationLog\Infrastructure\Http\Requests\LogSummaryRequest;
use Src\IntegrationLog\Infrastructure\Http\Resources\IntegrationLogResource;
use Src\IntegrationLog\Infrastructure\Persistence\Models\IntegrationLog;
use Src\Shared\Infrastructure\Http\Controllers\Controller;

/**
 * Observability dashboard data (#63): volume, failures and latency per system.
 * It only reads the indexed columns of the integration log; nothing new is recorded.
 */
class LogSummaryController extends Controller
{
    private const RECENT_ERRORS = 10;

    public function __invoke(LogSummaryRequest $request): JsonResponse
    {
        $from = $request->from();
        $to = $request->to();

        $inRange = fn () => IntegrationLog::query()->whereBetween('logged_at', [$from, $to]);

        // One grouped query instead of one query per system and status.
        $rows = $inRange()
            ->selectRaw('system, status, count(*) as total, avg(duration_ms) as avg_ms')
            ->groupBy('system', 'status')
            ->get();

        $systems = array_map(function (LogSystem $system) use ($rows) {
            $mine = $rows->where('system', $system);
            $total = (int) $mine->sum('total');
            $failures = (int) $mine->where('status', LogStatus::Failure)->sum('total');
            $byStatus = [];
            foreach (LogStatus::cases() as $status) {
                $byStatus[$status->contract()] = (int) $mine->where('status', $status)->sum('total');
            }

            return [
                'sistema' => $system->contract(),
                'total' => $total,
                'por_estado' => $byStatus,
                'tasa_fallo' => $total > 0 ? round($failures / $total, 4) : 0,
                // Weighted average: each group's average counts as many times as it has rows.
                'duracion_promedio_ms' => $total > 0
                    ? (int) round($mine->sum(fn ($r) => $r->avg_ms * $r->total) / $total)
                    : 0,
            ];
        }, LogSystem::cases());

        $total = array_sum(array_column($systems, 'total'));
        $failures = array_sum(array_map(fn ($s) => $s['por_estado'][LogStatus::Failure->contract()], $systems));

        $recentErrors = $inRange()
            ->where('status', '!=', LogStatus::Success)
            ->where('status', '!=', LogStatus::Duplicate)
            ->orderByDesc('logged_at')
            ->orderByDesc('id')
            ->limit(self::RECENT_ERRORS)
            ->get()
            ->map(fn (IntegrationLog $log) => IntegrationLogResource::make($log)->resolve());

        return response()->json([
            'periodo' => ['desde' => $from->toIso8601String(), 'hasta' => $to->toIso8601String()],
            'total' => $total,
            'fallos' => $failures,
            'tasa_fallo' => $total > 0 ? round($failures / $total, 4) : 0,
            'sistemas' => $systems,
            'errores_recientes' => $recentErrors,
        ]);
    }
}
