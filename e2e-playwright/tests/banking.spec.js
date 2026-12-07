const { test, expect } = require('@playwright/test');
const allure = require('allure-js-commons');
const { execSync } = require('child_process');

// Fungsi bantuan untuk mereset database SQLite ke data awal (Seeder)
function resetDatabase() {
  execSync('php artisan migrate:fresh --seed', { cwd: '..' });
}

// Fungsi bantuan untuk login sebagai nasabah
async function loginAsCustomer(page, email, password = 'password') {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(email);
  await page.locator('input[name="password"]').fill(password);
  await page.locator('button[type="submit"]').click();
  await expect(page).toHaveURL(/dashboard/);
}

test.describe('Mini Internet Banking - E2E QA Automation', () => {

  // Sebelum seluruh tes dimulai, reset database ke kondisi awal
  test.beforeAll(() => {
    resetDatabase();
  });

  // =========================================================================
  // SKENARIO 1: Validasi Form Inline (TC-037)
  // =========================================================================
  test('TC-037: Validasi inline muncul saat klik kosong & hilang saat diisi', async ({ page }) => {
    await allure.epic('Mini Internet Banking');
    await allure.feature('Transfer Dana');
    await allure.severity('normal');

    await allure.step('1. Login sebagai Budi Santoso (User A)', async () => {
      await loginAsCustomer(page, 'budi@bank.test');
      await page.goto('/transfers/create');
    });

    await allure.step('2. Klik tombol Kirim dalam keadaan semua kolom kosong', async () => {
      await page.getByTestId('btn-submit-transfer').click();

      // Pastikan ketiga pesan error muncul di bawah masing-masing kolom
      await expect(page.getByTestId('error-target-account')).toBeVisible();
      await expect(page.getByTestId('error-amount')).toBeVisible();
      await expect(page.getByTestId('error-pin')).toBeVisible();
    });

    await allure.step('3. Isi setiap kolom sesuai aturan dan pastikan pesan error hilang', async () => {
      await page.getByTestId('input-target-account').fill('8801000002');
      await expect(page.getByTestId('error-target-account')).toBeHidden();

      await page.getByTestId('input-amount').fill('50000');
      await expect(page.getByTestId('error-amount')).toBeHidden();

      await page.getByTestId('input-pin').fill('123456');
      await expect(page.getByTestId('error-pin')).toBeHidden();
    });
  });

  // =========================================================================
  // SKENARIO 2: Cek Rekening & Ganti Bank Tujuan (TC-006 & TC-039)
  // =========================================================================
  test('TC-039: Account Inquiry antarbank & auto-update saat ganti bank tujuan', async ({ page }) => {
    await allure.epic('Mini Internet Banking');
    await allure.feature('Account Inquiry');
    await allure.severity('critical');

    await loginAsCustomer(page, 'budi@bank.test');
    await page.goto('/transfers/create');

    await allure.step('1. Pilih tab Antarbank & cek rekening di bank BRI', async () => {
      await page.getByTestId('tab-interbank').click();
      await page.getByTestId('select-bank-code').selectOption('002'); // 002 = BRI
      await page.getByTestId('input-target-account').fill('1234567890');
      await page.getByTestId('btn-inquiry').click();

      await expect(page.getByTestId('inquiry-result-name')).toContainText('EXT - NASABAH BRI (1234567890)');
    });

    await allure.step('2. Ganti dropdown ke BNI tanpa klik ulang Cek Rekening', async () => {
      await page.getByTestId('select-bank-code').selectOption('009'); // 009 = BNI
      await expect(page.getByTestId('inquiry-result-name')).toContainText('EXT - NASABAH BNI (1234567890)');
    });
  });

  // =========================================================================
  // SKENARIO 3: Transfer Sesama Bank Berhasil & Cek Ledger (TC-010)
  // =========================================================================
  test('TC-010: Transfer sesama bank berhasil memotong saldo & mencatat mutasi', async ({ page }) => {
    await allure.epic('Mini Internet Banking');
    await allure.feature('Transfer Sesama Bank');
    await allure.severity('blocker');

    await loginAsCustomer(page, 'budi@bank.test');
    await page.goto('/transfers/create');

    await allure.step('1. Isi form transfer Rp 100.000 ke rekening Siti Aminah (8801000002)', async () => {
      await page.getByTestId('input-target-account').fill('8801000002');
      await page.getByTestId('btn-inquiry').click();
      await expect(page.getByTestId('inquiry-result-name')).toContainText('Siti Aminah');

      await page.getByTestId('input-amount').fill('100000');
      await page.getByTestId('input-pin').fill('123456');
      await page.getByTestId('btn-submit-transfer').click();
    });

    await allure.step('2. Verifikasi notifikasi sukses & baris mutasi DEBIT di ledger', async () => {
      await expect(page.getByTestId('transfer-success-alert')).toBeVisible();
      await expect(page.getByTestId('ledger-table')).toContainText('DEBIT');
      await expect(page.getByTestId('ledger-table')).toContainText('100.000,00');
    });
  });

  // =========================================================================
  // SKENARIO 4: Transfer Antarbank FAILED memicu Auto-Reversal (TC-017)
  // =========================================================================
  test('TC-017: Simulasi transfer antarbank FAILED memicu Auto-Reversal penuh', async ({ page }) => {
    await allure.epic('Mini Internet Banking');
    await allure.feature('Transfer Antarbank');
    await allure.severity('blocker');

    await loginAsCustomer(page, 'budi@bank.test');
    await page.goto('/transfers/create');

    await allure.step('1. Kirim transfer antarbank Rp 200.000 dengan simulasi FAILED', async () => {
      await page.getByTestId('tab-interbank').click();
      await page.getByTestId('select-bank-code').selectOption('014'); // BCA
      await page.getByTestId('input-target-account').fill('5566778899');
      await page.getByTestId('btn-inquiry').click();

      await page.getByTestId('input-amount').fill('200000');
      await page.getByTestId('select-simulation-status').selectOption('FAILED');
      await page.getByTestId('input-pin').fill('123456');
      await page.getByTestId('btn-submit-transfer').click();
    });

    await allure.step('2. Verifikasi terciptanya mutasi REVERSAL sebesar Rp 202.500 (pokok + fee)', async () => {
      await expect(page.getByTestId('transfer-success-alert')).toContainText('AUTO-REVERSAL');
      await expect(page.getByTestId('ledger-table')).toContainText('REVERSAL');
      await expect(page.getByTestId('ledger-table')).toContainText('202.500,00');
    });
  });

  // =========================================================================
  // SKENARIO 5: Salah PIN 3x Otomatis Blokir Rekening / FROZEN (TC-003 & TC-004)
  // =========================================================================
  test('TC-004: Salah memasukkan PIN 3 kali otomatis memblokir rekening (FROZEN)', async ({ page }) => {
    await allure.epic('Mini Internet Banking');
    await allure.feature('Keamanan PIN');
    await allure.severity('critical');

    // Reset database dulu agar hitungan salah PIN Budi mulai dari 0
    resetDatabase();
    await loginAsCustomer(page, 'budi@bank.test');

    for (let attempt = 1; attempt <= 3; attempt++) {
      await allure.step(`Percobaan salah PIN ke-${attempt}`, async () => {
        await page.goto('/transfers/create');
        await page.getByTestId('input-target-account').fill('8801000002');
        await page.getByTestId('btn-inquiry').click();
        await page.getByTestId('input-amount').fill('50000');
        await page.getByTestId('input-pin').fill('000000'); // PIN sengaja salah
        await page.getByTestId('btn-submit-transfer').click();

        if (attempt < 3) {
          const sisa = 3 - attempt;
          await expect(page.getByTestId('transfer-error-alert')).toContainText(`Sisa percobaan: ${sisa} kali`);
        } else {
          // Pada kesalahan ke-3, pengguna diarahkan ke Dashboard & status menjadi FROZEN
          await expect(page).toHaveURL(/dashboard/);
          await expect(page.getByTestId('account-status')).toHaveText('FROZEN');
        }
      });
    }
  });

});