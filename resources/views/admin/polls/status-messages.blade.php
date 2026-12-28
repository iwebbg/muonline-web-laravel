@if (session('status'))
    <div class="rounded-2xl border border-emerald-300/25 bg-emerald-300/8 p-4 text-sm text-emerald-100" role="status">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="rounded-2xl border border-red-300/25 bg-red-300/8 p-4 text-sm text-red-100" role="alert">
        {{ $errors->first() }}
    </div>
@endif
