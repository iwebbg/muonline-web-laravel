<?php

namespace App\Http\Controllers\Admin;

use App\Game\Contracts\CharacterEditRepository;
use App\HallOfFame\Actions\ManageHallOfFamePeriod;
use App\HallOfFame\HallOfFameBoard;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveHallOfFamePeriodRequest;
use App\Models\Administrator;
use App\Models\HallOfFamePeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manages the dated Hall of Fame periods and their ordered heroes.
 */
final class HallOfFameController extends Controller
{
    /**
     * Lists every period with its editable ordered hero names.
     */
    public function index(HallOfFameBoard $hallOfFameBoard): View
    {
        return view('admin.hall-of-fame', [
            'periods' => $hallOfFameBoard->periods()->load('entries'),
            'hallOfFameBoard' => $hallOfFameBoard,
        ]);
    }

    /**
     * Suggests real character names starting with the typed prefix for the hero picker.
     */
    public function characters(Request $request, CharacterEditRepository $characterEditRepository): JsonResponse
    {
        $prefix = trim($request->string('q')->toString());

        if (preg_match('/\A[A-Za-z0-9_-]{2,10}\z/', $prefix) !== 1) {
            return response()->json(['names' => []]);
        }

        return response()->json([
            'names' => $characterEditRepository->searchNames($prefix, 10),
        ]);
    }

    /**
     * Creates one period with its heroes in submitted order.
     */
    public function store(
        SaveHallOfFamePeriodRequest $request,
        ManageHallOfFamePeriod $manageHallOfFamePeriod,
    ): RedirectResponse {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        $manageHallOfFamePeriod->save(
            dateFrom: $request->dateFrom(),
            dateTo: $request->dateTo(),
            characterNames: $request->heroNames(),
            administrator: $administrator,
        );

        return back()->with('status', __('ui.admin.hall_of_fame_created'));
    }

    /**
     * Replaces one period's dates and heroes.
     */
    public function update(
        SaveHallOfFamePeriodRequest $request,
        HallOfFamePeriod $hallOfFamePeriod,
        ManageHallOfFamePeriod $manageHallOfFamePeriod,
    ): RedirectResponse {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        $manageHallOfFamePeriod->save(
            dateFrom: $request->dateFrom(),
            dateTo: $request->dateTo(),
            characterNames: $request->heroNames(),
            administrator: $administrator,
            period: $hallOfFamePeriod,
        );

        return back()->with('status', __('ui.admin.hall_of_fame_updated'));
    }

    /**
     * Deletes one period while keeping its last state in the audit trail.
     */
    public function destroy(
        Request $request,
        HallOfFamePeriod $hallOfFamePeriod,
        ManageHallOfFamePeriod $manageHallOfFamePeriod,
    ): RedirectResponse {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        $manageHallOfFamePeriod->delete($hallOfFamePeriod, $administrator);

        return back()->with('status', __('ui.admin.hall_of_fame_deleted'));
    }
}
