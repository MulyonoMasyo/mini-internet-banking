<nav x-data="{ open: false }" class="bg-slate-900 border-b border-slate-800 text-white">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center space-x-8">
                <a href="{{ route('dashboard') }}" class="flex items-center space-x-2 font-bold text-lg tracking-tight">
                    <span class="bg-blue-600 text-white px-2 py-0.5 rounded text-sm">MIB</span>
                    <span>Mini Internet Banking</span>
                </a>

                <div class="hidden sm:flex sm:space-x-6">
                    @if (Auth::user()->isAdmin())
                        <a href="{{ route('admin.accounts.index') }}"
                            class="text-sm font-medium {{ request()->routeIs('admin.accounts.*') ? 'text-white border-b-2 border-blue-400 py-5' : 'text-slate-300 hover:text-white py-5' }}">
                            Manajemen Rekening
                        </a>
                        <a href="{{ route('admin.settlements.index') }}"
                            class="text-sm font-medium {{ request()->routeIs('admin.settlements.*') ? 'text-white border-b-2 border-blue-400 py-5' : 'text-slate-300 hover:text-white py-5' }}">
                            Pending Settlements
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}"
                            class="text-sm font-medium {{ request()->routeIs('dashboard') ? 'text-white border-b-2 border-blue-400 py-5' : 'text-slate-300 hover:text-white py-5' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('transfers.create') }}"
                            class="text-sm font-medium {{ request()->routeIs('transfers.*') ? 'text-white border-b-2 border-blue-400 py-5' : 'text-slate-300 hover:text-white py-5' }}">
                            Transfer Dana
                        </a>
                        <a href="{{ route('statements.index') }}"
                            class="text-sm font-medium {{ request()->routeIs('statements.*') ? 'text-white border-b-2 border-blue-400 py-5' : 'text-slate-300 hover:text-white py-5' }}">
                            Mutasi Rekening
                        </a>
                    @endif
                </div>
            </div>

            <div class="flex items-center space-x-4 text-sm">
                <span id="session-countdown"
                    class="hidden md:inline-block bg-slate-800 text-amber-300 px-2.5 py-1 rounded text-xs font-mono">
                    Sesi: 05:00
                </span>
                <span class="text-slate-300">{{ Auth::user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="bg-slate-800 hover:bg-red-600 text-slate-200 hover:text-white px-3 py-1.5 rounded text-xs font-medium transition">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function() {
            let remaining = 300;
            const el = document.getElementById('session-countdown');
            if (!el) return;
            setInterval(() => {
                if (remaining <= 0) {
                    el.textContent = 'Sesi: Habis';
                    return;
                }
                remaining--;
                const m = String(Math.floor(remaining / 60)).padStart(2, '0');
                const s = String(remaining % 60).padStart(2, '0');
                el.textContent = `Sesi: ${m}:${s}`;
            }, 1000);
        })();
    </script>
</nav>
