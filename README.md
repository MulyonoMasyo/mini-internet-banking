# Mini Internet Banking — End-to-End QA & Banking Domain Portfolio

Aplikasi simulasi **Mini Internet Banking** berbasis **Laravel + SQLite** yang dibangun dengan pendekatan **Shift-Left Testing** untuk menguji aturan bisnis krusial pada sistem perbankan: integritas buku besar (_immutable ledger_), otorisasi PIN transaksi, batas limit harian, _idempotency_ anti _double-submit_, serta mekanisme _auto-reversal_ antarbank.

## Hasil Eksekusi E2E Automation (Playwright + Allure Report)

![Allure Report Overview](docs/screenshots/01-allure-overview.png)

![Detail Langkah Pengujian Blokir PIN](docs/screenshots/02-allure-steps.png)

![Mutasi Rekening dan Auto-Reversal](docs/screenshots/03-ui-ledger.png)

---

## Fitur & Aturan Bisnis Perbankan

1. **Autentikasi & Keamanan PIN (`REQ-01`):**
    - Registrasi nasabah otomatis menghasilkan nomor rekening 10 digit (`8801...`) dengan saldo awal `Rp 0,00`.
    - Validasi PIN 6 digit terpisah dari password login; salah PIN 3x berturut-turut otomatis membekukan rekening (`FROZEN`).
    - _Session timeout_ otomatis setelah _idle_ selama 5 menit.
2. **Manajemen Rekening & Account Inquiry (`REQ-02`):**
    - Kontrol hak transaksi berdasarkan status rekening (`ACTIVE`, `DORMANT`, `FROZEN`).
    - Verifikasi nama penerima (_Account Inquiry_) sebelum eksekusi transfer.
3. **Transfer Sesama Bank / Intrabank (`REQ-03`):**
    - Real-time tanpa biaya admin, minimal transfer `Rp 10.000`, akumulasi limit harian `Rp 10.000.000`, serta proteksi _idempotency key_ & `lockForUpdate` untuk mencegah _race condition_.
4. **Transfer Antarbank & Switching Simulator (`REQ-04`):**
    - Pencatatan biaya admin terpisah (`FEE` Rp 2.500) serta simulator respons jaringan (`SUCCESS`, `PENDING`, dan `FAILED` yang otomatis memicu mutasi `REVERSAL`).
5. **Mutasi Rekening / Immutable Ledger (`REQ-05`):**
    - Pencatatan riwayat transaksi permanen dengan snapshot `balance_before` dan `balance_after` menggunakan presisi `DECIMAL(15, 2)`.
6. **Panel Backoffice & QA Simulator (`REQ-06`):**
    - Alat bantu operasional untuk _top-up_ saldo dummy, perubahan status rekening, reset blokir PIN, dan penyelesaian _settlement_ transaksi `PENDING`.

---

## Dokumentasi QA (`docs/`)

- [Requirement Traceability Matrix (RTM)](docs/01-requirement-rtm.md)
- [Daftar 42 Test Cases](docs/02-test-cases.md)

---

## Cara Menjalankan Aplikasi & Automation Test

### 1. Menjalankan Aplikasi Web

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
npm install && npm run build
php artisan serve
```

# Mini Internet Banking — End-to-End QA & Banking Domain Portfolio

![Playwright E2E Tests](https://github.com/MulyonoMasyo/mini-internet-banking/actions/workflows/playwright.yml/badge.svg)
