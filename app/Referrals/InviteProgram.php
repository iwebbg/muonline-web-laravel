<?php

namespace App\Referrals;

use Carbon\CarbonImmutable;

/**
 * Prepares the invite offer, prizes and ranking for the public home and account pages.
 */
final readonly class InviteProgram
{
    /**
     * Creates the program with its live settings, wording and ranking.
     */
    public function __construct(
        private ReferralSettingReader $settingReader,
        private InviteTerms $terms,
        private InviteStandings $standings,
    ) {}

    /**
     * Returns the home-page offer or null while friend invites are switched off.
     *
     * @return array{referrerCredits: int, invitedCredits: int, condition: string, contest: array<string, mixed>|null, standings: list<array{rank: int, name: string, friends: int}>}|null
     */
    public function homeSummary(): ?array
    {
        $settings = $this->settingReader->current();

        if (! $settings->referralEnabled) {
            return null;
        }

        return [
            'referrerCredits' => $settings->referrerCredits,
            'invitedCredits' => $settings->invitedCredits,
            'condition' => $this->terms->inviteCondition($settings),
            'contest' => $this->contest($settings),
            'standings' => $this->standings->publicTop($settings),
        ];
    }

    /**
     * Returns the announced contest with prizes in the active language, or null without a contest.
     *
     * @return array{startsOn: string|null, endsOn: string|null, finished: bool, prizes: list<array{place: int, reward: string}>}|null
     */
    public function contest(ReferralSettings $settings): ?array
    {
        if (! $settings->contestEnabled) {
            return null;
        }

        $timezone = (string) config('game.event_timezone');
        $endsOn = $settings->contestEndsOn;
        $finished = $endsOn !== null
            && CarbonImmutable::parse($endsOn, $timezone)->endOfDay()->isPast();
        $language = app()->getLocale() === 'bg' ? 'bg' : 'en';
        $prizes = [];

        foreach ($settings->contestPrizes as $index => $prize) {
            $prizes[] = [
                'place' => $index + 1,
                'reward' => $prize[$language],
            ];
        }

        return [
            'startsOn' => $this->displayDate($settings->contestStartsOn),
            'endsOn' => $this->displayDate($endsOn),
            'finished' => $finished,
            'prizes' => $prizes,
        ];
    }

    /**
     * Formats a stored contest day for the active language.
     */
    private function displayDate(?string $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return CarbonImmutable::parse($date)->translatedFormat('d M Y');
    }
}
