<x-app-layout>
    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div data-testid="transfer-success-alert"
                    class="bg-emerald-50 border-l-4 border-emerald-600 text-emerald-900 p-4 rounded text-sm font-medium">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Filter Bar -->
            <div class="bg-white p-5 rounded-lg shadow-sm border border-slate-200">
                <form method="GET" action="{{ route('statements.index') }}"
                    class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="start_date" value="{{ request('start_date') }}"
                            class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="end_date" value="{{ request('end_date') }}"
                            class="w-full rounded-md border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Tipe Mutasi</label>
                        <select name="type" data-testid="filter-type"
                            class="w-full rounded-md border-slate-300 text-sm">
                            <option value="ALL">Semua Tipe</option>
                            @foreach (['DEBIT', 'CREDIT', 'FEE', 'REVERSAL'] as $t)
                                <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>
                                    {{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" data-testid="btn-filter-statements"
                            class="flex-1 bg-slate-900 text-white py-2 px-4 rounded-md text-sm font-semibold">
                            Filter
                        </button>
                        <a href="{{ route('statements.index') }}"
                            class="bg-slate-100 text-slate-700 py-2 px-3 rounded-md text-sm">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Tabel Buku Besar (Immutable Ledger) -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
                    <div>
                        <h2 class="font-bold text-slate-900">Mutasi Rekening (Immutable Ledger)</h2>
                        <p class="text-xs text-slate-500">Rekening: {{ $account->account_number }} • Saldo Akhir: Rp
                            {{ number_format((float) $account->balance, 2, ',', '.') }}</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table data-testid="ledger-table" class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Waktu & Ref</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                                <th class="px-4 py-3 text-center">Tipe</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                                <th class="px-4 py-3 text-right">Saldo Sebelum</th>
                                <th class="px-4 py-3 text-right">Saldo Sesudah</th>
                                <th class="px-4 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($transactions as $trx)
                                @php
                                    $isPlus = in_array($trx->type, ['CREDIT', 'REVERSAL']);
                                    $badge = match ($trx->type) {
                                        'CREDIT' => 'bg-emerald-100 text-emerald-800',
                                        'REVERSAL' => 'bg-sky-100 text-sky-800',
                                        'FEE' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-red-100 text-red-800',
                                    };
                                @endphp
                                <tr>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="text-slate-600">{{ $trx->created_at->format('d/m/Y H:i:s') }}</div>
                                        <div class="font-mono text-[11px] text-slate-400">{{ $trx->reference_number }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-800">{{ $trx->description }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span
                                            class="px-2 py-0.5 rounded font-bold {{ $badge }}">{{ $trx->type }}</span>
                                    </td>
                                    <td
                                        class="px-4 py-3 text-right font-mono tabular-nums font-semibold {{ $isPlus ? 'text-emerald-600' : 'text-red-600' }}">
                                        {{ $isPlus ? '+' : '-' }}{{ number_format((float) $trx->amount, 2, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums text-slate-500">
                                        {{ number_format((float) $trx->balance_before, 2, ',', '.') }}
                                    </td>
                                    <td
                                        class="px-4 py-3 text-right font-mono tabular-nums font-semibold text-slate-900">
                                        {{ number_format((float) $trx->balance_after, 2, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-center font-semibold">
                                        {{ $trx->status }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-slate-400">Tidak ada data
                                        mutasi.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-slate-200">
                    {{ $transactions->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
