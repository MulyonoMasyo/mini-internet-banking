<x-app-layout>
    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 p-4 rounded text-sm">
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="bg-red-50 border-l-4 border-red-600 text-red-900 p-4 rounded text-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white rounded-lg shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 bg-slate-900 text-white">
                    <h2 class="font-bold text-lg">Backoffice Simulator — Manajemen Rekening Nasabah</h2>
                    <p class="text-xs text-slate-300">Suntik saldo dummy, ubah status rekening, dan reset blokir salah
                        PIN untuk pengujian QA</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Nasabah & Rekening</th>
                                <th class="px-4 py-3 text-right">Saldo</th>
                                <th class="px-4 py-3 text-center">Status & PIN</th>
                                <th class="px-4 py-3 text-left">Top-Up Saldo Dummy</th>
                                <th class="px-4 py-3 text-left">Ubah Status / Reset PIN</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($accounts as $acc)
                                <tr>
                                    <td class="px-4 py-4">
                                        <div class="font-bold text-slate-900">{{ $acc->user->name }}</div>
                                        <div class="text-xs text-slate-500">{{ $acc->user->email }}</div>
                                        <div class="font-mono text-xs text-blue-700 font-semibold mt-0.5">
                                            {{ $acc->account_number }}</div>
                                    </td>
                                    <td class="px-4 py-4 text-right font-mono tabular-nums font-bold">
                                        Rp {{ number_format((float) $acc->balance, 2, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-xs font-bold
                                            {{ $acc->status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : ($acc->status === 'DORMANT' ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800') }}">
                                            {{ $acc->status }}
                                        </span>
                                        <div class="text-xs text-slate-500 mt-1">Salah PIN: {{ $acc->pin_attempts }}/3
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <form method="POST" action="{{ route('admin.accounts.topup', $acc) }}"
                                            class="flex gap-1.5">
                                            @csrf
                                            <input type="number" name="amount" placeholder="500000" min="1000"
                                                required class="w-28 rounded border-slate-300 text-xs font-mono">
                                            <button type="submit"
                                                class="bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 rounded text-xs font-semibold">
                                                Top-Up
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-4">
                                        <form method="POST" action="{{ route('admin.accounts.status', $acc) }}"
                                            class="flex items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="rounded border-slate-300 text-xs">
                                                @foreach (['ACTIVE', 'DORMANT', 'FROZEN'] as $st)
                                                    <option value="{{ $st }}"
                                                        {{ $acc->status === $st ? 'selected' : '' }}>
                                                        {{ $st }}</option>
                                                @endforeach
                                            </select>
                                            <label class="inline-flex items-center text-xs text-slate-600">
                                                <input type="checkbox" name="reset_pin" value="1"
                                                    class="rounded border-slate-300 mr-1">
                                                Reset PIN
                                            </label>
                                            <button type="submit"
                                                class="bg-slate-800 hover:bg-slate-700 text-white px-2.5 py-1.5 rounded text-xs font-semibold">
                                                Simpan
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
