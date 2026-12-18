<?php

namespace App\Http\Controllers;

use App\Models\MarketingCampaignRecipient;
use App\Models\MarketingEmailSuppression;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Lets a player stop marketing email through the signed link in a campaign.
 */
final class MarketingUnsubscribeController extends Controller
{
    /**
     * Asks for confirmation, so link scanners in mailboxes cannot unsubscribe anyone.
     */
    public function show(Request $request, MarketingCampaignRecipient $marketingCampaignRecipient): View
    {
        return view('marketing.unsubscribe', [
            'email' => $marketingCampaignRecipient->email,
            'confirmUrl' => $request->fullUrl(),
            'unsubscribed' => $this->isSuppressed($marketingCampaignRecipient->email),
        ]);
    }

    /**
     * Adds the address to the unsubscribe list; also serves one-click requests from mail programs.
     */
    public function store(Request $request, MarketingCampaignRecipient $marketingCampaignRecipient): View
    {
        $email = Str::lower($marketingCampaignRecipient->email);

        MarketingEmailSuppression::query()->firstOrCreate(
            ['email' => $email],
            ['unsubscribed_at' => now()],
        );

        return view('marketing.unsubscribe', [
            'email' => $email,
            'confirmUrl' => $request->fullUrl(),
            'unsubscribed' => true,
        ]);
    }

    /**
     * Reports whether the address is already on the unsubscribe list.
     */
    private function isSuppressed(string $email): bool
    {
        return MarketingEmailSuppression::query()
            ->where('email', Str::lower($email))
            ->exists();
    }
}
