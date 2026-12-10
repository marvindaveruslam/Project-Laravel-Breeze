# Hasil Bedah Project

Tanggal pemindaian: 10 Desember 2026

## Ringkasan

Aplikasi web untuk administrasi pesantren, terutama pengelolaan santri dan kegiatan akademik. Fitur yang tampak mencakup data santri, kelas, guru, wali kelas, jadwal pelajaran, kehadiran, penilaian per cawu, dan rapor.

README yang ada masih merupakan template bawaan Laravel. Ringkasan ini disusun dari route, controller, model, migration, dan struktur halaman yang tersedia di repository.

## Teknologi

- Backend: Laravel 12 dan PHP 8.2 atau lebih baru.
- Frontend: Vue 3, Inertia.js 2, dan Vite.
- Akses: autentikasi session Laravel dan middleware role.
- Spreadsheet: Laravel Excel untuk impor/ekspor.
- UI: halaman Vue berada di `resources/js/Pages`.

## Peran dan Akses

- **Admin/operator**: dashboard dan pengelolaan data utama, impor data, serta akses administratif.
- **Wali kelas**: melihat kelas yang menjadi tanggung jawabnya, data santri, kehadiran, dan nilai yang telah dikirim.
- **Guru**: melihat santri sesuai penugasan, mengisi nilai untuk kelas/mapel yang diajar, lalu mengirim nilai kepada wali kelas.

Semua pengguna masuk melalui satu halaman login. Setelah autentikasi, pengguna diarahkan ke `/role` untuk memilih salah satu peran yang memang dimiliki akun. Pilihan aktif disimpan di session dan dipakai untuk menentukan navigasi serta memeriksa akses. Peran wali kelas/guru juga dapat ditentukan dari relasi penugasan, bukan semata-mata nilai role di akun.

## Fitur dan Alur Utama

1. Pengelolaan santri, kelas, guru, wali kelas, tahun ajaran, dan mata pelajaran.
2. Impor data kelas, guru, serta santri dari Excel.
3. Pengelolaan penugasan dan jadwal guru per kelas.
4. Pencatatan kehadiran santri.
5. Input nilai harian dan ujian untuk cawu 1–3. Nilai guru berstatus draft sampai dikirim; nilai terkirim ditampilkan pada halaman wali kelas.
6. Halaman rapor, termasuk route rapor Banat.

## Struktur Kode

- `routes/web.php`: route aplikasi, portal login, dan pembatasan akses.
- `app/Http/Controllers`: logika dashboard, kelas, guru, santri, nilai, kehadiran, dan rapor.
- `app/Models`: entitas dan relasi database.
- `app/Http/Middleware`: pemeriksaan role dan akses wali kelas.
- `database/migrations`: definisi serta perubahan skema database.
- `database/seeders`: proses pengisian data awal.
- `app/Imports` dan `app/Exports`: proses spreadsheet.
- `resources/js/Pages/Dashboard`: halaman Vue untuk modul aplikasi.
- `tests`: pengujian aplikasi.

## Entitas Data Inti

- `users`: akun login dan role.
- `gurus`: profil guru, dapat dikaitkan dengan akun pengguna.
- `kelas`: kelas dan penunjukan wali kelas.
- `santris`: identitas dan data akademik santri.
- `kelas_guru`: hubungan guru-kelas beserta jadwal mengajar.
- `mapels` dan `guru_mapel`: master mata pelajaran dan mata pelajaran yang dikuasai guru.
- `tahun_ajarans`: periode akademik.
- `caturwulans`: cawu 1–3 yang menjadi bagian dari tahun ajaran.
- `kelas_caturwulan`: kelas pada satu cawu beserta wali kelas periode tersebut.
- `kelas_santri`: roster santri untuk satu kelas-caturwulan.
- `kelas_mapel`: offering mata pelajaran pada satu kelas-caturwulan.
- `kelas_mapel_guru`: guru dan jadwal yang ditugaskan ke offering.
- `nilais`: nilai yang terhubung ke `kelas_santri` dan `kelas_mapel`; kolom kelas/tahun/cawu/mapel lama masih dipertahankan sementara untuk kompatibilitas.
- `kehadiran_santris` dan `absensis`: pencatatan kehadiran.

Migration Desember 2026 memindahkan data dari tabel lama `students`, `grades`, dan `student_attendances` ke struktur santri, nilai, dan kehadiran yang baru, lalu menghapus tabel lama.

## Temuan dan Risiko

### Kolom penugasan mata pelajaran

Sudah diselaraskan pada kode: jadwal, impor, otorisasi guru, input nilai, dan pengiriman nilai menggunakan `mata_pelajaran_id` ke master `mapels`. Migration `2026_12_10_000001_add_mata_pelajaran_id_to_kelas_guru_table.php` menambahkan foreign key dan mengisi ID dari nama mapel pada kolom teks lama. Kolom teks dipertahankan untuk kompatibilitas data. Migration ini belum dijalankan pada database.

### Normalisasi akademik per caturwulan

Migration `2026_12_10_000002_normalize_academic_period_relations.php` menambahkan relasi tahun-caturwulan, kelas-periode, roster per periode, offering mapel, penugasan guru, dan foreign key nilai ke roster/offering. Data nilai lama di-backfill ke relasi baru. CRUD dan import santri menjaga roster untuk ketiga cawu; perubahan jadwal menyinkronkan offering tahun aktif, sedangkan pembuatan tahun ajaran menyiapkan periode dan offering seluruh kelas. Input nilai, rekap wali kelas, rapor, dan detail santri membaca relasi normalized.

Kolom legacy belum dihapus agar data lama tetap terbaca selama transisi. Migration dan backfill sudah diperiksa secara statis, tetapi belum dijalankan. Verifikasi data produksi serta pengujian database masih perlu dilakukan setelah database test dipastikan terisolasi.

### File migration tambahan berada di direktori data

`database/seeders/data/2026_12_07_052906_add_mata_pelajaran_to_kelas_guru_table.php` tidak berada di direktori migration standar Laravel, sehingga `artisan migrate` tidak memprosesnya sebagai migration. Kolom `mata_pelajaran` sudah dibuat oleh migration jadwal sebelumnya; menjalankan file tambahan secara manual setelahnya berpotensi menghasilkan error kolom duplikat. Migration baru menggunakan kolom `mata_pelajaran_id` dan tidak menjalankan ulang file tambahan tersebut.

### Sisa source modul siswa lama

Model dan controller seperti `Student`, `Grade`, `StudentAttendance`, serta `SiswaController` masih ada, sementara migration menghapus tabel lama. Route utama yang diperiksa mengarah ke modul santri. Pastikan source lama tidak lagi digunakan atau hapus setelah seluruh pemanggilannya diverifikasi.

### Dokumentasi belum disesuaikan

README masih menjelaskan Laravel secara umum, bukan instalasi maupun alur aplikasi pesantren. Dokumentasi proyek sebaiknya memuat konfigurasi, role, proses impor, dan alur akademik.

## Batas Pemindaian

Ini adalah tinjauan statis atas source code dan migration. Aplikasi dan database tidak diperiksa saat berjalan, dan pengujian tidak dijalankan. Karena beberapa test menggunakan `RefreshDatabase`, pengujian database perlu dijalankan hanya setelah konfigurasi database test dipastikan terisolasi.