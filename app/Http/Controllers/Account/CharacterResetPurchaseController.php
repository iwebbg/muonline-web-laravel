<?php

namespace App\Http\Controllers\Account;

use App\Auth\GameAccount;
use App\CharacterServices\Actions\ExecuteCharacterService;
use App\CharacterServices\Exceptions\CharacterServiceRejected;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\PurchaseCharacterResetsRequest;
use App\Reset\ResetProfileReader;
use Illuminate\Http\RedirectResponse;

/**
 * Purchases reset progression for one authenticated account character.
 */
final class CharacterResetPurchaseController extends Controller
{
    /**
     * Applies one validated and idempotent paid reset package.
     */
    public function __invoke(
        PurchaseCharacterResetsRequest $request,
        ExecuteCharacterService $executeCharacterService,
        ResetProfileReader $resetProfileReader,
    ): RedirectResponse {
        $account = $request->user();

        abort_unless($account instanceof GameAccount, 403);

        try {
            $executeCharacterService->purchaseResets(
                accountId: $account->username,
                characterName: $request->string('character_name')->toString(),
                resetCount: $request->integer('package_count'),
                idempotencyKey: $request->string('idempotency_key')->toString(),
            );
        } catch (CharacterServiceRejected $exception) {
            return back()->withInput()->withErrors([
                'character_service' => __('ui.account.character_service_errors.'.$exception->reason->value, [
                    'maximum' => $resetProfileReader->current()->maximumResets,
                ]),
            ]);
        }

        return redirect()->route('account.dashboard', [
            'tab' => 'services',
            'character' => $request->string('character_name')->toString(),
        ])->with('accountStatus', __('ui.account.character_reset_purchase_completed'));
    }
}
