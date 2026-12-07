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
                    <h2 class="font-bold text-lg">Backoffice — Pending Interbank Settlements</h2>
                    <p class="text-xs text-slate-300">Selesaikan transaksi antarbank tertunda (Approve menjadi SUCCESS
                        atau Reject untuk memicu Reversal)</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-left">Referensi & Waktu</th>
                                <th class="px-4 py-3 text-left">Pengirim</th>
                                <th class="px-4 py-3 text-left">Tujuan Antarbank</th>
                                <th class="px-4 py-3 text-right">Nominal Pokok</th>
                                <th class="px-4 py-3 text-center">Keputusan Settlement</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($pendingTransactions as $trx)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-mono font-bold text-xs text-slate-800">
                                            {{ $trx->reference_number }}</div>
                                        <div class="text-xs text-slate-400">
                                            {{ $trx->created_at->format('d/m/Y H:i:s') }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold">{{ $trx->account->user->name }}</div>
                                        <div class="font-mono text-xs text-slate-500">
                                            {{ $trx->account->account_number }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-xs font-semibold">{{ $trx->counterparty_name }}</div>
                                        <div class="font-mono text-xs text-slate-500">Bank {{ $trx->target_bank_code }}
                                            • {{ $trx->counterparty_account }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono tabular-nums font-bold">
                                        Rp {{ number_format((float) $trx->amount, 2, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <div class="inline-flex gap-2">
                                            <form method="POST"
                                                action="{{ route('admin.settlements.resolve', $trx->reference_number) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="APPROVE">
                                                <button type="submit"
                                                    class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded text-xs font-semibold">
                                                    Approve (Success)
                                                </button>
                                            </form>

                                            <form method="POST"
                                                action="{{ route('admin.settlements.resolve', $trx->reference_number) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="REJECT">
                                                <button type="submit"
                                                    class="bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded text-xs font-semibold">
                                                    Reject (Reversal)
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                                        Tidak ada transaksi antarbank berstatus PENDING saat ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
