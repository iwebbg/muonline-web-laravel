<?php

namespace App\Http\Controllers;

use App\Content\NewsPostStatus;
use App\Content\NewsPostType;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Models\NewsPost;
use App\Reset\ResetProfileReader;
use Illuminate\Contracts\View\View;

/**
 * Displays published bilingual guides with English content fallback.
 */
final class GuideController extends Controller
{
    /**
     * Displays the published guide library ordered by publication time.
     *
     * The first page also lists the reset level of every reset tier while web resets are on.
     */
    public function index(ResetProfileReader $resetProfileReader, GameVersionProfile $versionProfile): View
    {
        $posts = NewsPost::query()
            ->where('type', NewsPostType::Guide)
            ->where('status', NewsPostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->latest('id')
            ->paginate(12);

        $resetSettings = $resetProfileReader->current();
        $showsResetLevelTiers = $resetSettings->enabled && $posts->onFirstPage();

        return view('guides.index', [
            'posts' => $posts,
            'resetLevelTiers' => $showsResetLevelTiers ? $resetSettings->levelTiers() : [],
            'resetMaximumResets' => $resetSettings->maximumResets,
            'resetVipLevelsShown' => $versionProfile->capabilities()->vipResetRules,
        ]);
    }

    /**
     * Displays one currently published guide resolved by its stable slug.
     */
    public function show(string $slug): View
    {
        $post = NewsPost::query()
            ->where('slug', $slug)
            ->where('type', NewsPostType::Guide)
            ->where('status', NewsPostStatus::Published)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->firstOrFail();

        return view('guides.show', [
            'post' => $post,
        ]);
    }
}
