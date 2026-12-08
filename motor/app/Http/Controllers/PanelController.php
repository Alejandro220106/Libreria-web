<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Src\IntegrationLog\Domain\Enums\LogStatus;
use Src\IntegrationLog\Domain\Enums\LogSystem;
use Src\IntegrationLog\Infrastructure\Persistence\Models\IntegrationLog;
use Src\Reconciliation\Infrastructure\Persistence\ReconciliationProposal;

/** Observability panel (brief 4.4): session login and three tables read from the database. */
class PanelController
{
    private const RECENT_FAILURES = 50;

    public function loginForm(): View
    {
        return view('panel.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        if (! Auth::guard('web')->attempt($credentials)) {
            return back()->withErrors(['email' => 'Correo o contraseña incorrectos.'])->onlyInput('email');
        }

        // New session id after logging in (prevents session fixation).
        $request->session()->regenerate();

        return redirect()->route('panel');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function show(): View
    {
        // One grouped query for the whole summary of the last 24 hours.
        $rows = IntegrationLog::query()
            ->where('logged_at', '>=', now()->subDay())
            ->selectRaw('system, status, count(*) as total, avg(duration_ms) as avg_ms')
            ->groupBy('system', 'status')
            ->get();

        $summary = array_map(function (LogSystem $system) use ($rows) {
            $mine = $rows->where('system', $system);
            $total = (int) $mine->sum('total');
            $count = fn (LogStatus $status) => (int) $mine->where('status', $status)->sum('total');

            return [
                'sistema' => $system === LogSystem::Ai ? 'inteligencia artificial' : $system->contract(),
                'total' => $total,
                'exitos' => $count(LogStatus::Success),
                'fallos' => $count(LogStatus::Failure),
                'duplicados' => $count(LogStatus::Duplicate),
                'promedio' => $total > 0 ? (int) round($mine->sum(fn ($r) => $r->avg_ms * $r->total) / $total) : 0,
            ];
        }, LogSystem::cases());

        return view('panel.index', [
            'summary' => $summary,
            'failures' => IntegrationLog::query()->where('status', LogStatus::Failure)
                ->orderByDesc('logged_at')->orderByDesc('id')->limit(self::RECENT_FAILURES)->get(),
            'proposals' => ReconciliationProposal::query()->where('status', 'pendiente')->orderBy('id')->get(),
        ]);
    }
}
