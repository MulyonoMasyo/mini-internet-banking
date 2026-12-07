const { defineConfig } = require('@playwright/test');

module.exports = defineConfig({
  // Lokasi folder tempat menyimpan file skrip tes
  testDir: './tests',

  // Jalankan 1 tes secara berurutan (wajib 1 agar database SQLite tidak bentrok)
  workers: 1,

  // Waktu maksimal 1 skenario tes berjalan (30 detik)
  timeout: 30000,

  // Format laporan: tampilkan di terminal ('list') dan kirim data ke Allure
  reporter: [
    ['list'],
    ['allure-playwright', { resultsDir: 'allure-results' }],
  ],

  use: {
    // Alamat server Laravel lokal kamu
    baseURL: 'http://127.0.0.1:8000',

    // Tampilkan browser saat tes berjalan (ubah ke true jika ingin berjalan di belakang layar)
    headless: !!process.env.CI,

    // Otomatis ambil screenshot jika ada tes yang gagal (muncul di laporan Allure)
    screenshot: 'only-on-failure',
  },

  projects: [
    {
      name: 'chromium',
      use: { browserName: 'chromium' },
    },
  ],
});