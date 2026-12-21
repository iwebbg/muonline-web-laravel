@props(['program'])

<section id="invite-a-friend" class="shell scroll-mt-28 py-10" aria-labelledby="invite-a-friend-heading">
    <div class="panel-card grid gap-8 p-6 sm:p-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] lg:gap-12">
        <div class="flex flex-col items-start">
            <h2 id="invite-a-friend-heading" class="font-display text-3xl leading-tight text-white sm:text-4xl">
                {{ $program['referrerCredits'] > 0
                    ? __('ui.invites.home.heading', ['credits' => number_format($program['referrerCredits'])])
                    : __('ui.invites.navigation') }}
            </h2>
            <p class="mt-4 text-lg leading-8 text-silver">
                {{ __('ui.invites.home.condition', ['condition' => $program['condition']]) }}
                @if ($program['invitedCredits'] > 0)
                    {{ __('ui.invites.home.friend_reward', ['credits' => number_format($program['invitedCredits'])]) }}
                @endif
            </p>
            <a href="{{ route('account.invites.index') }}" class="button button-primary button-large mt-7">
                {{ __('ui.invites.home.get_link') }}
            </a>
            @guest('web')
                <p class="mt-3 text-sm text-steel">{{ __('ui.invites.home.sign_in_first') }}</p>
            @endguest
        </div>

        <x-invite-standings :standings="$program['standings']" :contest="$program['contest']" />
    </div>
</section>
