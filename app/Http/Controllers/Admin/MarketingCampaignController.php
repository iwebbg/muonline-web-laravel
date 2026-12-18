<?php

namespace App\Http\Controllers\Admin;

use App\Game\Contracts\AccountEmailDirectory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QueueMarketingCampaignRequest;
use App\Http\Requests\Admin\SaveMarketingCampaignRequest;
use App\Http\Requests\Admin\SendMarketingTestEmailRequest;
use App\Marketing\Actions\CancelMarketingCampaign;
use App\Marketing\Actions\QueueMarketingCampaign;
use App\Marketing\Actions\RetryFailedMarketingRecipients;
use App\Marketing\Exceptions\MarketingCampaignRejected;
use App\Marketing\MarketingCampaignMessages;
use App\Marketing\MarketingCampaignStatus;
use App\Marketing\MarketingRecipientStatus;
use App\Models\Administrator;
use App\Models\MarketingCampaign;
use App\Models\MarketingEmailSuppression;
use App\Website\WebsiteSettingsManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Lets administrators write marketing emails and send them to every active player.
 */
final class MarketingCampaignController extends Controller
{
    /**
     * Lists campaigns with their progress and the size of the audience.
     */
    public function index(AccountEmailDirectory $accountEmailDirectory): View
    {
        $campaigns = MarketingCampaign::query()
            ->latest('id')
            ->paginate(20);

        return view('admin.marketing-campaigns.index', [
            'campaigns' => $campaigns,
            'audienceCount' => $this->audienceCount($accountEmailDirectory),
            'unsubscribedCount' => MarketingEmailSuppression::query()->count(),
        ]);
    }

    /**
     * Saves a new campaign as a draft and opens it.
     */
    public function store(SaveMarketingCampaignRequest $request): RedirectResponse
    {
        $administrator = $this->administrator($request);
        $campaign = MarketingCampaign::query()->create([
            ...$request->campaignAttributes(),
            'status' => MarketingCampaignStatus::Draft,
            'created_by_administrator_id' => $administrator->getKey(),
            'updated_by_administrator_id' => $administrator->getKey(),
        ]);

        return redirect()
            ->route('admin.marketing-campaigns.edit', $campaign)
            ->with('status', __('ui.admin.marketing_saved'));
    }

    /**
     * Shows one campaign with its text, delivery progress and recent problems.
     *
     * A future official opening time is offered as the default sending time.
     */
    public function edit(
        MarketingCampaign $marketingCampaign,
        AccountEmailDirectory $accountEmailDirectory,
        WebsiteSettingsManager $websiteSettingsManager,
    ): View {
        $launchAt = $websiteSettingsManager->current()->launchAt;

        if ($launchAt !== null && ! $launchAt->isFuture()) {
            $launchAt = null;
        }

        $failedRecipients = $marketingCampaign->recipients()
            ->where('status', MarketingRecipientStatus::Failed)
            ->latest('id')
            ->limit(50)
            ->get();

        return view('admin.marketing-campaigns.edit', [
            'campaign' => $marketingCampaign,
            'failedRecipients' => $failedRecipients,
            'audienceCount' => $this->audienceCount($accountEmailDirectory),
            'launchAt' => $launchAt,
        ]);
    }

    /**
     * Changes the text of a campaign that has not been sent.
     */
    public function update(
        SaveMarketingCampaignRequest $request,
        MarketingCampaign $marketingCampaign,
    ): RedirectResponse {
        if (! $marketingCampaign->status->isEditable()) {
            return back()->withErrors(['campaign' => __('ui.admin.marketing_errors.already_queued')]);
        }

        $marketingCampaign->update([
            ...$request->campaignAttributes(),
            'updated_by_administrator_id' => $this->administrator($request)->getKey(),
        ]);

        return back()->with('status', __('ui.admin.marketing_saved'));
    }

    /**
     * Deletes a draft that was never queued.
     */
    public function destroy(MarketingCampaign $marketingCampaign): RedirectResponse
    {
        if ($marketingCampaign->status !== MarketingCampaignStatus::Draft) {
            return back()->withErrors(['campaign' => __('ui.admin.marketing_errors.only_drafts_deleted')]);
        }

        $marketingCampaign->delete();

        return redirect()
            ->route('admin.marketing-campaigns.index')
            ->with('status', __('ui.admin.marketing_deleted'));
    }

    /**
     * Returns the email exactly as players receive it, for a browser preview.
     */
    public function preview(
        MarketingCampaign $marketingCampaign,
        MarketingCampaignMessages $messages,
    ): Response {
        $message = $messages->forTest($marketingCampaign)->locale($marketingCampaign->locale);

        return response($message->render())
            ->header('Content-Security-Policy', "default-src 'none'; img-src https: http: data:; style-src 'unsafe-inline'");
    }

    /**
     * Sends the campaign once to an administrator address and reports any mail error.
     */
    public function sendTest(
        SendMarketingTestEmailRequest $request,
        MarketingCampaign $marketingCampaign,
        MarketingCampaignMessages $messages,
    ): RedirectResponse {
        $testEmail = (string) $request->validated('test_email');

        try {
            Mail::to($testEmail)
                ->locale($marketingCampaign->locale)
                ->send($messages->forTest($marketingCampaign));
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'test_email' => __('ui.admin.marketing_errors.test_failed', ['error' => $exception->getMessage()]),
            ]);
        }

        return back()->with('status', __('ui.admin.marketing_test_sent', ['email' => $testEmail]));
    }

    /**
     * Freezes the recipients and starts background delivery now or later.
     */
    public function queue(
        QueueMarketingCampaignRequest $request,
        MarketingCampaign $marketingCampaign,
        QueueMarketingCampaign $queueMarketingCampaign,
    ): RedirectResponse {
        try {
            $recipientCount = $queueMarketingCampaign->execute(
                campaign: $marketingCampaign,
                scheduledAt: $request->scheduledAt(),
                administrator: $this->administrator($request),
            );
        } catch (MarketingCampaignRejected $exception) {
            return back()->withErrors(['campaign' => __($exception->translationKey)]);
        }

        return back()->with('status', __('ui.admin.marketing_queued', ['count' => $recipientCount]));
    }

    /**
     * Stops delivery of the remaining emails.
     */
    public function cancel(
        MarketingCampaign $marketingCampaign,
        CancelMarketingCampaign $cancelMarketingCampaign,
    ): RedirectResponse {
        try {
            $cancelMarketingCampaign->execute($marketingCampaign);
        } catch (MarketingCampaignRejected $exception) {
            return back()->withErrors(['campaign' => __($exception->translationKey)]);
        }

        return back()->with('status', __('ui.admin.marketing_cancelled'));
    }

    /**
     * Tries the failed addresses of a finished campaign again.
     */
    public function retry(
        MarketingCampaign $marketingCampaign,
        RetryFailedMarketingRecipients $retryFailedMarketingRecipients,
    ): RedirectResponse {
        try {
            $retryCount = $retryFailedMarketingRecipients->execute($marketingCampaign);
        } catch (MarketingCampaignRejected $exception) {
            return back()->withErrors(['campaign' => __($exception->translationKey)]);
        }

        return back()->with('status', __('ui.admin.marketing_retried', ['count' => $retryCount]));
    }

    /**
     * Counts active accounts with an address, or null when the game database is unreachable.
     */
    private function audienceCount(AccountEmailDirectory $accountEmailDirectory): ?int
    {
        try {
            return $accountEmailDirectory->countActiveAccounts();
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * Returns the signed-in administrator of an authorized request.
     */
    private function administrator(Request $request): Administrator
    {
        $administrator = $request->user('admin');

        abort_unless($administrator instanceof Administrator, 403);

        return $administrator;
    }
}
