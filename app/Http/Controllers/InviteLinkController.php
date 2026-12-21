<?php

namespace App\Http\Controllers;

use App\Referrals\InviteCodes;
use App\Referrals\ReferralSettingReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Opens a shared invite link and remembers who sent the visitor.
 */
final class InviteLinkController extends Controller
{
    private const MINUTES_PER_DAY = 1440;

    /**
     * Stores a valid code in an encrypted cookie; unknown codes still lead to normal registration.
     */
    public function __invoke(
        Request $request,
        string $code,
        InviteCodes $inviteCodes,
        ReferralSettingReader $settingReader,
    ): RedirectResponse {
        if ($request->user() !== null) {
            return redirect()->route('account.invites.index');
        }

        $settings = $settingReader->current();
        $redirect = redirect()->route('register');

        if (! $settings->referralEnabled || $inviteCodes->accountFor($code) === null) {
            return $redirect;
        }

        return $redirect->withCookie(cookie(
            name: InviteCodes::COOKIE_NAME,
            value: strtolower($code),
            minutes: $settings->cookieDays * self::MINUTES_PER_DAY,
        ));
    }
}
