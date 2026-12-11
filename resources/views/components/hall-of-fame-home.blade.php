@props(['hallOfFame'])

<section id="hall-of-fame" class="shell scroll-mt-28 py-14" aria-labelledby="hall-of-fame-heading">
    <div class="section-heading">
        <div>
            <p class="kicker">{{ __('ui.hall_of_fame.eyebrow') }}</p>
            <h2 id="hall-of-fame-heading">{{ __('ui.hall_of_fame.name') }} ({{ $hallOfFame['label'] }})</h2>
        </div>
        <a href="{{ $hallOfFame['url'] }}" class="button button-ghost">{{ __('ui.hall_of_fame.view_all') }}</a>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($hallOfFame['heroes'] as $hero)
            <article class="panel-card overflow-hidden p-0 {{ $hero['rank'] === 1 ? 'border-gold/40' : '' }}">
                <div class="relative h-48 bg-black/30">
                    @if ($hero['image'] !== '')
                        <img src="{{ $hero['image'] }}" alt="" class="size-full object-cover" style="object-position: {{ $hero['imagePosition'] }}" loading="lazy">
                    @endif
                    <span class="absolute left-3 top-3 grid size-10 place-items-center rounded-xl border border-gold/40 bg-black/70 font-display text-lg text-gold">{{ str_pad((string) $hero['rank'], 2, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div class="p-4">
                    <h3 class="truncate font-display text-xl text-white">
                        @if ($hero['profile_url'] !== null)
                            <a href="{{ $hero['profile_url'] }}" class="transition hover:text-gold">{{ $hero['name'] }}</a>
                        @else
                            {{ $hero['name'] }}
                        @endif
                    </h3>
                    <p class="mt-1 truncate text-sm text-steel">{{ $hero['class'] !== '' ? $hero['class'] : __('ui.hall_of_fame.character_missing') }}</p>
                </div>
            </article>
        @endforeach
    </div>
</section>
