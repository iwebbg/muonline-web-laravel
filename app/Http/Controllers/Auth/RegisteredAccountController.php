<?php

namespace App\Http\Controllers\Auth;

use App\AccountRegistration\AccountRegistrationBlockReason;
use App\AccountRegistration\Actions\RegisterGameAccount;
use App\AccountRegistration\Actions\SendAccountActivationLink;
use App\AccountRegistration\Exceptions\AccountRegistrationRejected;
use App\Game\Contracts\RealmReadRepository;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterAccountRequest;
use App\Referrals\Actions\RecordAccountSignup;
use App\Referrals\InviteCodes;
use App\Referrals\InviteTerms;
use App\Referrals\MaskedAccountName;
use App\Referrals\ReferralSettingReader;
use App\Security\RecaptchaV3Verifier;
use App\Website\WebsiteSettingsManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Displays and processes public legacy game-account registration.
 */
final class RegisteredAccountController extends Controller
{
    /**
     * Creates the controller with the public realm statistics reader.
     */
    public function __construct(
        private readonly RealmReadRepository $realmReadRepository,
    ) {}

    /**
     * Displays the bilingual registration screen for unauthenticated players.
     */
    public function create(
        Request $request,
        WebsiteSettingsManager $websiteSettingsManager,
        ReferralSettingReader $referralSettingReader,
        InviteCodes $inviteCodes,
        InviteTerms $inviteTerms,
        GameVersionProfile $versionProfile,
    ): View {
        $inviteSettings = $referralSettingReader->current();
        $referrerAccountId = $inviteSettings->referralEnabled
            ? $inviteCodes->accountFor($request->cookie(InviteCodes::COOKIE_NAME))
            : null;
        $overview = $this->realmReadRepository->overview();
        $realmStatistics = [
            'accounts' => $overview->accounts,
            'characters' => $overview->characters,
            'guilds' => $overview->guilds,
        ];

        return view('auth.register', [
            'realmStatistics' => $realmStatistics,
            'registrationEnabled' => $websiteSettingsManager->current()->registrationEnabled,
            'invitedBy' => $referrerAccountId === null
                ? null
                : MaskedAccountName::mask($referrerAccountId),
            'inviteSettings' => $inviteSettings,
            'inviteCondition' => $inviteTerms->inviteCondition($inviteSettings),
            'welcomeCondition' => $inviteTerms->welcomeCondition($inviteSettings),
            'personalCodeRequired' => $versionProfile->capabilities()->personalCode,
            'recaptchaEnabled' => (bool) config('services.recaptcha.enabled', false),
            'recaptchaSiteKey' => (string) config('services.recaptcha.site_key', ''),
        ]);
    }

    /**
     * Creates one complete game account and redirects the player to sign in.
     *
     * @throws ValidationException When the account identifier is already used.
     */
    public function store(
        RegisterAccountRequest $request,
        RegisterGameAccount $registerGameAccount,
        SendAccountActivationLink $sendAccountActivationLink,
        RecaptchaV3Verifier $recaptchaV3Verifier,
        RecordAccountSignup $recordAccountSignup,
    ): RedirectResponse {
        if (! $recaptchaV3Verifier->verify(
            token: $request->recaptchaToken(),
            expectedAction: 'register',
            ipAddress: $request->ip(),
        )) {
            throw ValidationException::withMessages([
                'recaptcha_token' => __('ui.registration.recaptcha_failed'),
            ]);
        }

        try {
            $registration = $registerGameAccount->handle(
                username: $request->username(),
                password: $request->password(),
                email: $request->email(),
                personalCode: $request->personalCode(),
            );
        } catch (AccountRegistrationRejected $exception) {
            if ($exception->reason === AccountRegistrationBlockReason::AccountAlreadyExists) {
                throw ValidationException::withMessages([
                    'username' => __('ui.registration.account_exists'),
                ]);
            }

            abort($exception->httpStatus, __('ui.registration.unavailable'));
        }

        // The game account already exists, so a failed bonus record must not turn registration into an error.
        rescue(fn () => $recordAccountSignup->handle(
            accountId: $registration->accountId,
            email: $request->email(),
            ipAddress: $request->ip(),
            inviteCode: $request->cookie(InviteCodes::COOKIE_NAME),
        ));

        if ($registration->requiresEmailVerification) {
            $sendAccountActivationLink->handle(
                accountId: $registration->accountId,
                email: $request->email(),
            );
        }

        return redirect()
            ->route('login')
            ->with('status', __($registration->requiresEmailVerification
                ? 'ui.registration.activation_sent'
                : 'ui.registration.completed'))
            ->withoutCookie(InviteCodes::COOKIE_NAME);
    }
}
