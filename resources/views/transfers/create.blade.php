<x-app-layout>
    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">

            @if (session('error'))
                <div data-testid="transfer-error-alert"
                    class="mb-4 bg-red-50 border-l-4 border-red-600 text-red-800 p-4 rounded text-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="bg-slate-900 text-white px-6 py-4 flex justify-between items-center">
                    <div>
                        <h2 class="font-bold text-lg">Transfer Dana</h2>
                        <p class="text-xs text-slate-300">Saldo Tersedia: Rp
                            {{ number_format((float) $account->balance, 2, ',', '.') }}</p>
                    </div>
                    <span
                        class="text-xs bg-slate-800 px-2.5 py-1 rounded font-mono">{{ $account->account_number }}</span>
                </div>

                <form id="transfer-form" method="POST" action="{{ route('transfers.store') }}" novalidate
                    class="p-6 space-y-5">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                    <input type="hidden" id="channel-input" name="channel"
                        value="{{ old('channel', $defaultChannel) }}">

                    <!-- Tab Jenis Transfer -->
                    <div class="grid grid-cols-2 gap-2 bg-slate-100 p-1 rounded-lg">
                        <button type="button" id="tab-intrabank" data-testid="tab-intrabank"
                            onclick="switchChannel('INTRABANK')"
                            class="py-2 text-sm font-semibold rounded-md transition">
                            Sesama Bank (Gratis)
                        </button>
                        <button type="button" id="tab-interbank" data-testid="tab-interbank"
                            onclick="switchChannel('INTERBANK')"
                            class="py-2 text-sm font-semibold rounded-md transition">
                            Antarbank (Fee Rp 2.500)
                        </button>
                    </div>

                    <!-- Pilihan Bank Tujuan (Khusus Interbank) -->
                    <div id="interbank-fields" class="hidden space-y-4">
                        <div>
                            <label for="bank_code" class="block text-sm font-medium text-slate-700 mb-1">Bank
                                Tujuan</label>
                            <select id="bank_code" name="bank_code" data-testid="select-bank-code"
                                onchange="handleBankChange()"
                                class="w-full rounded-md border-slate-300 shadow-sm text-sm">
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank->bank_code }}"
                                        {{ old('bank_code') == $bank->bank_code ? 'selected' : '' }}>
                                        {{ $bank->bank_code }} - {{ $bank->bank_name }} (Biaya Admin Rp
                                        {{ number_format((float) $bank->admin_fee, 0, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Nomor Rekening Tujuan & Tombol Cek -->
                    <div>
                        <label for="target_account" class="block text-sm font-medium text-slate-700 mb-1">Nomor Rekening
                            Tujuan</label>
                        <div class="flex gap-2">
                            <input type="text" id="target_account" name="target_account"
                                data-testid="input-target-account" value="{{ old('target_account') }}"
                                oninput="handleTargetAccountInput()" placeholder="Contoh: 8801000002"
                                class="flex-1 rounded-md border-slate-300 shadow-sm text-sm font-mono {{ $errors->has('target_account') ? 'border-red-500' : '' }}">
                            <button type="button" id="btn-inquiry" data-testid="btn-inquiry" onclick="checkAccount()"
                                class="bg-slate-800 hover:bg-slate-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                                Cek Rekening
                            </button>
                        </div>

                        <p id="error-target_account" data-testid="error-target-account"
                            class="{{ $errors->has('target_account') ? '' : 'hidden' }} mt-1.5 text-xs text-red-600 font-medium">
                            {{ $errors->first('target_account') }}
                        </p>

                        <div id="inquiry-box" class="hidden mt-2 p-3 rounded-md text-xs font-medium">
                            <span id="inquiry-text" data-testid="inquiry-result-name"></span>
                        </div>
                    </div>

                    <!-- Nominal Transfer -->
                    <div>
                        <label for="amount" class="block text-sm font-medium text-slate-700 mb-1">Nominal Transfer
                            (Rp)</label>
                        <input type="number" id="amount" name="amount" data-testid="input-amount"
                            value="{{ old('amount') }}" oninput="handleAmountInput()" placeholder="Minimal 10000"
                            class="w-full rounded-md border-slate-300 shadow-sm text-sm font-mono {{ $errors->has('amount') ? 'border-red-500' : '' }}">

                        <p id="error-amount" data-testid="error-amount"
                            class="{{ $errors->has('amount') ? '' : 'hidden' }} mt-1.5 text-xs text-red-600 font-medium">
                            {{ $errors->first('amount') }}
                        </p>
                    </div>

                    <!-- Simulator Respons Switching (Khusus Interbank) -->
                    <div id="simulation-panel" class="hidden bg-amber-50 border border-amber-200 rounded-lg p-4">
                        <label for="simulation_status"
                            class="block text-xs font-bold uppercase tracking-wider text-amber-900 mb-1">
                            QA Simulator: Respons Jaringan Bank Tujuan
                        </label>
                        <select id="simulation_status" name="simulation_status" data-testid="select-simulation-status"
                            class="w-full rounded-md border-amber-300 text-sm bg-white">
                            <option value="SUCCESS">SUCCESS — Transaksi Berhasil & Settlement Langsung</option>
                            <option value="PENDING">PENDING — Dana Ditahan (Menunggu Approval Backoffice)</option>
                            <option value="FAILED">FAILED — Gagal di Bank Tujuan (Memicu Auto-Reversal)</option>
                        </select>
                    </div>

                    <!-- Ringkasan Biaya -->
                    <div class="bg-slate-50 rounded-lg p-4 border border-slate-200 text-sm space-y-1.5">
                        <div class="flex justify-between text-slate-600">
                            <span>Nominal Transfer</span>
                            <span id="summary-amount" class="font-mono tabular-nums">Rp 0</span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Biaya Admin</span>
                            <span id="summary-fee" class="font-mono tabular-nums">Rp 0</span>
                        </div>
                        <div class="flex justify-between font-bold text-slate-900 pt-2 border-t border-slate-200">
                            <span>Total Potongan Saldo</span>
                            <span id="summary-total" class="font-mono tabular-nums">Rp 0</span>
                        </div>
                    </div>

                    <!-- PIN Transaksi -->
                    <div>
                        <label for="pin" class="block text-sm font-medium text-slate-700 mb-1">PIN Transaksi (6
                            Digit)</label>
                        <input type="password" id="pin" name="pin" data-testid="input-pin" maxlength="6"
                            inputmode="numeric" oninput="handlePinInput()" placeholder="••••••"
                            class="w-full rounded-md border-slate-300 shadow-sm text-sm font-mono tracking-widest {{ $errors->has('pin') ? 'border-red-500' : '' }}">

                        <p id="error-pin" data-testid="error-pin"
                            class="{{ $errors->has('pin') ? '' : 'hidden' }} mt-1.5 text-xs text-red-600 font-medium">
                            {{ $errors->first('pin') }}
                        </p>
                    </div>

                    <button type="submit" id="btn-submit" data-testid="btn-submit-transfer"
                        class="w-full bg-blue-700 hover:bg-blue-800 text-white font-bold py-3 rounded-lg shadow transition">
                        Kirim Dana Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        let isAccountVerified = false;

        function showFieldError(fieldId, message) {
            const input = document.getElementById(fieldId);
            const errorEl = document.getElementById(`error-${fieldId}`);

            input.classList.remove('border-slate-300');
            input.classList.add('border-red-500', 'focus:border-red-500', 'focus:ring-red-500');

            errorEl.textContent = message;
            errorEl.classList.remove('hidden');
        }

        function clearFieldError(fieldId) {
            const input = document.getElementById(fieldId);
            const errorEl = document.getElementById(`error-${fieldId}`);

            input.classList.remove('border-red-500', 'focus:border-red-500', 'focus:ring-red-500');
            input.classList.add('border-slate-300');

            errorEl.textContent = '';
            errorEl.classList.add('hidden');
        }

        function isFieldErrorVisible(fieldId) {
            return !document.getElementById(`error-${fieldId}`).classList.contains('hidden');
        }

        function validateTargetAccount() {
            const val = document.getElementById('target_account').value.trim();
            if (val === '') {
                showFieldError('target_account', 'Nomor rekening tujuan wajib diisi.');
                return false;
            }
            clearFieldError('target_account');
            return true;
        }

        function validateAmount() {
            const raw = document.getElementById('amount').value.trim();
            if (raw === '') {
                showFieldError('amount', 'Nominal transfer wajib diisi.');
                return false;
            }
            const num = parseFloat(raw);
            if (isNaN(num) || num < 10000) {
                showFieldError('amount', 'Minimal nominal transfer adalah Rp 10.000.');
                return false;
            }
            clearFieldError('amount');
            return true;
        }

        function validatePin() {
            const val = document.getElementById('pin').value.trim();
            if (val === '') {
                showFieldError('pin', 'PIN transaksi wajib diisi.');
                return false;
            }
            if (!/^[0-9]{6}$/.test(val)) {
                showFieldError('pin', 'PIN transaksi wajib terdiri dari 6 digit angka.');
                return false;
            }
            clearFieldError('pin');
            return true;
        }

        function handleTargetAccountInput() {
            isAccountVerified = false;
            document.getElementById('inquiry-box').classList.add('hidden');

            if (isFieldErrorVisible('target_account')) {
                validateTargetAccount();
            }
        }

        function handleAmountInput() {
            updateSummary();

            if (isFieldErrorVisible('amount')) {
                validateAmount();
            }
        }

        function handlePinInput() {
            if (isFieldErrorVisible('pin')) {
                validatePin();
            }
        }

        function handleBankChange() {
            const box = document.getElementById('inquiry-box');
            const accountNumber = document.getElementById('target_account').value.trim();

            if (!box.classList.contains('hidden') && accountNumber !== '') {
                checkAccount();
            } else {
                isAccountVerified = false;
                box.classList.add('hidden');
            }
        }

        function switchChannel(channel) {
            document.getElementById('channel-input').value = channel;
            const isInter = channel === 'INTERBANK';

            document.getElementById('interbank-fields').classList.toggle('hidden', !isInter);
            document.getElementById('simulation-panel').classList.toggle('hidden', !isInter);

            const tabIntra = document.getElementById('tab-intrabank');
            const tabInter = document.getElementById('tab-interbank');

            if (isInter) {
                tabInter.className = 'py-2 text-sm font-semibold rounded-md bg-white text-blue-700 shadow-sm';
                tabIntra.className = 'py-2 text-sm font-semibold rounded-md text-slate-600';
            } else {
                tabIntra.className = 'py-2 text-sm font-semibold rounded-md bg-white text-blue-700 shadow-sm';
                tabInter.className = 'py-2 text-sm font-semibold rounded-md text-slate-600';
            }

            isAccountVerified = false;
            document.getElementById('inquiry-box').classList.add('hidden');
            clearFieldError('target_account');
            clearFieldError('amount');
            clearFieldError('pin');
            updateSummary();
        }

        function updateSummary() {
            const channel = document.getElementById('channel-input').value;
            const amount = parseFloat(document.getElementById('amount').value) || 0;
            const fee = channel === 'INTERBANK' ? 2500 : 0;
            const total = amount + fee;

            const fmt = (n) => 'Rp ' + n.toLocaleString('id-ID');
            document.getElementById('summary-amount').textContent = fmt(amount);
            document.getElementById('summary-fee').textContent = fmt(fee);
            document.getElementById('summary-total').textContent = fmt(total);
        }

        async function checkAccount() {
            if (!validateTargetAccount()) {
                return false;
            }

            const channel = document.getElementById('channel-input').value;
            const accountNumber = document.getElementById('target_account').value.trim();
            const bankCode = document.getElementById('bank_code').value;
            const box = document.getElementById('inquiry-box');
            const text = document.getElementById('inquiry-text');

            const params = new URLSearchParams({
                channel: channel,
                account_number: accountNumber,
                bank_code: bankCode
            });

            const res = await fetch(`{{ route('accounts.inquiry') }}?${params.toString()}`);
            const json = await res.json();

            box.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'border-emerald-300', 'bg-red-50',
                'text-red-800', 'border-red-300', 'border');

            if (json.success) {
                isAccountVerified = true;
                box.classList.add('bg-emerald-50', 'text-emerald-800', 'border', 'border-emerald-300');
                const statusInfo = json.data.status ? ` (${json.data.status})` : '';
                text.textContent = `Penerima Ditemukan: ${json.data.account_name}${statusInfo}`;
                return true;
            } else {
                isAccountVerified = false;
                box.classList.add('bg-red-50', 'text-red-800', 'border', 'border-red-300');
                text.textContent = json.message;
                return false;
            }
        }

        document.getElementById('transfer-form').addEventListener('submit', async function(e) {
            e.preventDefault();

            const validAccount = validateTargetAccount();
            const validAmount = validateAmount();
            const validPin = validatePin();

            if (!validAccount || !validAmount || !validPin) {
                const firstInvalid = !validAccount ? 'target_account' : (!validAmount ? 'amount' : 'pin');
                document.getElementById(firstInvalid).focus();
                return;
            }

            // Pastikan rekening tujuan lolos inquiry sebelum form dikirim
            if (!isAccountVerified) {
                const verified = await checkAccount();
                if (!verified) {
                    return;
                }
            }

            const btn = document.getElementById('btn-submit');
            btn.disabled = true;
            btn.textContent = 'Memproses Transaksi...';
            this.submit();
        });

        switchChannel(document.getElementById('channel-input').value);
        updateSummary();
        if (document.getElementById('target_account').value.trim() !== '') {
            checkAccount();
        }
    </script>
</x-app-layout>
