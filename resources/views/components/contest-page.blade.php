@props(['heading', 'intro'])
@inject('publicRankingBoards', 'App\Game\Rankings\PublicRankingBoards')

<section class="relative overflow-hidden border-b border-white/8">
    <div class="absolute inset-0 bg-[url('/images/backgrounds/default.jpg')] bg-cover bg-center opacity-25"></div>
    <div class="absolute inset-0 bg-gradient-to-b from-ink/35 via-ink/80 to-ink"></div>
    <div class="shell relative py-14 sm:py-20">
        <p class="eyebrow">{{ __('ui.rankings.eyebrow') }}</p>
        <h1 class="mt-4 max-w-4xl font-display text-5xl text-white sm:text-6xl">{{ $heading }}</h1>
        <p class="mt-4 max-w-2xl text-lg text-silver">{{ $intro }}</p>
    </div>
</section>

<div class="shell relative py-10 lg:py-14">
    <nav class="panel-card p-4 sm:p-5" aria-label="{{ __('ui.rankings.categories') }}">
        <div class="flex w-full flex-wrap rounded-2xl border border-white/8 bg-black/20 p-1">
            @foreach ($publicRankingBoards->labels() as $board => $boardLabel)
                <a href="{{ route('rankings', ['board' => $board]) }}" class="flex-1 whitespace-nowrap rounded-xl px-5 py-3 text-center text-sm font-semibold text-steel transition hover:text-white sm:flex-none">{{ $boardLabel }}</a>
            @endforeach
            <x-contest-tabs />
        </div>
    </nav>

    {{ $slot }}
</div>
