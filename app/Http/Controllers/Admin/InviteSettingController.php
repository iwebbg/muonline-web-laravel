<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateInviteSettingRequest;
use App\Models\Administrator;
use App\Referrals\Actions\UpdateReferralSettings;
use App\Referrals\AddressFingerprint;
use App\Referrals\ReferralSettingReader;
use App\Referrals\ReferralSettingRevisionPresenter;
use App\Website\WebsiteSettingsManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Displays and updates the welcome bonus, friend invite and contest policy.
 */
final class InviteSettingController extends Controller
{
    /**
     * Shows the policy with warnings for site settings that would stop every payout.
     */
    public function edit(
        Request $request,
        ReferralSettingReader $settingReader,
        ReferralSettingRevisionPresenter $revisionPresenter,
        WebsiteSettingsManager $websiteSettingsManager,
    ): View {
        return view('admin.invite-settings', [
            'settings' => $settingReader->current(),
            'revision' => $settingReader->revision(),
            'recentRevisions' => $revisionPresenter->present($settingReader->recentRevisions()),
            'emailVerificationRequired' => $websiteSettingsManager->current()->requireEmailVerification,
            'visitorAddress' => $request->ip(),
            'visitorAddressIsPublic' => AddressFingerprint::isPublic($request->ip()),
        ]);
    }

    /**
     * Saves one audited revision of the policy.
     */
    public function update(
        UpdateInviteSettingRequest $request,
        UpdateReferralSettings $updateReferralSettings,
    ): RedirectResponse {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        $updateReferralSettings->handle(
            settings: $request->settings(),
            administrator: $administrator,
        );

        return redirect()
            ->route('admin.invite-settings.edit')
            ->with('status', __('ui.invites.admin.saved'));
    }
}
