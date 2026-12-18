@extends('layouts.app')

@section('title', __('ui.marketing.unsubscribe_title'))

@section('content')
    <section class="shell grid min-h-[60vh] place-items-center py-20">
        <div class="panel-card w-full max-w-xl p-8 text-center sm:p-10">
            <p class="kicker">{{ __('ui.marketing.unsubscribe_kicker') }}</p>

            @if ($unsubscribed)
                <h1 class="mt-4 font-display text-3xl text-white">{{ __('ui.marketing.unsubscribed_heading') }}</h1>
                <p class="mt-4 text-silver">{{ __('ui.marketing.unsubscribed_text', ['email' => $email]) }}</p>
                <a href="{{ route('home') }}" class="button button-ghost mt-8">{{ __('ui.marketing.back_home') }}</a>
            @else
                <h1 class="mt-4 font-display text-3xl text-white">{{ __('ui.marketing.unsubscribe_heading') }}</h1>
                <p class="mt-4 text-silver">{{ __('ui.marketing.unsubscribe_text', ['email' => $email]) }}</p>
                <form method="POST" action="{{ $confirmUrl }}" class="mt-8">
                    <button type="submit" class="button button-primary">{{ __('ui.marketing.unsubscribe_button') }}</button>
                </form>
            @endif
        </div>
    </section>
@endsection
