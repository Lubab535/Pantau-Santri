# Website QA Automation Project — Pantau Santri

Folder ini dihasilkan oleh tahap **Website QA Automation Architect** menggunakan Playwright (mode Read-Only) berdasarkan dokumentasi pada `project-discovery/`.

## Struktur Folder
- `config/qa.config.json` — Konfigurasi target URL, browser, dan cakupan Read-Only (tanpa kredensial).
- `tests/run-qa-readonly.mjs` — Skrip otomasi Playwright untuk seluruh peran (Public, Admin, Satpam, Guru, Wali, Shared).
- `reports/`
  - `Website_QA_Testing_Report.docx` — Laporan QA lengkap (Executive Summary, Coverage, Hasil per Test Case, Bug & Evidence Screenshot, Rekomendasi).
  - `Website_User_Tutorial.docx` — Panduan pengguna lengkap per peran dengan screenshot aktual.
- `results/`
  - `test-results.json` — Output hasil eksekusi 40 test case.
  - `bug-report.json` — Daftar terstruktur 5 bug teridentifikasi.
  - `qa-report.html` — Laporan visual HTML.
  - `test-cases.xlsx` — Matriks test case dan bug report.
- `logs/browser-console-network.json` — Log console & HTTP >= 400 selama eksekusi.
- `screenshots/` — 29 tangkapan layar bukti eksekusi pengujian PNG aktual.

## Ringkasan Hasil
- **Total Planned:** 40 | **Executed:** 31 | **PASS:** 28 | **FAIL:** 3 | **NOT TESTED (Write/Read-Only Scope):** 9
- **Pass Rate:** 90.32%
- **Bug Ditemukan:** 5 (`BUG-001` s.d. `BUG-005`)
