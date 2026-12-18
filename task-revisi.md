# TASK: Revisi Absensi, Pemesanan, Workflow Produksi, dan RBAC

> **Jenis pekerjaan:** Enhancement pada aplikasi yang sudah berjalan  
> **Prioritas:** Tinggi  
> **Instruksi utama:** Audit source code terlebih dahulu, lalu implementasikan perubahan secara bertahap tanpa merusak fitur existing.

---

## 0. Aturan Wajib untuk AI Coding Agent

1. Baca dan pahami struktur project, arsitektur, framework, database, autentikasi, pola UI, dan modul existing sebelum mengubah kode.
2. Jangan membangun ulang aplikasi dari nol.
3. Jangan mengganti stack teknologi atau pola arsitektur tanpa alasan teknis yang kuat dan persetujuan.
4. Jangan menghapus atau mengubah fitur di luar ruang lingkup task ini.
5. Ikuti file `PRD.md`, `DESIGN.md`, `AGENTS.md`, `CLAUDE.md`, `SKILL.md`, atau aturan project lain yang tersedia. Jika ada konflik, laporkan sebelum mengambil keputusan yang berdampak besar.
6. Gunakan komponen, helper, service, dan pola coding existing jika masih layak.
7. Validasi seluruh input dan otorisasi di backend. Menyembunyikan tombol di frontend bukan pengamanan.
8. Gunakan transaksi database untuk operasi yang melibatkan beberapa tabel dan harus konsisten.
9. Jangan melakukan destructive migration atau menghapus data existing. Buat migration yang aman, reversible jika memungkinkan, dan pertahankan kompatibilitas data.
10. Jangan mengarang hasil pengujian. Jalankan test dan laporkan hasil sebenarnya.
11. Jangan berhenti setelah membuat UI. Implementasikan alur backend, database, permission, validasi, dan integrasinya.
12. Jika menemukan requirement ambigu, catat sebagai asumsi atau pertanyaan. Jangan membuat keputusan bisnis yang tidak dapat dibatalkan secara diam-diam.

## 1. Tujuan Pengembangan

Implementasikan empat area utama:

- Penyederhanaan absensi pegawai: hanya menggunakan latitude dan longitude, tanpa swafoto.
- Pemesanan manual di admin panel dengan pemilihan pelanggan, paket, spesifikasi produk, dan kalkulasi harga otomatis.
- Workflow produksi berjenjang dari input pesanan sampai pengiriman atau pickup, dengan verifikasi berdasarkan jabatan dan tanggung jawab.
- RBAC granular serta akses Full Access untuk karyawan terpilih.

## 2. Fase 0 — Audit dan Perencanaan

Sebelum coding:

- Petakan struktur folder dan entry point aplikasi.
- Identifikasi modul absensi, pegawai, pelanggan, pesanan, produk, produksi, pembayaran, autentikasi, role, dan permission yang sudah tersedia.
- Periksa skema tabel, relasi, index, foreign key, dan data existing.
- Identifikasi seluruh endpoint/API, middleware, service, model, controller, dan komponen UI terkait.
- Periksa pola penamaan, validasi, error handling, logging, dan testing.
- Identifikasi integrasi eksternal yang terdampak.
- Buat daftar file yang akan dibuat/diubah dan rencana migration.

**Deliverable fase 0:**

1. Ringkasan arsitektur existing.
2. Pemetaan modul dan tabel yang terdampak.
3. Analisis dampak dan risiko regresi.
4. Rencana implementasi per fase.
5. Daftar asumsi dan requirement yang perlu dikonfirmasi.

Jangan melakukan refactor besar yang tidak diperlukan untuk task ini.

## 3. Modul A — Revisi Absensi Pegawai

### 3.1 Perubahan UI dan fungsi

- Hapus komponen swafoto/selfie dari halaman absensi.
- Hapus pemanggilan kamera dan permission kamera yang hanya digunakan untuk swafoto.
- Hapus validasi foto dari proses absensi apabila tidak dipakai fitur lain.
- Jangan meminta izin kamera saat halaman absensi dibuka.
- Pertahankan desain dan pengalaman penggunaan halaman absensi existing sejauh memungkinkan.

### 3.2 Data absensi

Data minimal yang dicatat:

- Employee/user ID dari sesi login, bukan input bebas.
- Latitude.
- Longitude.
- Waktu absensi dari server.
- Jenis absensi, misalnya masuk atau pulang, mengikuti sistem existing.
- Status validasi lokasi.
- Metadata lain yang memang sudah digunakan sistem.

Jangan mempercayai timestamp atau identitas yang dikirim client tanpa validasi server.

### 3.3 Validasi lokasi

- Minta izin akses lokasi perangkat.
- Ambil latitude dan longitude.
- Validasi format dan rentang koordinat.
- Pertahankan aturan radius lokasi kerja yang sudah berlaku.
- Jika GPS tidak tersedia atau izin ditolak, tampilkan pesan yang jelas dan jangan membuat absensi palsu.
- Simpan koordinat yang diterima dan hasil validasi.
- Jangan menganggap koordinat client sebagai bukti lokasi yang sepenuhnya tidak dapat dimanipulasi. Pertahankan mekanisme mitigasi spoofing yang sudah tersedia jika ada.

### 3.4 Riwayat dan admin

- Admin dapat melihat koordinat dan status validasi lokasi.
- Tampilkan waktu, pegawai, jenis absensi, dan informasi lokasi.
- Jika aplikasi sudah memiliki peta atau tautan peta, gunakan pola existing.
- Data foto absensi lama tidak boleh dihapus dalam migration ini. Hentikan penggunaan foto untuk absensi baru kecuali ada ketergantungan fitur lain yang sudah diaudit.

### 3.5 Acceptance criteria

- Tidak ada tombol atau proses swafoto pada absensi.
- Tidak ada permission kamera yang diminta oleh halaman absensi.
- Absensi berhasil menyimpan latitude dan longitude yang valid.
- Validasi radius lokasi tetap berjalan.
- Identitas pegawai berasal dari autentikasi.
- Riwayat absensi dapat dibuka admin.
- Penolakan izin GPS dan kegagalan GPS ditangani dengan aman.

## 4. Modul B — Pemesanan Manual Admin

### 4.1 Data pelanggan

Pada form pemesanan:

- Sediakan pencarian/autocomplete pelanggan existing.
- Admin dapat memilih pelanggan yang sudah terdaftar.
- Admin dapat membuat pelanggan baru tanpa meninggalkan form pesanan.
- Validasi data pelanggan agar tidak terjadi duplikasi yang tidak disengaja.
- Gunakan ID pelanggan sebagai relasi pesanan, bukan hanya menyimpan nama bebas.
- Simpan snapshot nama dan informasi pelanggan pada pesanan jika diperlukan untuk menjaga histori dokumen ketika data pelanggan berubah.

Field pelanggan mengikuti struktur data existing. Jangan menambah field pribadi yang tidak dibutuhkan.

### 4.2 Pilihan paket dan harga dasar

Semua harga di bawah adalah harga dasar per pcs dalam Rupiah.

#### Paket Silver

| Jenis print | Harga dasar |
| ----------- | ----------: |
| Half Print  |   Rp130.000 |
| Full Print  |   Rp150.000 |

Pilihan bahan:

**Tipe A**

- Milano
- Benzema
- Pique

Tambahan harga Tipe A: Rp0/pcs.

**Tipe B**

- Emboss Topo
- Emboss Straw
- Emboss Timnas
- Airwalk
- Dron Nidle

Tambahan harga Tipe B: Rp10.000/pcs.

Tambahan logo:

- Logo bordir: Rp10.000/pcs.

#### Paket Gold

| Jenis print | Harga dasar |
| ----------- | ----------: |
| Half Print  |   Rp175.000 |
| Full Print  |   Rp200.000 |

Pilihan bahan sama seperti Silver.

Tambahan bahan:

- Tipe A: Rp0/pcs.
- Tipe B: Rp10.000/pcs.

Tambahan logo:

- Logo rubber: Rp25.000/pcs.

Pilihan tipe kerah:

- Wangky bahan: +Rp10.000/pcs.
- Wangky rib: +Rp15.000/pcs.
- Wangky rajut: +Rp20.000/pcs.

Tambahan kancing:

- Kancing: +Rp5.000/pcs.
- Berlaku untuk semua pilihan kerah Gold.

### 4.3 Aturan konfigurasi produk

- Paket menentukan opsi yang tersedia.
- Silver menyediakan opsi logo bordir.
- Gold menyediakan opsi logo rubber.
- Opsi bahan Tipe A dan Tipe B berlaku pada kedua paket.
- Opsi kerah dan kancing merupakan konfigurasi Gold berdasarkan requirement saat ini.
- Jenis print Half Print atau Full Print dipilih pada setiap item/varian pesanan.
- Validasi backend wajib menolak kombinasi yang tidak diperbolehkan.
- Jangan menghitung biaya tambahan dua kali.
- Semua harga harus dapat dikelola melalui konfigurasi database/admin, bukan hardcode tersebar di frontend dan backend.
- Perubahan harga di masa depan tidak boleh mengubah harga historis pesanan yang sudah dibuat.

**Catatan yang perlu dikonfirmasi sebelum dianggap final:**

1. Apakah opsi kerah dan kancing Gold berlaku untuk Half Print maupun Full Print? Default implementasi: berlaku untuk keduanya.
2. Apakah satu pesanan dapat berisi beberapa kombinasi paket, bahan, logo, kerah, ukuran, dan jenis print? Rekomendasi: ya, gunakan item/varian pesanan.
3. Apakah logo bordir Silver dan logo rubber Gold saling eksklusif? Default: satu pilihan logo per item.
4. Apakah biaya bordir/sablon pada tahap pola sudah termasuk harga paket? Default: belum ada biaya tambahan karena belum ditentukan.

### 4.4 Detail item pesanan

Dukung jumlah per ukuran, minimal mengikuti ukuran yang digunakan bisnis, misalnya:

- S
- M
- L
- XL
- XXL
- Ukuran khusus jika sistem bisnis membutuhkannya.

Satu pesanan dapat memiliki beberapa baris item/varian. Setiap baris menyimpan konfigurasi produk dan kuantitasnya.

Field yang disarankan:

- Paket.
- Jenis print.
- Tipe bahan.
- Nama bahan.
- Jenis logo.
- Tipe kerah (jika Gold).
- Tambahan kancing (jika Gold).
- Rincian ukuran dan kuantitas.
- Jumlah pcs.
- Harga dasar per pcs.
- Rincian biaya tambahan per pcs.
- Harga akhir per pcs.
- Subtotal baris.
- Catatan spesifikasi.

### 4.5 Kalkulasi harga

Rumus:

`Harga per pcs = Harga dasar + Tambahan bahan + Tambahan logo + Tambahan kerah + Tambahan kancing`

`Subtotal item = Harga per pcs × Jumlah pcs`

`Total pesanan = Jumlah seluruh subtotal item - Diskon + Biaya tambahan`

`Sisa pembayaran = Total pesanan - Total pembayaran yang sudah diterima`

Contoh validasi:

- Gold Full Print: Rp200.000.
- Tipe B: Rp10.000.
- Logo rubber: Rp25.000.
- Wangky rajut: Rp20.000.
- Kancing: Rp5.000.
- Harga per pcs: Rp260.000.
- Jumlah: 20 pcs.
- Subtotal: Rp5.200.000.

Kalkulasi harus dilakukan ulang di backend. Nilai total dari frontend hanya untuk tampilan dan tidak boleh menjadi sumber kebenaran transaksi.

### 4.6 Pembayaran dan informasi tambahan

Sediakan jika belum tersedia:

- Diskon.
- Biaya tambahan.
- DP/pembayaran awal.
- Pembayaran berikutnya.
- Sisa pembayaran otomatis.
- Metode pembayaran.
- Tanggal pembayaran.
- Catatan pembayaran.
- Catatan pesanan.

Jangan mengubah status lunas hanya berdasarkan nilai yang dikirim client. Hitung dari catatan pembayaran tervalidasi.

### 4.7 Snapshot harga dan konfigurasi

Ketika pesanan disimpan:

- Simpan harga dasar dan seluruh biaya tambahan sebagai snapshot pada item pesanan.
- Simpan nama paket/bahan/opsi yang dipilih sebagai snapshot bila dibutuhkan.
- Perubahan master harga tidak boleh mengubah pesanan lama.
- Catat user yang membuat dan mengubah pesanan.
- Gunakan transaksi database ketika menyimpan pesanan beserta item dan ukuran.

### 4.8 Acceptance criteria

- Admin dapat memilih pelanggan existing.
- Admin dapat menambah pelanggan baru dari form pesanan.
- Seluruh pilihan Silver dan Gold tampil sesuai aturan.
- Harga per pcs dan subtotal dihitung benar.
- Perubahan harga master tidak mengubah pesanan lama.
- Jumlah ukuran konsisten dengan total pcs.
- Backend menolak konfigurasi tidak valid.
- DP, pembayaran, diskon, biaya tambahan, dan sisa pembayaran konsisten.

## 5. Modul C — Workflow Produksi

### 5.1 Urutan tahapan

Implementasikan urutan workflow berikut:

1. Input Pesanan.
2. Desain.
3. Layouting dan Verifikasi Data.
4. Print Sublime.
5. Press.
6. Pola.
7. Jahit.
8. Finishing dan QC.
9. Pengiriman atau Pickup.

Tahapan harus dapat dikonfigurasi jika arsitektur existing memungkinkan, tetapi urutan default di atas wajib diterapkan.

### 5.2 Detail tiap tahap

| Tahap                       | Penanggung jawab awal | Hasil/keluaran                      |
| --------------------------- | --------------------- | ----------------------------------- |
| Input Pesanan               | Admin Pesanan/Sales   | Pesanan dan spesifikasi tersimpan   |
| Desain                      | Desainer              | File desain dan status persetujuan  |
| Layouting & Verifikasi Data | Tim Layout            | Layout final dan data terverifikasi |
| Print Sublime               | Operator Print        | Hasil cetak                         |
| Press                       | Operator Press        | Bahan hasil press                   |
| Pola                        | Tim Pola              | Bahan terpotong                     |
| Jahit                       | Tim Jahit             | Produk terjahit                     |
| Finishing & QC              | Finishing/QC          | Produk lolos pemeriksaan            |
| Pengiriman/Pickup           | Admin Pengiriman      | Pesanan diserahkan kepada pelanggan |

Nama role di atas adalah role awal dan harus dapat dipetakan ke role/pegawai existing.

### 5.3 Tahap Pola

Pada tahap Pola, sediakan pilihan proses:

- Bordir.
- Sablon.

Simpan pilihan tersebut pada item/tahap produksi yang relevan. Jangan menganggap bordir dan sablon sebagai dua tahap berurutan kecuali proses bisnis kemudian mengharuskannya.

### 5.4 Status tahap

Setiap tahap mendukung status:

- Menunggu.
- Diproses.
- Menunggu Verifikasi.
- Disetujui.
- Revisi.
- Dibatalkan (hanya jika diizinkan dan tercatat).

Definisi alur:

1. Tahap dibuat dengan status Menunggu.
2. Pegawai berwenang mengambil atau menerima penugasan.
3. Pegawai memulai pengerjaan, status menjadi Diproses.
4. Pegawai mengisi hasil, catatan, dan bukti bila diperlukan.
5. Pegawai mengirim hasil untuk verifikasi.
6. Status menjadi Menunggu Verifikasi.
7. Verifier menyetujui atau mengembalikan untuk Revisi.
8. Jika disetujui, tahap berikutnya dibuka.
9. Jika revisi, tahap terkait dikembalikan ke pelaksana dengan catatan.

### 5.5 Aturan verifikasi

- Pelaksana dan verifier harus tercatat secara terpisah.
- Verifikasi hanya dapat dilakukan user yang memiliki permission sesuai tahap.
- User tidak boleh memverifikasi pekerjaannya sendiri secara default.
- Pengecualian harus menggunakan permission khusus dan tercatat di audit log.
- Tahap berikutnya tidak boleh dimulai sebelum tahap sebelumnya disetujui.
- Override hanya dapat dilakukan role yang berwenang dan wajib menyertakan alasan.
- Perubahan status harus dilakukan di backend dengan validasi transisi status.
- Hindari dua pegawai memproses/verifikasi perubahan yang sama secara bersamaan tanpa kontrol concurrency.

### 5.6 Data setiap tahap

Simpan:

- Order ID.
- Stage ID.
- Status.
- Assigned employee/user.
- Pelaksana.
- Verifier.
- Waktu mulai.
- Waktu submit.
- Waktu verifikasi.
- Catatan pengerjaan.
- Catatan revisi/penolakan.
- Referensi bukti file jika ada.
- Riwayat perubahan.

### 5.7 Pengiriman atau pickup

Setelah Finishing/QC disetujui, sediakan dua opsi:

**Kirim**

- Alamat tujuan.
- Nama penerima.
- Nomor kontak penerima jika dibutuhkan.
- Jasa/kurir atau petugas pengantar jika relevan.
- Tanggal pengiriman.
- Nomor resi jika ada.
- Status pengiriman.
- Bukti serah terima jika ada.

**Pickup**

- Nama pengambil.
- Waktu pickup.
- Petugas yang menyerahkan.
- Bukti serah terima jika ada.

Status pesanan baru dinyatakan selesai setelah proses serah terima tercatat.

### 5.8 Monitoring

Sediakan tampilan monitoring yang memungkinkan admin melihat:

- Daftar seluruh pesanan aktif.
- Tahap produksi saat ini.
- Status setiap tahap.
- Pegawai penanggung jawab.
- Tahap yang tertunda.
- Tahap yang menunggu verifikasi.
- Pesanan yang direvisi.
- Riwayat perjalanan pesanan.
- Tanggal masuk dan target selesai jika tersedia.

### 5.9 Acceptance criteria

- Workflow berjalan sesuai urutan.
- Tahap berikutnya terkunci sampai tahap sebelumnya disetujui.
- Penugasan mengikuti role/permission.
- Pelaksana dapat submit hasil.
- Verifier dapat menyetujui atau mengembalikan revisi.
- Riwayat aktivitas lengkap.
- Opsi Pola Bordir/Sablon tersimpan.
- Pengiriman dan pickup memiliki data serah terima.
- Override hanya dapat dilakukan oleh user berizin dan tercatat.

## 6. Modul D — RBAC dan Full Access

### 6.1 Role awal

Sediakan role awal berikut, dengan penyesuaian terhadap struktur role existing:

- Super Admin.
- Admin Pesanan.
- Desainer.
- Layouting.
- Operator Print.
- Operator Press.
- Tim Pola.
- Tim Jahit.
- QC/Finishing.
- Admin Pengiriman.
- Pegawai.

Role harus dapat ditambah, diubah, dan dinonaktifkan oleh pihak yang berwenang.

### 6.2 Permission granular

Permission minimal:

- `view`
- `create`
- `edit`
- `delete`
- `assign`
- `submit`
- `verify`
- `approve`
- `reject`
- `override`
- `export`
- `manage`

Permission harus dibatasi berdasarkan modul/resource, misalnya:

- attendance
- customers
- orders
- order_items
- pricing
- production_design
- production_layout
- production_print
- production_press
- production_pattern
- production_sewing
- production_qc
- delivery
- employees
- roles
- permissions
- audit_logs
- reports

Contoh format permission dapat mengikuti konvensi existing, misalnya `orders.create` atau `production.layout.verify`.

### 6.3 Full Access untuk karyawan terpilih

Tambahkan pengaturan Full Access pada manajemen pengguna.

Kebutuhan:

- Super Admin dapat mengaktifkan atau mencabut Full Access pada karyawan terpilih.
- Full Access memberikan akses seluruh modul operasional.
- Full Access tidak otomatis memberikan hak mengelola Super Admin, mengubah konfigurasi keamanan tertinggi, atau memberikan Full Access kepada orang lain.
- Perubahan Full Access harus tercatat pada audit log.
- Terapkan pemeriksaan permission di backend/API dan frontend.
- Tampilkan status Full Access secara jelas pada profil/manajemen pengguna.

### 6.4 Prinsip keamanan RBAC

- Default deny: akses ditolak jika permission tidak diberikan.
- Jangan mengandalkan role yang dikirim dari client.
- Ambil identitas dan permission dari sesi/token yang tervalidasi.
- Cegah privilege escalation.
- Batasi pengelolaan role dan permission kepada pihak yang berwenang.
- Perubahan role/permission harus tercatat.
- Jika user memiliki beberapa role, aturan penggabungan permission harus konsisten dan terdokumentasi.
- Pastikan pencabutan akses berlaku pada request berikutnya atau melalui mekanisme invalidasi cache/session yang tersedia.

### 6.5 Acceptance criteria

- Menu dan aksi tampil sesuai permission.
- Endpoint menolak akses tanpa permission meskipun dipanggil langsung.
- Super Admin dapat mengelola role dan permission.
- Full Access dapat diberikan dan dicabut.
- Full Access tidak dapat mengambil alih kewenangan keamanan tertinggi.
- Perubahan akses tercatat di audit log.

## 7. Audit Log

Buat atau perluas audit log untuk merekam aktivitas penting:

- Pembuatan dan perubahan pelanggan.
- Pembuatan dan perubahan pesanan.
- Perubahan spesifikasi item.
- Perubahan harga atau diskon.
- Perubahan pembayaran.
- Perubahan status workflow.
- Submit, approve, reject, revisi, dan override.
- Penugasan pegawai.
- Perubahan role dan permission.
- Pemberian atau pencabutan Full Access.
- Perubahan data pengiriman/pickup.

Informasi minimal:

- Actor user ID.
- Action.
- Resource/entity type.
- Resource/entity ID.
- Timestamp server.
- Nilai sebelum dan sesudah jika relevan.
- Alasan/catatan jika diwajibkan.
- Request/correlation ID jika tersedia.

Audit log harus terlindungi dari perubahan oleh pengguna operasional biasa.

## 8. Rekomendasi Struktur Data

Jangan langsung membuat tabel baru sebelum memeriksa tabel existing. Sesuaikan dengan arsitektur dan normalisasi database saat ini.

Entitas yang mungkin diperlukan:

- `customers`
- `orders`
- `order_items`
- `order_item_sizes`
- `product_packages`
- `product_options`
- `product_option_prices`
- `order_payments`
- `production_stages`
- `production_stage_assignments`
- `production_stage_logs`
- `production_stage_approvals`
- `delivery_records`
- `roles`
- `permissions`
- `user_roles`
- `role_permissions`
- `user_permissions` (jika dibutuhkan untuk override individual)
- `audit_logs`

Prinsip:

- Gunakan foreign key dan index yang sesuai.
- Gunakan tipe decimal untuk nilai uang, bukan floating point.
- Simpan harga snapshot di item pesanan.
- Simpan histori perubahan status, jangan hanya menimpa satu kolom status.
- Gunakan transaksi untuk operasi multi-tabel.
- Tambahkan unique constraint yang memang sesuai aturan bisnis.
- Hindari duplikasi data yang tidak diperlukan.
- Pertahankan data lama dan sediakan default/backfill yang aman.

## 9. UI/UX

- Pertahankan design system existing.
- Buat form pemesanan mudah dipahami dan tidak menampilkan opsi yang tidak relevan.
- Tampilkan kalkulasi harga secara transparan per komponen.
- Tampilkan progress workflow sebagai timeline atau stepper.
- Bedakan status dengan label yang konsisten.
- Sediakan filter berdasarkan status, tahap, tanggal, dan penanggung jawab.
- Tampilkan catatan revisi dan verifikasi secara jelas.
- Sediakan tampilan responsif untuk desktop dan perangkat mobile.
- Berikan loading, empty state, success state, dan error state.
- Hindari perubahan visual besar di luar kebutuhan task.

## 10. Pengujian Wajib

### 10.1 Absensi

- Absensi tanpa kamera.
- GPS berhasil.
- GPS ditolak.
- Koordinat tidak valid.
- Di dalam radius.
- Di luar radius.
- Identitas user tidak dapat dipalsukan dari client.

### 10.2 Harga

Uji minimal:

1. Silver Half Print + Tipe A.
2. Silver Half Print + Tipe B.
3. Silver Full Print + Tipe A + bordir.
4. Silver Full Print + Tipe B + bordir.
5. Gold Half Print + Tipe A.
6. Gold Full Print + Tipe B + rubber.
7. Gold dengan masing-masing pilihan kerah.
8. Gold dengan tambahan kancing.
9. Gold dengan Tipe B + rubber + kerah + kancing.
10. Pesanan multi-item dengan ukuran berbeda.
11. Diskon dan biaya tambahan.
12. DP dan beberapa kali pembayaran.
13. Perubahan master harga setelah pesanan dibuat.

Pastikan hasil sesuai rumus dan tidak terjadi pembulatan yang tidak diinginkan.

### 10.3 Workflow

- Transisi normal dari tahap pertama sampai selesai.
- Tahap berikutnya tidak dapat dimulai sebelum approval.
- User tanpa role tidak dapat mengambil tugas.
- User tanpa permission tidak dapat submit atau verify.
- Penolakan dan revisi.
- Larangan self-approval.
- Override dengan alasan.
- Dua user melakukan aksi bersamaan.
- Pengiriman.
- Pickup.

### 10.4 RBAC

- Akses sesuai role.
- Direct API access tanpa permission.
- Full Access diberikan.
- Full Access dicabut.
- Privilege escalation.
- Pengelolaan role dan permission.
- Audit log perubahan akses.

### 10.5 Regresi

- Jalankan seluruh test existing yang relevan.
- Pastikan modul yang tidak masuk ruang lingkup tetap berjalan.
- Periksa log error dan query database.
- Uji pada lingkungan development/staging sebelum production.

## 11. Urutan Implementasi

Kerjakan secara bertahap:

### Tahap 1 — Audit

- Audit arsitektur dan source code.
- Petakan database dan dependensi.
- Laporkan rencana perubahan.

### Tahap 2 — Database dan fondasi

- Buat migration aman.
- Siapkan master konfigurasi paket dan harga.
- Siapkan permission dan workflow foundation.

### Tahap 3 — Absensi

- Hapus alur swafoto.
- Implementasikan GPS-only.
- Uji validasi dan riwayat.

### Tahap 4 — Pemesanan

- Pelanggan existing/new.
- Form item dan spesifikasi.
- Master paket dan harga.
- Kalkulasi backend.
- Pembayaran dan snapshot harga.

### Tahap 5 — Workflow produksi

- Tahapan produksi.
- Penugasan.
- Submit dan verifikasi.
- Revisi dan audit trail.
- Pengiriman/pickup.

### Tahap 6 — RBAC

- Role dan permission granular.
- Full Access.
- Proteksi endpoint dan UI.
- Audit perubahan akses.

### Tahap 7 — Integrasi dan pengujian

- Integrasi seluruh modul.
- Pengujian fungsional, keamanan, dan regresi.
- Perbaikan bug.

Urutan dapat disesuaikan berdasarkan dependensi teknis, tetapi jangan melewati audit dan pengujian.

## 12. Definition of Done

Task hanya boleh dinyatakan selesai jika:

- Seluruh requirement yang disepakati sudah diimplementasikan.
- Database migration berhasil dan data existing aman.
- Tidak ada harga transaksi yang hanya divalidasi di frontend.
- Workflow dan verifikasi berjalan di backend.
- RBAC diterapkan pada seluruh endpoint terkait.
- Full Access bekerja sesuai batas kewenangannya.
- Audit log merekam aktivitas kritis.
- Test relevan berhasil dijalankan.
- Tidak ada error kritis yang belum ditangani.
- Dokumentasi perubahan tersedia.

## 13. Laporan Akhir Agent

Setelah pekerjaan selesai, berikan laporan:

1. Ringkasan perubahan.
2. Fitur yang selesai dan yang belum.
3. Daftar file baru dan file yang diubah.
4. Migration dan perubahan database.
5. Endpoint/API yang ditambah atau diubah.
6. Permission dan role yang tersedia.
7. Hasil test beserta jumlah pass/fail.
8. Risiko, asumsi, dan keputusan yang masih perlu persetujuan.
9. Instruksi deployment dan rollback.
10. Screenshot atau bukti UI untuk halaman yang berubah jika lingkungan mendukung.

**Instruksi penutup:** Kerjakan berdasarkan source code aktual. Jangan mengklaim implementasi berhasil hanya karena file sudah dibuat. Prioritaskan integritas data, keamanan akses, konsistensi harga, dan ketertelusuran proses produksi.
