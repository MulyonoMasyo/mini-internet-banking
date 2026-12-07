<x-app-layout>
    <div class="py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('error'))
                <div class="bg-red-50 border-l-4 border-red-600 text-red-800 p-4 rounded text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if ($account->status === 'FROZEN')
                <div class="bg-red-600 text-white p-4 rounded-lg shadow text-sm font-medium">
                    Rekening Anda berstatus FROZEN (Terblokir). Seluruh transaksi keluar dan masuk ditolak. Hubungi
                    Admin Backoffice untuk aktivasi ulang.
                </div>
            @elseif($account->status === 'DORMANT')
                <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-4 rounded text-sm font-medium">
                    Rekening Anda berstatus DORMANT (Pasif). Anda tetap dapat menerima dana masuk, namun transaksi
                    keluar ditolak.
                </div>
            @endif

            <!-- Kartu Rekening Utama -->
            <div class="bg-gradient-to-r from-slate-900 to-blue-950 text-white rounded-xl p-6 shadow-lg">
                <div class="flex justify-between items-start">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-blue-200">Nomor Rekening Tabungan</p>
                        <p data-testid="account-number" class="text-2xl font-mono font-bold tracking-wider mt-1">
                            {{ $account->account_number }}
                        </p>
                    </div>

                    @php
                        $badgeColor = match ($account->status) {
                            'ACTIVE' => 'bg-emerald-500/20 text-emerald-300 border-emerald-400',
                            'DORMANT' => 'bg-amber-500/20 text-amber-300 border-amber-400',
                            default => 'bg-red-500/20 text-red-300 border-red-400',
                        };
                    @endphp
                    <span data-testid="account-status"
                        class="px-3 py-1 rounded-full text-xs font-bold border {{ $badgeColor }}">
                        {{ $account->status }}
                    </span>
                </div>

                <div class="mt-6">
                    <p class="text-xs uppercase tracking-wider text-blue-200">Saldo Aktif</p>
                    <p data-testid="account-balance" class="text-4xl font-bold tabular-nums mt-1">
                        Rp {{ number_format((float) $account->balance, 2, ',', '.') }}
                    </p>
                </div>

                <div
                    class="mt-6 pt-4 border-t border-white/15 flex flex-col sm:flex-row sm:justify-between text-xs text-blue-100 gap-2">
                    <div>
                        Terpakai Hari Ini: <span class="font-semibold tabular-nums">Rp
                            {{ number_format($todaySpent, 2, ',', '.') }}</span>
                    </div>
                    <div>
                        Sisa Limit Harian: <span data-testid="remaining-daily-limit"
                            class="font-semibold text-white tabular-nums">Rp
                            {{ number_format($remainingLimit, 2, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <!-- Aksi Cepat -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <a href="{{ route('transfers.create', ['channel' => 'INTRABANK']) }}"
                    class="bg-white hover:bg-blue-50 border border-slate-200 rounded-lg p-5 shadow-sm flex items-center justify-between transition">
                    <div>
                        <h3 class="font-bold text-slate-900">Transfer Sesama Bank</h3>
                        <p class="text-xs text-slate-500 mt-1">Real-time ke sesama rekening 8801 • Gratis biaya admin
                        </p>
                    </div>
                    <span class="text-blue-700 font-bold text-lg">&rarr;</span>
                </a>

                <a href="{{ route('transfers.create', ['channel' => 'INTERBANK']) }}"
                    class="bg-white hover:bg-blue-50 border border-slate-200 rounded-lg p-5 shadow-sm flex items-center justify-between transition">
                    <div>
                        <h3 class="font-bold text-slate-900">Transfer Antarbank</h3>
                        <p class="text-xs text-slate-500 mt-1">Ke BCA, Mandiri, BNI, BRI • Biaya admin Rp 2.500</p>
                    </div>
                    <span class="text-blue-700 font-bold text-lg">&rarr;</span>
                </a>
            </div>

            <!-- 5 Mutasi Terakhir -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
                    <h3 class="font-bold text-slate-800">5 Mutasi Terakhir</h3>
                    <a href="{{ route('statements.index') }}"
                        class="text-xs font-semibold text-blue-600 hover:underline">
                        Lihat Semua Mutasi &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                            <tr>
                                <th class="px-6 py-3 text-left">Waktu</th>
                                <th class="px-6 py-3 text-left">Keterangan</th>
                                <th class="px-6 py-3 text-left">Tipe</th>
                                <th class="px-6 py-3 text-right">Nominal</th>
                                <th class="px-6 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($recentTransactions as $trx)
                                <tr>
                                    <td class="px-6 py-3 text-xs text-slate-500 whitespace-nowrap">
                                        {{ $trx->created_at->format('d M Y H:i') }}</td>
                                    <td class="px-6 py-3 text-slate-800">{{ $trx->description }}</td>
                                    <td class="px-6 py-3">
                                        <span
                                            class="px-2 py-0.5 rounded text-xs font-semibold
                                            {{ in_array($trx->type, ['CREDIT', 'REVERSAL']) ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                            {{ $trx->type }}
                                        </span>
                                    </td>
                                    <td
                                        class="px-6 py-3 text-right font-mono tabular-nums font-semibold
                                        {{ in_array($trx->type, ['CREDIT', 'REVERSAL']) ? 'text-emerald-600' : 'text-red-600' }}">
                                        {{ in_array($trx->type, ['CREDIT', 'REVERSAL']) ? '+' : '-' }}Rp
                                        {{ number_format((float) $trx->amount, 2, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-3 text-center text-xs font-semibold">{{ $trx->status }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-6 text-center text-slate-400">Belum ada transaksi.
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
