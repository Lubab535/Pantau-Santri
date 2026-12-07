# Project Discovery & QA Documentation — Pantau Santri

Folder ini dihasilkan oleh tahap **Application Discovery & QA Documentation Architect** sebagai dasar pengujian pada `website-qa-project/`.

## Struktur Folder
- `documents/`
  - `Pantau_Santri_Application_Discovery_and_QA_Specification.docx` — Spesifikasi discovery naratif, arsitektur, aturan bisnis, temuan awal, dan spesifikasi kebutuhan QA beserta screenshot aktual.
  - `Pantau_Santri_Discovery_and_QA_Inventory.xlsx` — Matriks terstruktur 6 sheet (Page Inventory, Feature Inventory, Role Permission Matrix, Data Dictionary, API Catalogue, QA Requirements).
- `diagrams/`
  - `application-flow.mmd` — Alur bisnis lintas-peran dan scheduler.
  - `navigation-map.mmd` — Peta navigasi halaman per peran.
  - `two-witness-izin-state.mmd` — State diagram perizinan dua saksi.
  - `qr-attendance-flow.mmd` — Flowchart pemindaian QR absensi dan keterlambatan.
  - `erd-domain.mmd` — Entity Relationship Diagram 9 tabel domain.
- `data/`
  - `discovery-data.json` — Dataset discovery terstruktur.
  - `discovery-observed.json` — Hasil observasi langsung Playwright.
- `screenshots/` — 34 tangkapan layar PNG aktual dari `http://localhost:8000` (mode Read-Only).

## Keterlacakan (Traceability)
`Project (Pantau Santri) → Module (MOD-*) → Page (P01..P35) → Feature (FEAT-*) → Requirement (REQ-*) → Test Case (TC001..TC039) → Screenshot Evidence → Bug (BUG-001..BUG-006)`

## Handover ke QA Automation (`website-qa-project/`)
1. Uji fungsional read-only seluruh peran, otorisasi lintas-peran, isolasi data Wali, responsivitas mobile, dan unduh PDF izin.
2. Verifikasi bug teridentifikasi (`BUG-001` s.d. `BUG-005` + status Swagger `BUG-006`).
3. Uji operasi tulis/mutasi (`TC031..TC039`) ditandai eksplisit sebagai `NOT TESTED` sesuai persetujuan mode Read-Only.
