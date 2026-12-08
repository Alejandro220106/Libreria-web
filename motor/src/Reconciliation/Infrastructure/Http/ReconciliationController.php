<?php

namespace Src\Reconciliation\Infrastructure\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Src\Reconciliation\Application\UseCases\DecideProposal;
use Src\Reconciliation\Application\UseCases\RunReconciliation;
use Src\Reconciliation\Domain\Exceptions\InvalidProposalAction;
use Src\Reconciliation\Infrastructure\Persistence\ReconciliationProposal;
use Src\Shared\Infrastructure\Http\Controllers\Controller;
use Src\Shared\Infrastructure\Http\Requests\ListRequest;
use Src\Shared\Infrastructure\Http\Responses\ApiError;
use Src\Shared\Infrastructure\Http\Responses\PaginatedResponse;
use Throwable;

class ReconciliationController extends Controller
{
    public function index(ListRequest $request): JsonResponse
    {
        $request->validate(['estado' => ['sometimes', 'in:pendiente,aplicada,rechazada']]);

        $page = ReconciliationProposal::query()
            ->when($request->query('estado'), fn ($query, $status) => $query->where('status', $status))
            ->orderBy('id')
            ->paginate($request->perPage(), ['*'], 'pagina', $request->page())
            ->withQueryString();

        return PaginatedResponse::make($page, fn (ReconciliationProposal $p) => $p->toContract());
    }

    public function run(Request $request, RunReconciliation $reconciliation): JsonResponse
    {
        return response()->json($reconciliation->handle($request->user()->id));
    }

    public function approve(Request $request, int $id, DecideProposal $decide): JsonResponse
    {
        Gate::authorize('decide-proposal');
        ReconciliationProposal::findOrFail($id);

        return $this->attempt($id, fn () => $decide->approve($id, $request->user()->id));
    }

    public function reject(Request $request, int $id, DecideProposal $decide): JsonResponse
    {
        Gate::authorize('decide-proposal');
        ReconciliationProposal::findOrFail($id);

        return $this->attempt($id, fn () => $decide->reject($id, $request->user()->id));
    }

    public function revert(Request $request, int $id, DecideProposal $decide): JsonResponse
    {
        $proposal = ReconciliationProposal::findOrFail($id);
        // A decision taken by the engine (no user) can only be reverted by an administrator.
        Gate::authorize('revert-decision', (int) $proposal->decided_by);

        return $this->attempt($id, fn () => $decide->revert($id, $request->user()->id));
    }

    private function attempt(int $id, callable $action): JsonResponse
    {
        try {
            $action();
        } catch (InvalidProposalAction) {
            return ApiError::response(409, 'conflicto', 'La propuesta no permite esta acción en su estado actual.');
        } catch (Throwable $e) {
            report($e);

            return ApiError::response(502, 'tienda_no_disponible', 'No se pudo actualizar la tienda. La propuesta no cambió.');
        }

        return response()->json(ReconciliationProposal::findOrFail($id)->toContract());
    }
}
