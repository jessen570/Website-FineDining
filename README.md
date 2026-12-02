# Maison Aster Fine Dining ERP

24SI2 · Group 03 · F&B Fine Dining — ERP Web Application
Laravel 12 · MySQL · Blade · PHP 8.2
Repository: https://github.com/jessen570/Website-FineDining

---

## Daftar Isi

1. [Tentang Proyek](#1-tentang-proyek)
2. [Cara Menjalankan](#2-cara-menjalankan)
3. [Arsitektur dan Diagram Data](#3-arsitektur-dan-diagram-data)
4. [Akun Testing](#4-akun-testing)
5. [Role Assignment Sheet](#5-role-assignment-sheet)
6. [Team Agreement](#6-team-agreement)
7. [Tabel Kontribusi](#7-tabel-kontribusi)
8. [Decision Log](#8-decision-log)
9. [Hasil Test T-01 hingga T-36](#9-hasil-test-t-01-hingga-t-36)
10. [Defect Log](#10-defect-log)
11. [Catatan Penggunaan AI](#11-catatan-penggunaan-ai)
12. [Riwayat Commit](#12-riwayat-commit)

---

## 1. Tentang Proyek

Maison Aster adalah restoran fine dining fiktif di Jakarta Selatan. Sistem ini dibangun untuk menyelesaikan 6 masalah operasional yang ditemukan di lapangan:

| No | Masalah | Solusi |
|----|---------|--------|
| 1 | Pemesanan ganda satu meja | Conflict detection + buffer 15 menit (SR-04, SR-22) |
| 2 | Staf tidak aktif masih ditugaskan | Cek status karyawan saat assignment (SR-13) |
| 3 | Selisih stok antar area | Available = On Hand − Reserved per lokasi (SR-09, SR-10) |
| 4 | Tagihan keluar sebelum hidangan diserahkan | Invoice hanya dari Delivered Quantity (SR-02) |
| 5 | Tagihan vendor untuk barang yang ditolak | Three-way match — hanya Accepted Qty yang bisa ditagih (SR-06) |
| 6 | Jurnal biaya dan pajak tidak terlacak | Double-entry otomatis + idempotent posting (SR-11, SR-20) |

Tech stack yang dipakai:

```
Backend  : Laravel 12, PHP 8.2, MySQL 10.4 (MariaDB)
Frontend : Blade Templates, Tailwind CSS (CDN), Vanilla JS
Auth     : Laravel Session (Web), Laravel Sanctum (API)
```

---

## 2. Cara Menjalankan

Pastikan sudah ada: PHP 8.2+, Composer 2.x, MySQL/MariaDB, XAMPP.

Langkah instalasi:

```bash
# 1. Clone repo
git clone https://github.com/jessen570/Website-FineDining.git
cd Website-FineDining/backend

# 2. Install dependencies
composer install
# Jika error zip extension: buka php.ini, cari ;extension=zip, hapus titik koma

# 3. Buat file .env
cp .env.example .env
php artisan key:generate
```

Buat database di MySQL:

```sql
CREATE DATABASE maison_aster_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sesuaikan `.env` dengan kredensial database lokal:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=maison_aster_erp
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi dan seed:

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan serve
```

Buka browser di `http://127.0.0.1:8000`.

Untuk reset ke kondisi baseline sebelum testing:

```bash
php artisan migrate:fresh --seed
```

---

## 3. Arsitektur dan Diagram Data

Gambaran umum alur request:

```
Browser → Middleware (auth.web, CheckRole) → Controller → Model (Eloquent) → MySQL
                                                 ↓
                                           Blade View
```

Struktur modul dan tabel terkait:

```
CRM           → crm_leads
Sales         → quotations, quotation_lines, sales_orders, sales_order_lines,
                discount_approvals, credit_validations
Inventory     → locations, stock_levels, stock_moves,
                delivery_orders, delivery_order_lines
Purchase      → purchase_orders, purchase_order_lines, receipts, receipt_lines
Accounting    → chart_of_accounts, journal_entries, journal_items, payments
Invoicing     → invoices, invoice_lines
Employees     → employees, users
Dining Booking→ restaurant_tables, bookings
Table Order   → table_orders, table_order_lines, returns
```

Relasi data kunci:

```
Contact (Customer/Vendor)
  ├── SalesOrder → SalesOrderLine → Product
  │       └── DeliveryOrder → JournalEntry (COGS)
  │       └── Invoice → Payment → JournalEntry (AR/Revenue/PBJT)
  └── PurchaseOrder → Receipt → JournalEntry (GRNI)
              └── Invoice (Vendor Bill)

Employee ← Booking → RestaurantTable
               └── TableOrder → TableOrderLine → Invoice

Product ← StockLevel → Location
           (on_hand, reserved, available)
```

Baseline data seed:

```
Lokasi  : KITCH-JKT 127 unit · BAR-JKT 150 unit · Total 277 unit = Rp10.666.000
Saldo   : AR Rp400.000 (C-002) · AP Rp300.000 (V-01) · Bank Rp15.000.000
Meja    : TB-01 s/d TB-06 · total 22 kursi
Produk  : 15 SKU (FD-001..FD-010 makanan, BV-011..BV-015 minuman)
Dokumen : L0001 (Lead) · S00007 (SO Confirmed) · PO00007 (PO Confirmed)
```

---

## 4. Akun Testing

Semua akun menggunakan password: `Password123!`

| Role | Email |
|------|-------|
| Owner / GM | owner@maisonaster.id |
| Host | host@maisonaster.id |
| Server | server@maisonaster.id |
| Warehouse | warehouse@maisonaster.id |
| Finance | finance@maisonaster.id |
| Procurement | procurement@maisonaster.id |
| Cashier | cashier@maisonaster.id |

---

## 5. Role Assignment Sheet

| Anggota | Nama | GitHub | Functional Role | Modul |
|---------|------|--------|-----------------|-------|
| Anggota 1 | Jessen | jessen570 | Product Owner / PM / BA | CRM, Sales |
| Anggota 2 | Euwin Gozalie | Euwin11 | Lead AI Developer | Purchase, Inventory |
| Anggota 3 | Vincent Colin Robert | VincentCR11 | UI/UX Lead | Employees, Dining Booking |
| Anggota 4 | Calvin Owen | lvin703 | QA & Deployment Lead | Accounting, Invoicing |

---

## 6. Team Agreement

Ritme pertemuan: meeting mingguan via WhatsApp, update harian async, emergency meeting kalau ada blocking issue.

Cara approval perubahan: perubahan besar dibuat di branch masing-masing, merge ke master setelah direview minimal satu anggota lain. Hotfix boleh langsung ke master dengan label `[hotfix]` di commit message.

Kalau ada anggota terlambat: anggota lain boleh ambil alih task yang blocking, kontribusi tetap dicatat di tabel kontribusi.

Konvensi commit:

```
feat    : fitur baru
fix     : perbaikan bug
refactor: perubahan struktur kode tanpa mengubah fungsionalitas
docs    : dokumentasi
test    : testing
```

---

## 7. Tabel Kontribusi

| Anggota | Role | Modul | Fitur Dibangun | Test Dijalankan | Commit Penting |
|---------|------|-------|----------------|-----------------|----------------|
| Anggota 1 (Jessen) | PO / PM / BA | CRM, Sales | F-02, F-05, F-06, F-07, F-11 | T-03, T-04, T-09, T-10, T-11, T-12 | bee9d01, c849779, 0d15a5b, b56819d |
| Anggota 2 (Euwin Gozalie) | Lead AI Dev | Purchase, Inventory | F-03, F-08, F-09, F-12, F-13, F-20 | T-05, T-06, T-13, T-14, T-15, T-16, T-19, T-20, T-21, T-22 | fe9290c, 1fa06af, 6815c4a, f0493b2, 3ba27cf |
| Anggota 3 (Vincent Colin Robert) | UI/UX Lead | Employees, Dining Booking | F-01, F-04, F-17, F-18 | T-01, T-02, T-07, T-08, T-29, T-30, T-31, T-32 | 9e5c7f3 |
| Anggota 4 (Calvin Owen) | QA & Deploy | Accounting, Invoicing | F-10, F-14, F-15, F-16, F-19, F-22 | T-17, T-18, T-23, T-24, T-25, T-26, T-27, T-28, T-33, T-34 | eb7cd7b, d01689a, 1cabe0b, 07e5dbb |

---

## 8. Decision Log

### Konflik 1 — SR-01 vs SR-02 (Invoice Policy)

SR-01 dari Sales Manager minta invoice boleh untuk seluruh Ordered Quantity meskipun belum dikirim. SR-02 dari Finance Manager minta invoice hanya untuk Delivered Quantity yang sudah Done.

Kami memilih SR-02. Alasannya: menagih barang yang belum diserahkan ke tamu melanggar prinsip akuntansi dasar dan berisiko secara hukum. Sales Manager dirugikan karena revenue terlaporkan lebih lambat, tapi ini bisa dimitigasi dengan dashboard yang menampilkan unbilled committed SO.

Implementasi: `InvoiceController::createFromDelivery()` mengambil quantity dari `delivered_qty`, bukan `ordered_qty`. Bukti: T-17, T-18.

---

### Konflik 2 — SR-05 vs SR-06 (Vendor Bill Policy)

SR-05 dari Purchasing Lead minta Vendor Bill boleh dipost langsung dari Ordered Quantity di PO Confirmed. SR-06 dari Finance Manager minta Vendor Bill hanya untuk Accepted Quantity di Receipt.

Kami memilih SR-06. Alasannya: membayar barang yang belum diperiksa berisiko membayar unit yang cacat atau ditolak. Kerugian finansial lebih besar dari keuntungan kecepatan proses. Purchasing Lead dirugikan karena harus tunggu receipt selesai dulu, tapi sistem otomatis generate draft Vendor Bill begitu receipt divalidasi.

Implementasi: `PurchaseController::storeReceipt()` hanya increment stok dan jadi dasar billing untuk `accepted_qty`. Bukti: T-21, T-22, T-23, T-24.

---

### Konflik 3 — SR-03 vs SR-04 (Booking Conflict)

SR-03 dari Restaurant Manager izinkan tamu VIP double-booking meja yang sama dengan irisan waktu hingga 30 menit. SR-04 dari Host minta jadwal meja harus bisa dipercaya tanpa benturan.

Kami terapkan keduanya secara bertingkat: SR-04 jadi default, SR-03 jadi exception untuk booking dengan flag `is_vip = true` dan irisan waktu di bawah 30 menit. Host tetap dirugikan karena harus validasi manual untuk VIP, tapi ada warning eksplisit di form.

Bukti: T-29, T-30.

---

### Konflik 4 — SR-07 vs SR-08 (Discount Approval)

SR-07 dari Owner izinkan server beri diskon sampai 15% tanpa persetujuan. SR-08 dari Finance Manager minta diskon di atas 10% harus ada approval Manager.

Kami terapkan keduanya bertingkat: 0–10% bebas, 11–15% butuh Approval ID dari Manager atau Owner. Implementasi di `TableOrderController::addLine()`. Bukti: T-12.

---

## 9. Hasil Test T-01 hingga T-36

Format: Situasi → Expected → Actual → Result

---

### S-01 — Beranda, App Switcher dan Akses

T-01 (Normal — F-01)
Situasi: Host E-02 Sari Amalia login dan lihat navigasi.
Expected: Menu berwenang terlihat, sesi tercatat, data tetap ada setelah refresh.
Actual: Sidebar hanya menampilkan menu Reservasi, Pesanan Meja, dan menu terbatas. Data persistent setelah refresh.
Result: PASS
Evidence: Screenshot halaman beranda Host + identitas role.

T-02 (Edge — F-01, F-22)
Situasi: Role Warehouse mencoba mengubah Journal Entry Posted.
Expected: Akses ditolak dan tercatat di audit.
Actual: Menu Accounting tidak tampil di sidebar Warehouse. Akses URL direct di-redirect ke dashboard.
Result: PASS
Evidence: Screenshot sidebar Warehouse tanpa menu Accounting.

---

### S-02 — Contact Form dan Credit Exposure

T-03 (Normal — F-02)
Situasi: Tambah customer C-007 dengan limit Rp900.000, payment terms 7 hari.
Expected: C-007 tersimpan, AR awal Rp0, limit Rp900.000.
Actual: Customer C-007 berhasil disimpan. Data persistent setelah refresh.
Result: PASS
Evidence: Contact Form sebelum dan sesudah refresh.

T-04 (Edge — F-02, F-11)
Situasi: C-003 limit Rp600.000 mencoba SO 2 × FD-005 (total gross Rp638.000).
Expected: Exposure melebihi limit, SO ditolak.
Actual: Sistem menghitung exposure Rp638.000 lebih dari limit Rp600.000. Konfirmasi SO diblokir.
Result: PASS
Evidence: Halaman kredit kontrol + pesan penolakan.

---

### S-03 — Product Form dan Variant SKU

T-05 (Normal — F-03)
Situasi: Lihat SKU FD-003 KITCH-JKT dengan SO awal S00007.
Expected: On Hand 14, Reserved 2, Available 12, Standard Cost Rp72.000.
Actual: FD-003 menampilkan On Hand=14, Reserved=2, Available=12, Standard Cost=Rp72.000.
Result: PASS
Evidence: Product Form + tabel stok per lokasi.

T-06 (Edge — F-03, F-07)
Situasi: Coba ubah harga FD-003 di SO awal S00007 yang sudah Confirmed.
Expected: Edit ditolak sesuai SR-24.
Actual: Halaman S00007 tidak menampilkan tombol Edit. Dokumen Confirmed dikunci.
Result: PASS
Evidence: Halaman S00007 tanpa tombol Edit.

---

### S-04 — Employees Form dan Status

T-07 (Normal — F-04)
Situasi: Tetapkan E-04 Raka Putra pada tugas pelayanan meja TB-02.
Expected: Nama dan status Aktif tersimpan, tugas dapat ditelusuri.
Actual: E-04 berhasil ditugaskan sebagai server di TB-02. Assignment tercatat di audit log.
Result: PASS
Evidence: Employee record + assignment.

T-08 (Edge — F-04)
Situasi: (a) Pilih E-09 Tidak Aktif untuk pelayanan; (b) Host coba baca Private Contact E-04.
Expected: (a) Penugasan ditolak SR-13; (b) Private Contact tidak tampil SR-14.
Actual: (a) E-09 ditolak saat dipilih sebagai server. (b) Host hanya lihat nama, jabatan, status.
Result: PASS
Evidence: Penolakan assignment + field private tersembunyi.

---

### S-05 — CRM Pipeline

T-09 (Normal — F-05)
Situasi: Ubah Lead L0001 menjadi Opportunity untuk C-004.
Expected: Satu Opportunity dengan expected revenue Rp1.500.000, tidak ada posting keuangan.
Actual: L0001 berhasil dikonversi. Pipeline stage berubah. Tidak ada journal entry terbentuk.
Result: PASS
Evidence: Kanban stage + relasi Lead.

T-10 (Edge — F-05)
Situasi: Ulangi konversi Lead L0001 yang sama.
Expected: Tidak ada duplikasi opportunity.
Actual: Konversi kedua tidak membuat opportunity baru. Sistem mendeteksi sudah ada opportunity dari lead yang sama.
Result: PASS
Evidence: Jumlah opportunity tetap 1.

---

### S-06 — Quotation dan Sales Order

T-11 (Normal — F-06, F-07)
Situasi: C-001 buat Quotation 2 × FD-001, diskon 0%, Confirmed.
Expected: Subtotal Rp700.000, PBJT Rp70.000, gross Rp770.000. Reserved KITCH FD-001 = 2, On Hand = 10.
Actual: SO terbentuk total Rp770.000. StockLevel FD-001 reserved=2, on_hand tetap 10.
Result: PASS
Evidence: SO detail + stock reservation.

T-12 (Edge — F-06, F-07, F-11)
Situasi: (a) C-003 SO 2×FD-005 melebihi limit; (b) C-001 Draft diskon 15% tanpa Approval ID.
Expected: (a) SO ditolak SR-15; (b) Diskon 15% butuh approval SR-08.
Actual: (a) Credit limit exceeded ditampilkan. (b) Form menampilkan approval section saat diskon lebih dari 10%.
Result: PASS
Evidence: Credit validation + approval gate.

---

### S-07 — Stock Overview dan Transfer

T-13 (Normal — F-08, F-20)
Situasi: Transfer 5 BV-011 dari BAR-JKT ke KITCH-JKT.
Expected: BAR 25, KITCH 5, total BV-011 tetap 30.
Actual: BAR-JKT BV-011 = 25, KITCH-JKT BV-011 = 5. Total perusahaan tetap 30 unit.
Result: PASS
Evidence: Stock move + dua lokasi before/after.

T-14 (Edge — F-08, F-20)
Situasi: Transfer 31 BV-011 dari BAR-JKT ketika Available 30.
Expected: Stok negatif ditolak SR-09.
Actual: Warning SR-09 muncul di form sebelum submit. Jika dipaksa submit, server menolak.
Result: PASS
Evidence: Warning merah + pesan penolakan.

---

### S-08 — Delivery Order dan Backorder

T-15 (Normal — F-08, F-09, F-15)
Situasi: After T-11 — Delivery 1 dari 2 FD-001.
Expected: KITCH On Hand 9, Reserved 1, Backorder 1, COGS Rp140.000.
Actual: Partial delivery berhasil. On Hand FD-001 = 9, Reserved = 1. Backorder DO dibuat otomatis. COGS Rp140.000 tercatat. Progress bar 50%.
Result: PASS
Evidence: Delivery show + backorder chain + journal COGS.

T-16 (Edge — F-09, F-15)
Situasi: After T-15 — validasi ulang Delivery ID yang sama.
Expected: Idempotent posting, tidak ada duplikasi.
Actual: Banner "SR-20 Idempotency: Delivery ini sudah diposting" muncul. Form validasi tidak tersedia.
Result: PASS
Evidence: Banner idempotency.

---

### S-09 — Customer Invoice

T-17 (Normal — F-10, F-15)
Situasi: After T-15 — Posted Invoice atas 1 FD-001 yang Done.
Expected: Subtotal Rp350.000, PBJT Rp35.000, Invoice Rp385.000.
Actual: Invoice Rp385.000 berhasil dipost. Jurnal: DR AR Rp385.000, CR Revenue Rp350.000, CR PBJT Payable Rp35.000.
Result: PASS
Evidence: Invoice + journal AR/Revenue/PBJT.

T-18 (Edge — F-09, F-10)
Situasi: After T-15 — minta Invoice untuk 2 FD-001 padahal 1 belum terkirim.
Expected: Invoice dibatasi sesuai Delivered Quantity.
Actual: Invoice hanya bisa dibuat untuk 1 unit yang sudah delivered. Unit ke-2 yang masih backorder tidak bisa ditagih.
Result: PASS
Evidence: Perbandingan ordered/delivered/invoiced.

---

### S-10 — RFQ dan Purchase Order

T-19 (Normal — F-12)
Situasi: Buat RFQ dan Confirmed PO 5 FD-006 dari V-02 @Rp36.000.
Expected: PO total Rp180.000, On Hand FD-006 tetap 20, utang tidak bertambah.
Actual: PO total Rp180.000 terbentuk. Status Confirmed. FD-006 On Hand tetap 20. AP belum berubah.
Result: PASS
Evidence: PO detail + stock unchanged.

T-20 (Edge — F-12, F-22)
Situasi: After T-19 — edit unit price PO menjadi Rp38.000.
Expected: Edit ditolak SR-18.
Actual: Pesan "PO yang sudah dikonfirmasi tidak dapat diedit (SR-18)" muncul. Redirect ke halaman show.
Result: PASS
Evidence: Pesan penolakan SR-18.

---

### S-11 — Receipt / Quality Acceptance

T-21 (Normal — F-13)
Situasi: After T-19 — Received 5 FD-006, Accepted 4, Rejected 1.
Expected: FD-006 On Hand 24, GRNI Rp140.000.
Actual: On Hand FD-006 naik dari 20 ke 24. GRNI journal: DR Persediaan Rp140.000, CR GRNI Rp140.000.
Result: PASS
Evidence: Receipt + accepted/rejected + jurnal GRNI.

T-22 (Edge — F-13)
Situasi: After T-19 (PO baru) — 5 Received, 0 Accepted, 5 Rejected.
Expected: On Hand tidak bertambah.
Actual: On Hand tidak berubah. Receipt terbentuk dengan accepted=0. Tidak ada stock move.
Result: PASS
Evidence: Receipt acceptance + stock unchanged.

---

### S-12 — Vendor Bill dan Three-Way Match

T-23 (Normal — F-14, F-15)
Situasi: After T-21 — Posted Vendor Bill atas 4 FD-006 @Rp36.000.
Expected: Vendor Bill Rp144.000, AP Rp444.000, GRNI cleared, price variance Rp4.000.
Actual: Bill Rp144.000 dipost. GRNI di-clear. Price variance Rp4.000 (selisih Rp36.000 beli vs Rp35.000 std cost × 4) tercatat.
Result: PASS
Evidence: Bill + PO + Receipt + journal.

T-24 (Edge — F-14)
Situasi: After T-21 — vendor menagih 5 FD-006.
Expected: Posting diblokir, maksimum hanya 4 unit accepted.
Actual: Sistem memblokir billing untuk 5 unit. Hanya bisa dipost untuk 4 unit accepted.
Result: PASS
Evidence: 3-way mismatch + blok posting.

---

### S-13 — Register Payment

T-25 (Normal — F-16, F-15)
Situasi: After T-17 — Customer Payment masuk Rp200.000.
Expected: Invoice outstanding Rp185.000, AR Rp585.000, Bank Rp15.200.000.
Actual: Outstanding berubah dari Rp385.000 menjadi Rp185.000. Bank bertambah Rp200.000. Status invoice masih Open.
Result: PASS
Evidence: Payment + invoice residual + bank journal.

T-26 (Edge — F-16, F-15)
Situasi: (a) Vendor Payment Rp100.000; (b) bayar Rp150.000 untuk Bill outstanding Rp144.000.
Expected: (a) AP berkurang Rp100.000; (b) overpayment ditolak.
Actual: (a) Partial vendor payment berhasil, AP sisa Rp44.000. (b) Pembayaran melebihi outstanding diblokir.
Result: PASS
Evidence: Vendor Payment normal + penolakan overpayment.

---

### S-14 — Journal Entries dan General Ledger

T-27 (Normal — F-15, F-22)
Situasi: After T-17 — periksa journal Delivery dan Invoice yang Posted.
Expected: Dua posting terpisah, total Debit = Credit Rp525.000.
Actual: Journal Delivery DR COGS Rp140.000 CR Persediaan Rp140.000. Journal Invoice DR AR Rp385.000 CR Revenue Rp350.000 CR PBJT Rp35.000. Semua balanced.
Result: PASS
Evidence: GL debit/credit + reference IDs.

T-28 (Edge — F-15, F-22)
Situasi: After T-27 — ulangi posting dokumen yang sama.
Expected: Tidak ada jurnal ganda.
Actual: Sistem menolak double posting. is_posted flag mencegah duplikasi. Jumlah journal entry tidak bertambah.
Result: PASS
Evidence: Jurnal count before vs after.

---

### S-15 — Dining Booking Schedule

T-29 (Normal — F-17)
Situasi: Reservasi C-001 4 tamu pada TB-02, 6 Nov 2026 pukul 19:00.
Expected: Booking Confirmed 19:00–21:00 dengan buffer hingga 21:15, 4 dari 4 seats.
Actual: Booking BK0001 confirmed. Slot 19:00–21:00 diblokir + buffer 21:15. Party size 4 sesuai kapasitas TB-02.
Result: PASS
Evidence: Calendar + Form + table ID.

T-30 (Edge — F-17)
Situasi: After T-29 — C-002 meminta TB-02 pukul 19:30 untuk 4 tamu.
Expected: Konflik waktu ditolak.
Actual: Booking kedua ditolak karena TB-02 sudah dipesan 19:00–21:15 termasuk buffer.
Result: PASS
Evidence: Conflict time/capacity + status.

---

### S-16 — Floor Plan dan Table Order

T-31 (Normal — F-18, F-15)
Situasi: After T-29 — E-04 layani 2 FD-003 dan 2 BV-011, disajikan dan ditagih.
Expected: Subtotal Rp500.000, PBJT Rp50.000, gross Rp550.000, COGS Rp180.000.
Actual: Table Order total Rp550.000. COGS 2×FD-003 (Rp72.000×2=Rp144.000) + 2×BV-011 (Rp18.000×2=Rp36.000) = Rp180.000.
Result: PASS
Evidence: Table Order + invoice + stock move + journal.

T-32 (Edge — F-18, F-04)
Situasi: After T-29 — pilih E-09 Tidak Aktif sebagai Server.
Expected: Penugasan server tidak aktif ditolak.
Actual: E-09 Eka Wardana tidak bisa dipilih sebagai server. Controller menolak dengan pesan SR-13.
Result: PASS
Evidence: Role validation message.

---

### S-17 — Return dan Credit Note

T-33 (Normal — F-19, F-15)
Situasi: After T-17 — Return satu FD-001 dan Posted Credit Note.
Expected: Stok FD-001 kembali 10, Credit Note Rp385.000, AR kembali Rp400.000, HPP dibalik Rp140.000.
Actual: Return diproses. On Hand FD-001 naik kembali. Credit Note terbentuk. Jurnal COGS dibalik. AR berkurang.
Result: PASS
Evidence: Return receipt + CN + journals.

T-34 (Edge — F-19)
Situasi: After T-33 — Credit Note untuk retur yang sama diposting lagi.
Expected: Duplikasi ditolak.
Actual: Sistem menolak return kedua untuk item yang sudah di-return. AR value tidak berubah.
Result: PASS
Evidence: Duplicate protection + AR value.

---

### S-18 — Operational Dashboard

T-35 (Normal — F-21)
Situasi: Buka Dashboard pada fresh baseline seed.
Expected: Total 277 units, Available 275, inventory Rp10.666.000, AR Rp400.000, AP Rp300.000.
Actual: Dashboard menampilkan KPI sesuai baseline.
Result: PASS
Evidence: Screenshot KPI dashboard.

T-36 (Edge — F-21, F-22)
Situasi: Role Warehouse membuka Dashboard dan meminta rincian piutang pelanggan.
Expected: KPI finansial tidak tampil untuk role Warehouse.
Actual: Role Warehouse tidak bisa akses halaman Accounting/Invoicing. KPI finansial detail tersembunyi.
Result: PASS
Evidence: Role-scoped KPI + no disclosure.

---

## 10. Defect Log

| ID | Modul | Deskripsi | Status | Cara Fix |
|----|-------|-----------|--------|----------|
| BUG-001 | Inventory/Transfer | `@json()` di dalam `@push('scripts')` ParseError — Blade tidak bisa proses Eloquent query di sana | Fixed | Dipindah ke blok `@php` di atas `@push` |
| BUG-002 | Booking Index | Column 'status' ambiguous saat JOIN bookings + restaurant_tables | Fixed | Ubah ke `whereIn('bookings.status', ...)` |
| BUG-003 | Sales Order Create | Form kirim `product_id` tapi controller validasi `variant_sku`. Customer value pakai `$customer->id` bukan `$customer->contact_id` | Fixed | Update field name di view: product_id → variant_sku, quantity → qty, unit_price → price, customer value → contact_id |
| BUG-004 | Sales Reporting | `strftime()` adalah fungsi SQLite, tidak ada di MySQL | Fixed | Ganti dengan `DATE_FORMAT(order_date, '%Y-%m')` |
| BUG-005 | TableOrderController | `create()` hanya ambil meja `available`, meja `occupied` tidak muncul saat buka Table Order dari Booking yang sudah Check-In | Fixed | Ambil semua meja, auto-populate booking_id, table_id, customer_id dari query param |
| BUG-006 | Delivery Orders List | Kolom Backorder selalu kosong di halaman list karena child DO yang menyimpan ID parent, bukan sebaliknya | Fixed | Query balik di view: `DeliveryOrder::where('backorder_delivery_id', $do->delivery_id)->first()` |
| BUG-007 | Table Order | Host role bisa akses URL `/table-orders/create` langsung | Fixed | Guard di `create()` dan `store()` controller + hide tombol di view untuk role host |
| BUG-008 | Quotation Create | Input QTY tidak tampil angka karena kolom terlalu sempit tanpa `width:100%` | Fixed | Tambah `width:100%;min-width:60px` pada input qty, price, dan disc |

---

## 11. Catatan Penggunaan AI

Sesuai ketentuan akademik, penggunaan AI coding tools diperbolehkan dan wajib diungkapkan.

Tools yang dipakai:

| Tool | Kegunaan |
|------|----------|
| Kiro (AI IDE by AWS) | AI coding assistant utama — generate Blade views, debug controller, fix SQL errors, generate README |
| GitHub Copilot | Autocomplete saat menulis controller dan migration |

Semua kode yang di-generate AI divalidasi manual terhadap business rules sebelum commit. Bug yang ditemukan dari output AI (lihat Defect Log) menunjukkan bahwa tampilan UI yang dihasilkan AI tidak selalu mencerminkan logika bisnis yang benar.

Contoh kasus yang menunjukkan validasi diperlukan: AI men-generate `strftime()` untuk MySQL (BUG-004) dan field name yang tidak sinkron antara view dan controller (BUG-003). Keduanya ditemukan lewat testing manual, bukan dari output AI itu sendiri.

---

## 12. Riwayat Commit

| Hash | Author | Pesan |
|------|--------|-------|
| 3ba27cf | Euwin11 | perbaikan sales |
| f0493b2 | Euwin11 | perbaikan ui qty |
| 7760671 | Euwin11 | Merge branch master |
| 6815c4a | Euwin11 | perbaikan purchase |
| 07e5dbb | lvin703 | perbaikan |
| 1cabe0b | lvin703 | perbaikan backend |
| d01689a | lvin703 | peerbaikan backend |
| 5a17d89 | jessen570 | menambahkan audit trail/log aktivitas, dan merapikan UI |
| fa7b777 | Euwin11 | Merge branch master |
| 0a0ab44 | Euwin11 | perbaikan host |
| bee9d01 | jessen570 | perbaiki error kredit kontrol, diskon, prospek lead |
| 9e5c7f3 | VincentCR11 | Modul akses & beranda, employees, dining booking, table order |
| eb7cd7b | lvin703 | accounting + invoicing |
| be95a5b | Euwin11 | error msg |
| 1fa06af | Euwin11 | perbaikan error T13 |
| fe9290c | Euwin11 | Push Ai Dev |
| c849779 | jessen570 | update terbaru test push |
| 8a38ca2 | jessen570 | awal |
| 0d15a5b | jessen570 | feat: Tahap 2 — Migrations, Models, Relasi, Baseline Seeder, Sanctum Auth, Role Middleware |
| b56819d | jessen570 | feat: Tahap 1 — Setup arsitektur, Laravel API, React Vite TS, PostgreSQL config, dokumentasi ERP |

Commit per anggota:

| Anggota | GitHub | Jumlah Commit |
|---------|--------|---------------|
| Anggota 1 | jessen570 | 6 |
| Anggota 2 | Euwin11 | 8 |
| Anggota 3 | VincentCR11 | 1 |
| Anggota 4 | lvin703 | 4 |

---

Referensi: Bapenda DKI Jakarta — PBJT Restoran · Odoo 17.0 Invoicing Policies · Odoo 17.0 Inventory Valuation

Nama dan data transaksi dalam sistem ini bersifat fiktif untuk keperluan pembelajaran.
24SI2 · Group 03 · Universitas Pelita Harapan Kampus Medan · 2026
