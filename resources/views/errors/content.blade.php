{{-- The message of every error page; each theme's errors/layout.blade.php puts its own frame around it. --}}
<section class="panel-card relative w-full max-w-3xl overflow-hidden p-7 sm:p-10 lg:p-12" aria-labelledby="error-title">
    <div class="pointer-events-none absolute -right-20 -top-24 size-64 rounded-full bg-crimson/10 blur-3xl" aria-hidden="true"></div>
    <div class="relative grid gap-8 md:grid-cols-[10rem_minmax(0,1fr)] md:items-center md:gap-10">
        <div class="flex items-center gap-4 md:block">
            <p class="font-display text-6xl leading-none text-gold sm:text-7xl md:text-8xl" aria-hidden="true">
                @yield('code')
            </p>
            <div class="h-px flex-1 bg-gradient-to-r from-gold/50 to-transparent md:mt-5 md:w-full"></div>
        </div>

        <div>
            <p class="kicker">{{ __('ui.errors.eyebrow') }}</p>
            <h1 id="error-title" class="mt-3 font-display text-3xl text-white sm:text-4xl">
                @yield('message')
            </h1>
            <p class="mt-4 max-w-xl text-base leading-7 text-silver sm:text-lg">
                @yield('description')
            </p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="{{ url('/') }}" class="button button-primary">{{ __('ui.errors.home_action') }}</a>
                @hasSection('secondary_action_url')
                    <a href="@yield('secondary_action_url')" class="button button-ghost">@yield('secondary_action_label')</a>
                @endif
            </div>
        </div>
    </div>
</section>
