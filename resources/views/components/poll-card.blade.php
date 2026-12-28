@props(['poll'])

<section id="poll" {{ $attributes->class('scroll-mt-28') }} aria-labelledby="poll-heading">
    <div class="panel-card p-6 sm:p-8">
        <p class="kicker">{{ __('ui.polls.kicker') }}</p>
        <h2 id="poll-heading" class="mt-3 font-display text-2xl leading-tight text-white sm:text-3xl">{{ $poll['question'] }}</h2>
        <p class="mt-2 text-xs uppercase tracking-[0.14em] text-steel">
            {{ $poll['state'] === 'closed' ? __('ui.polls.closed') : __('ui.polls.ends_at', ['time' => $poll['endsAt']]) }}
        </p>

        @if (session('pollStatus'))
            <p class="mt-5 rounded-xl border border-emerald-300/25 bg-emerald-300/8 p-4 text-sm text-emerald-100" role="status">{{ session('pollStatus') }}</p>
        @endif
        @if ($errors->has('poll'))
            <p class="mt-5 rounded-xl border border-red-300/25 bg-red-300/8 p-4 text-sm text-red-100" role="alert">{{ $errors->first('poll') }}</p>
        @endif

        @if ($poll['results'] !== null)
            <ul class="mt-6 grid gap-3" aria-label="{{ __('ui.polls.results') }}">
                @foreach ($poll['results']['options'] as $optionResult)
                    <li>
                        <div class="flex items-baseline justify-between gap-4 text-sm">
                            <span @class(['text-white', 'font-semibold' => $optionResult['id'] === $poll['votedOptionId']])>{{ $optionResult['label'] }}</span>
                            <span class="tabular-nums text-silver">{{ $optionResult['percent'] }}% · {{ number_format($optionResult['votes']) }}</span>
                        </div>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-white/8">
                            <div class="h-full rounded-full bg-gold" style="width: {{ $optionResult['percent'] }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 text-sm text-steel">{{ __('ui.polls.total_votes', ['count' => number_format($poll['results']['total'])]) }}</p>
        @elseif ($poll['votedOptionId'] !== null)
            @php($votedOption = collect($poll['options'])->firstWhere('id', $poll['votedOptionId']))
            <p class="mt-6 text-sm text-silver">{{ __('ui.polls.you_voted', ['option' => $votedOption['label'] ?? '']) }}</p>
            <p class="mt-2 text-sm text-steel">{{ __('ui.polls.results_after_close') }}</p>
        @elseif (! $poll['signedIn'])
            <ul class="mt-6 grid gap-2 text-sm text-silver">
                @foreach ($poll['options'] as $option)
                    <li class="rounded-xl border border-white/8 bg-black/20 px-4 py-3">{{ $option['label'] }}</li>
                @endforeach
            </ul>
            <a href="{{ route('login') }}" class="button button-primary mt-6">{{ __('ui.polls.sign_in_to_vote') }}</a>
            <p class="mt-3 text-xs text-steel">{{ $poll['requirement'] }}</p>
        @elseif ($poll['eligible'] === false)
            <p class="mt-6 rounded-xl border border-amber-300/20 bg-amber-300/8 p-4 text-sm text-amber-100" role="status">{{ __('ui.polls.requirement_not_met', ['requirement' => $poll['requirement']]) }}</p>
        @else
            <form method="POST" action="{{ $poll['voteUrl'] }}" class="mt-6 grid gap-3">
                @csrf
                @foreach ($poll['options'] as $option)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-white/8 bg-black/20 px-4 py-3 text-sm text-white hover:border-gold/40">
                        <input type="radio" name="poll_option_id" value="{{ $option['id'] }}" required>
                        <span>{{ $option['label'] }}</span>
                    </label>
                @endforeach
                <div class="mt-2 flex flex-wrap items-center gap-4">
                    <button type="submit" class="button button-primary">{{ __('ui.polls.vote') }}</button>
                    <p class="text-xs text-steel">{{ __('ui.polls.vote_is_final') }} {{ $poll['requirement'] }}</p>
                </div>
            </form>
        @endif
    </div>
</section>
