# Requirement Traceability Matrix (RTM) — Mini Internet Banking

## Daftar Modul & Business Rules
* **REQ-01 (Autentikasi & PIN):** Registrasi otomatis membuat rekening 10 digit (`8801...`) saldo Rp 0; PIN 6 digit terpisah; salah PIN 3x otomatis blokir (`FROZEN`); *session timeout* 5 menit.
* **REQ-02 (Manajemen Rekening & Inquiry):** Status `ACTIVE` (bebas transaksi), `DORMANT` (hanya terima dana), `FROZEN` (blokir total); wajib cek nama rekening tujuan sebelum kirim.
* **REQ-03 (Transfer Sesama Bank):** Gratis biaya admin; minimal Rp 10.000; limit harian Rp 10.000.000; tolak transfer ke rekening sendiri; proteksi *idempotency key* & `lockForUpdate`.
* **REQ-04 (Transfer Antarbank):** Biaya admin Rp 2.500 (`FEE`); validasi 8-16 digit (`9999999999` simulasi tidak ditemukan); simulator respons `SUCCESS`, `PENDING`, dan `FAILED` (*auto-reversal*).
* **REQ-05 (Mutasi Rekening / Ledger):** Buku besar *immutable* mencatat `balance_before` dan `balance_after` presisi `DECIMAL(15,2)`.
* **REQ-06 (Panel Backoffice QA):** *Top-up* saldo dummy, ubah status rekening, reset salah PIN, dan *settlement* transaksi `PENDING`.

## Matriks Pemetaan (RTM)
| Modul | Business Rule | ID Test Case |
| :--- | :--- | :--- |
| REQ-01 | Registrasi otomatis & validasi PIN 6 digit | TC-001, TC-002 |
| REQ-01 | Salah PIN 1x-2x peringatan & 3x blokir (`FROZEN`) | TC-003, TC-004, TC-032 |
| REQ-01 | Session timeout 5 menit & proteksi akses | TC-005, TC-021, TC-022 |
| REQ-02 | Account inquiry internal/eksternal & sinkronisasi bank | TC-006, TC-007, TC-033, TC-036, TC-039 |
| REQ-02 | State transition status rekening (`DORMANT` & `FROZEN`) | TC-008, TC-009, TC-034 |
| REQ-03 | BVA minimal Rp 10.000 & limit harian Rp 10.000.000 | TC-010, TC-011, TC-026, TC-029, TC-031 |
| REQ-03 | Rekening sendiri, saldo kurang, & race condition API | TC-012, TC-013, TC-014, TC-027 |
| REQ-04 | Biaya admin antarbank, auto-reversal, & pending settlement | TC-015, TC-016, TC-017, TC-018, TC-028, TC-030, TC-035 |
| REQ-05 | Filter mutasi, paginasi, & integritas ledger | TC-019, TC-041, TC-042 |
| REQ-06 | Backoffice top-up, reset PIN, & validasi UI inline | TC-020, TC-023, TC-024, TC-025, TC-037, TC-038, TC-040 |
