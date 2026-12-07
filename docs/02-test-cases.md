# Test Cases Specification (42 Scenarios) — Mini Internet Banking

## Pre-Condition Data Uji (Seeder)

- **User A (`budi@bank.test`):** Rek `8801000001` | Saldo `Rp 15.000.000,00` | PIN `123456` | Status `ACTIVE`
- **User B (`siti@bank.test`):** Rek `8801000002` | Saldo `Rp 1.000.000,00` | PIN `654321` | Status `ACTIVE`
- **User C (`andi@bank.test`):** Rek `8801000003` | Saldo `Rp 2.000.000,00` | PIN `112233` | Status `DORMANT`
- **User D (`rina@bank.test`):** Rek `8801000004` | Saldo `Rp 500.000,00` | PIN `445566` | Status `FROZEN`
- **Admin (`admin@bank.test`):** Role `admin` | Password `password`

---

## Modul 1: Autentikasi, Registrasi, & Keamanan PIN (`REQ-01`)

| ID         | Skenario Pengujian                                | Langkah Singkat & Data Uji                                                                          | Hasil yang Diharapkan (Expected Result)                                                                             |
| :--------- | :------------------------------------------------ | :-------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------------ |
| **TC-001** | Registrasi nasabah baru dengan data valid         | Buka `/register`, isi nama, email baru, password, dan PIN `123456`, klik daftar.                    | Akun berhasil dibuat, otomatis mendapat nomor rekening 10 digit (`8801...`), saldo awal `Rp 0,00`, status `ACTIVE`. |
| **TC-002** | Registrasi gagal jika format PIN tidak valid      | Buka `/register`, isi PIN `12345` (5 digit) atau konfirmasi PIN tidak cocok.                        | Pendaftaran ditolak dengan pesan error validasi PIN 6 digit angka.                                                  |
| **TC-003** | Salah memasukkan PIN transaksi 1x dan 2x          | Login User A, transfer `Rp 50.000` dengan PIN salah (`000000`) sebanyak 2 kali.                     | Transaksi ditolak, muncul peringatan sisa percobaan (`2 kali`, lalu `1 kali`), status tetap `ACTIVE`.               |
| **TC-004** | Salah memasukkan PIN transaksi 3x berturut-turut  | Lanjutkan salah PIN ke-3 kali (`000000`) pada akun User A.                                          | Transaksi ditolak, rekening otomatis berubah menjadi `FROZEN`, dan pengguna diarahkan ke `/dashboard`.              |
| **TC-005** | _Session timeout_ otomatis setelah _idle_ 5 menit | Login sebagai nasabah, diamkan halaman tanpa aktivitas selama lebih dari 300 detik, lalu klik menu. | Sesi otomatis berakhir (_logout_) dan sistem mengarahkan ke `/login` dengan pesan sesi habis.                       |
| **TC-021** | Nasabah biasa mencoba mengakses URL Backoffice    | Login User A (`customer`), ketik langsung URL `/admin/accounts` dan `/admin/settlements`.           | Akses ditolak dengan status HTTP `403 Forbidden`.                                                                   |
| **TC-022** | Pengguna belum login mengakses rute terproteksi   | Tanpa login, buka `/dashboard`, `/transfers/create`, atau `/statements`.                            | Sistem otomatis mengarahkan (_redirect_) ke halaman `/login`.                                                       |
| **TC-025** | Admin login melalui halaman login utama           | Login menggunakan `admin@bank.test` / `password`.                                                   | Sistem otomatis mengarahkan ke panel Backoffice (`/admin/accounts`), bukan dashboard nasabah.                       |
| **TC-032** | Reset hitungan salah PIN setelah input PIN benar  | User A salah PIN 2x (`pin_attempts = 2`), lalu transaksi ke-3 memasukkan PIN benar (`123456`).      | Transaksi ke-3 berhasil diproses dan kolom `pin_attempts` kembali di-reset menjadi `0`.                             |

---

## Modul 2: Manajemen Rekening & Account Inquiry (`REQ-02`)

| ID         | Skenario Pengujian                                           | Langkah Singkat & Data Uji                                                                                     | Hasil yang Diharapkan (Expected Result)                                                                               |
| :--------- | :----------------------------------------------------------- | :------------------------------------------------------------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------------------- |
| **TC-006** | _Account Inquiry_ sesama bank ke rekening valid              | Login User A, buka tab Sesama Bank, isi `8801000002`, klik **Cek Rekening**.                                   | Muncul kotak hijau menampilkan nama penerima `Siti Aminah (ACTIVE)`.                                                  |
| **TC-007** | _Account Inquiry_ antarbank ke rekening tidak ditemukan      | Buka tab Antarbank, pilih BCA, isi nomor pemicu `9999999999`, klik **Cek Rekening**.                           | Muncul kotak merah dengan pesan _"Rekening tidak ditemukan di bank tujuan."_                                          |
| **TC-008** | Rekening `DORMANT` melakukan transfer keluar vs terima dana  | Login User C (`DORMANT`) coba kirim dana; lalu User A kirim dana ke User C (`8801000003`).                     | Transaksi keluar User C ditolak (`Status rekening Anda: DORMANT`); dana masuk dari User A berhasil diterima.          |
| **TC-009** | Rekening `FROZEN` melakukan transfer keluar & terima dana    | Login User D (`FROZEN`) coba transfer keluar; lalu User A cek/kirim dana ke `8801000004`.                      | Kedua arah transaksi ditolak karena rekening berstatus `FROZEN`.                                                      |
| **TC-033** | _Account Inquiry_ sesama bank ke nomor tidak terdaftar       | Isi nomor rekening internal `8801999999`, klik **Cek Rekening**.                                               | Muncul pesan error _"Rekening tujuan tidak ditemukan."_                                                               |
| **TC-034** | Rekening `DORMANT` menerima _Top-Up_ dari Backoffice         | Login Admin, lakukan _Top-Up_ `Rp 500.000` ke rekening User C (`8801000003`).                                  | Saldo User C bertambah menjadi `Rp 2.500.000,00` (`CREDIT`) dan status tetap `DORMANT`.                               |
| **TC-036** | _Account Inquiry_ antarbank dengan kode bank tidak terdaftar | Panggil endpoint `/api/accounts/inquiry?channel=INTERBANK&bank_code=999&account_number=12345678`.              | Respons JSON mengembalikan HTTP `422` dengan pesan _"Bank tujuan tidak terdaftar."_                                   |
| **TC-039** | Sinkronisasi _inquiry_ saat ganti dropdown bank tujuan       | Cek rekening `1234567890` di **BRI**, lalu ubah dropdown ke **BNI** tanpa klik Cek Rekening ulang, lalu kirim. | Label _inquiry_ otomatis berubah ke `EXT - NASABAH BNI (1234567890)` dan database menyimpan `target_bank_code = 009`. |

---

## Modul 3: Transfer Sesama Bank / Intrabank (`REQ-03`)

| ID         | Skenario Pengujian                                         | Langkah Singkat & Data Uji                                                                               | Hasil yang Diharapkan (Expected Result)                                                                            |
| :--------- | :--------------------------------------------------------- | :------------------------------------------------------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------- |
| **TC-010** | Transfer sesama bank nominal valid                         | User A transfer `Rp 100.000` ke User B (`8801000002`) dengan PIN `123456`.                               | Saldo User A berkurang `Rp 100.000` (`DEBIT`), saldo User B bertambah `Rp 100.000` (`CREDIT`), biaya admin `Rp 0`. |
| **TC-011** | _Boundary Value Analysis_ minimal & limit harian           | Uji transfer `Rp 9.999`, `Rp 10.000`, `Rp 10.000.000`, dan `Rp 10.000.001`.                              | `Rp 9.999` dan `Rp 10.000.001` ditolak; `Rp 10.000` dan `Rp 10.000.000` berhasil diproses.                         |
| **TC-012** | Transfer ke nomor rekening milik sendiri                   | User A memasukkan rekening tujuan `8801000001` (rekening sendiri) dan submit.                            | Transaksi ditolak dengan pesan _"Tidak dapat melakukan transfer ke rekening sendiri."_                             |
| **TC-013** | Transfer dengan nominal melebihi saldo aktif               | User B (saldo `Rp 1.000.000`) mencoba transfer `Rp 1.500.000` ke User A.                                 | Transaksi ditolak dengan pesan _"Saldo tidak mencukupi."_, saldo tetap utuh.                                       |
| **TC-014** | Uji _Concurrency / Race Condition_ (Idempotency Key)       | Kirim 2 request `POST /transfers` paralel menggunakan `idempotency_key` yang identik.                    | Hanya 1 transaksi yang diproses; saldo pengirim tidak terpotong dua kali.                                          |
| **TC-026** | Input nominal `0` dan nominal negatif (`-50000`)           | Masukkan nominal `0` lalu `-50000` pada form transfer dan klik kirim.                                    | Keduanya ditolak dengan pesan _"Minimal nominal transfer adalah Rp 10.000."_                                       |
| **TC-027** | Transfer dengan nominal desimal/sen                        | Transfer `Rp 10.500,75` dari User A ke User B.                                                           | Saldo terpotong presisi 2 desimal (`14.989.499,25`) tanpa selisih pembulatan.                                      |
| **TC-029** | Akumulasi limit harian dari beberapa transaksi bertahap    | User A kirim `Rp 4.000.000`, lalu `Rp 4.000.000`, lalu coba kirim `Rp 2.000.001` di hari yang sama.      | Transaksi ke-1 & ke-2 berhasil; transaksi ke-3 ditolak karena akumulasi melebihi `Rp 10.000.000`.                  |
| **TC-031** | Reset kuota limit harian setelah berganti tanggal kalender | Ubah tanggal transaksi kemarin di database, lalu lakukan transfer baru hari ini sebesar `Rp 10.000.000`. | Transaksi berhasil karena kuota limit harian otomatis ter-reset pada tanggal baru.                                 |

---

## Modul 4: Transfer Antarbank & Switching Simulator (`REQ-04`)

| ID         | Skenario Pengujian                                               | Langkah Singkat & Data Uji                                                                                   | Hasil yang Diharapkan (Expected Result)                                                                                        |
| :--------- | :--------------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------- | :----------------------------------------------------------------------------------------------------------------------------- |
| **TC-015** | Transfer antarbank dengan simulasi `SUCCESS`                     | User A transfer `Rp 200.000` ke BCA (`5566778899`) dengan simulasi `SUCCESS`.                                | Saldo terpotong `Rp 202.500` yang tercatat terpisah sebagai `DEBIT` (`200.000`) dan `FEE` (`2.500`).                           |
| **TC-016** | Saldo cukup untuk pokok tapi kurang untuk biaya admin            | Rekening bersaldo `Rp 100.000` mencoba transfer antarbank sebesar `Rp 100.000`.                              | Ditolak dengan pesan _"Saldo tidak mencukupi untuk nominal transfer dan biaya admin."_                                         |
| **TC-017** | Transfer antarbank simulasi `FAILED` (_Auto-Reversal_)           | User A transfer `Rp 200.000` ke BCA dengan simulasi `FAILED`.                                                | Tercatat mutasi `DEBIT`, `FEE`, dan otomatis tercipta mutasi `REVERSAL` sebesar `Rp 202.500` sehingga saldo kembali utuh.      |
| **TC-018** | Transfer antarbank `PENDING` & penyelesaian di Backoffice        | Kirim transfer antarbank simulasi `PENDING`, lalu Admin klik **Approve** (atau **Reject**).                  | Saat `PENDING` saldo tertahan; jika **Approve** status menjadi `SUCCESS`, jika **Reject** status `FAILED` & muncul `REVERSAL`. |
| **TC-028** | BVA panjang digit nomor rekening tujuan antarbank                | Uji cek rekening dengan panjang `7 digit`, `8 digit`, `16 digit`, dan `17 digit` angka.                      | `7` dan `17 digit` ditolak (_wajib 8-16 digit angka_); `8` dan `16 digit` diterima.                                            |
| **TC-030** | Transaksi `PENDING` tetap menghitung kuota limit harian          | Buat transaksi antarbank `PENDING` `Rp 6.000.000`, lalu coba transfer lagi `Rp 5.000.000` di hari yang sama. | Transaksi kedua ditolak karena transaksi `PENDING` sudah memotong kuota limit harian.                                          |
| **TC-035** | Admin klik ganda (_double-submit_) tombol _settlement_ `PENDING` | Kirim 2 request **Reject** bersamaan untuk 1 nomor referensi transaksi `PENDING` yang sama.                  | Transaksi hanya diproses 1 kali; tidak terjadi pengembalian dana ganda (_double reversal_).                                    |

---

## Modul 5: Mutasi Rekening / Immutable Ledger (`REQ-05`)

| ID         | Skenario Pengujian                                         | Langkah Singkat & Data Uji                                                                           | Hasil yang Diharapkan (Expected Result)                                                       |
| :--------- | :--------------------------------------------------------- | :--------------------------------------------------------------------------------------------------- | :-------------------------------------------------------------------------------------------- |
| **TC-019** | Filter riwayat mutasi berdasarkan tanggal & tipe transaksi | Buka `/statements`, pilih tipe mutasi `DEBIT` atau `REVERSAL`, klik **Filter**.                      | Tabel mutasi hanya menampilkan baris transaksi sesuai tipe yang dipilih.                      |
| **TC-041** | Filter kombinasi & rentang tanggal terbalik                | Isi `start_date` lebih besar dari `end_date` (misal `2026-12-10` s/d `2026-12-01`), klik **Filter**. | Aplikasi tidak error dan menampilkan tabel kosong (_Tidak ada data mutasi_).                  |
| **TC-042** | Paginasi halaman mutasi lebih dari 15 baris                | Lakukan lebih dari 15 transaksi pada 1 akun, lalu buka `/statements` dan klik halaman `2`.           | Navigasi halaman muncul dan parameter filter yang aktif tetap terbawa saat berpindah halaman. |

---

## Modul 6: Panel Backoffice, Security Input, & Validasi UI (`REQ-06`)

| ID         | Skenario Pengujian                                          | Langkah Singkat & Data Uji                                                                                  | Hasil yang Diharapkan (Expected Result)                                                                   |
| :--------- | :---------------------------------------------------------- | :---------------------------------------------------------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------- |
| **TC-020** | Backoffice _Top-Up_ saldo, ubah status, & reset blokir PIN  | Login Admin, lakukan _Top-Up_ `Rp 1.000.000` ke User D (`FROZEN`), ubah ke `ACTIVE`, centang **Reset PIN**. | Saldo bertambah (`CREDIT`), status kembali `ACTIVE`, dan `pin_attempts` kembali menjadi `0/3`.            |
| **TC-023** | _Bypass_ validasi JS (tembak endpoint langsung via Postman) | Kirim `POST /transfers` dengan body kosong tanpa melalui validasi frontend browser.                         | Ditolak oleh validasi server-side di `TransferController` (`422 Unprocessable Entity`).                   |
| **TC-024** | Uji _SQL Injection_ & XSS pada input rekening & filter      | Masukkan `' OR 1=1 --` dan `<script>alert(1)</script>` pada kolom rekening tujuan & filter.                 | Input ditolak/di-escape dengan aman; tidak terjadi error `500` maupun eksekusi JavaScript.                |
| **TC-037** | Validasi _inline_ form transfer saat klik kosong lalu diisi | Klik **Kirim Dana Sekarang** saat semua kolom kosong, lalu isi setiap kolom sesuai aturan.                  | Pesan error merah muncul di bawah setiap kolom tanpa _page reload_, dan hilang otomatis saat diisi valid. |
| **TC-038** | Perpindahan tab Sesama Bank $\leftrightarrow$ Antarbank     | Isi nominal `Rp 50.000` di tab Sesama Bank, lalu klik tab Antarbank.                                        | Ringkasan biaya admin otomatis berubah dari `Rp 0` menjadi `Rp 2.500` dan hasil _inquiry_ lama ter-reset. |
| **TC-040** | Proteksi _double-click_ tombol submit pada transaksi valid  | Isi seluruh form transfer dengan valid, lalu klik tombol **Kirim Dana Sekarang**.                           | Tombol otomatis menjadi _disabled_ (`Memproses Transaksi...`) selama proses pengiriman berlangsung.       |
