<nav class="-mx-3 flex flex-1 justify-end gap-1">
    @auth
        <a
            href="{{ url('/dashboard') }}"
            class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
        >
            {{ __('Dashboard') }}
        </a>
    @else
        <a
            href="{{ route('login') }}"
            class="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
        >
            {{ __('Log in') }}
        </a>

        @if (Route::has('register'))
            <a
                href="{{ route('register') }}"
                class="rounded-lg px-3 py-2 text-sm font-medium text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2"
            >
                {{ __('Register') }}
            </a>
        @endif
    @endauth
</nav>
