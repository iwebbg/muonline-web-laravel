<?php

namespace App\Http\Controllers\Admin;

use App\CharacterEdit\Actions\EditGameCharacter;
use App\CharacterEdit\CharacterEditLimits;
use App\CharacterEdit\Exceptions\CharacterEditRejected;
use App\Game\Contracts\CharacterEditRepository;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EditCharacterRequest;
use App\Models\Administrator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Presents and executes the permission-scoped administrator character editor.
 */
final class CharacterEditController extends Controller
{
    /**
     * Shows the character lookup and, when a name is given, the editable form.
     */
    public function show(
        Request $request,
        CharacterEditRepository $characterEditRepository,
        GameVersionProfile $versionProfile,
    ): View {
        $searchedName = trim($request->string('name')->toString());
        $snapshot = null;
        $lookupFailed = false;

        if ($searchedName !== '' && preg_match('/\A[A-Za-z0-9_-]{3,10}\z/', $searchedName) === 1) {
            $snapshot = $characterEditRepository->find($searchedName);
        }

        if ($searchedName !== '' && $snapshot === null) {
            $lookupFailed = true;
        }

        return view('admin.character-edit', [
            'searchedName' => $searchedName,
            'snapshot' => $snapshot,
            'lookupFailed' => $lookupFailed,
            'statDefinitions' => $snapshot === null
                ? []
                : $versionProfile->statsForClass($snapshot->classCode),
            'classOptions' => $versionProfile->capabilities()->characterClassChange ? $versionProfile->classes() : [],
            'classLabel' => $snapshot === null
                ? null
                : $versionProfile->classForCode($snapshot->classCode)?->name,
            'limits' => [
                'minimumLevel' => CharacterEditLimits::MINIMUM_LEVEL,
                'maximumLevel' => CharacterEditLimits::MAXIMUM_LEVEL,
                'maximumLevelUpPoints' => $versionProfile->capabilities()->maximumLevelUpPoints
                    ?? CharacterEditLimits::MAXIMUM_LEVEL_UP_POINTS,
                'maximumPkLevel' => CharacterEditLimits::MAXIMUM_PK_LEVEL,
                'maximumPkCount' => CharacterEditLimits::MAXIMUM_PK_COUNT,
                'maximumPkTime' => CharacterEditLimits::MAXIMUM_PK_TIME,
                'maximumZen' => CharacterEditLimits::MAXIMUM_ZEN,
                'maximumResets' => CharacterEditLimits::MAXIMUM_RESETS,
            ],
            'writesEnabled' => (bool) config('game.writes_enabled', false)
                && ! (bool) config('database.connections.game.readonly', true),
        ]);
    }

    /**
     * Applies the changed fields to an offline character with an immutable audit row.
     */
    public function update(
        EditCharacterRequest $request,
        EditGameCharacter $editGameCharacter,
        CharacterEditRepository $characterEditRepository,
    ): RedirectResponse {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        $characterName = $request->characterName();
        $currentSnapshot = $characterEditRepository->find($characterName);

        if ($currentSnapshot === null) {
            return back()->withErrors([
                'character_edit' => __('ui.admin.character_edit_reasons.character_not_found'),
            ]);
        }

        try {
            $editGameCharacter->handle(
                administrator: $administrator,
                characterName: $characterName,
                changes: $request->changesAgainst($currentSnapshot),
                reason: $request->editReason(),
                idempotencyKey: $request->idempotencyKey(),
            );
        } catch (CharacterEditRejected $exception) {
            return back()
                ->withInput($request->safe()->except(['idempotencyKey']))
                ->withErrors([
                    'character_edit' => __('ui.admin.character_edit_reasons.'.$exception->reason->value),
                ]);
        }

        return redirect()
            ->route('admin.character-edit', ['name' => $characterName])
            ->with('status', __('ui.admin.character_edit_completed'));
    }
}
