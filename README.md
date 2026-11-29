Concert Eventify adalah platform pemesanan tiket konser berbasis web yang memudahkan pengguna untuk mencari acara konser, memilih kursi secara interaktif, dan memesan tiket dari jarak jauh dengan cepat dan praktis.

Fitur Utama:
1. Pengguna (User):
a. Pencarian & Eksplorasi Konser: Melihat daftar konser terbaru dan memfilter acara berdasarkan nama atau genre musik.
b. Pemilihan Kursi Interaktif: Memilih posisi kursi secara langsung melalui peta kursi (seat map) beserta ringkasan biaya secara real-time.
c. Pemesanan & Pembayaran Jarak Jauh: Melakukan transaksi pemesanan tiket dan mengelola profil maupun tiket yang sudah dibeli.

2. Administrator:
a. Manajemen Konser & Genre: Menambah, menghapus, dan mengatur status aktif/nonaktif acara konser serta kategori genre.
b. Generator Kursi Otomatis: Membuat denah dan ketersediaan kursi konser secara otomatis.
c. Pemindai Tiket (Ticket Scanner): Memvalidasi tiket pengguna di lokasi acara menggunakan fitur pemindaian.
d. Monitoring Pemesanan: Memantau seluruh riwayat transaksi dan status pemesanan tiket.

---

Teknologi (Tech Stack)

1. Backend: PHP (Native PHP dengan pemisahan logika proses dan tampilan)
2. Frontend: HTML, CSS, JavaScript (Vanilla JS untuk interaksi peta kursi, hitung mundur acara, dan pemindaian)
3. Database: MySQL (dikonfigurasi melalui `config/database.php`)
4. Web Server: kami menggunakan Laragon

---

Arsitektur Proyek

Proyek ini menggunakan pola arsitektur modular yang memisahkan antara tampilan (pages), komponen UI (components), logika pemrosesan (actions), fungsi pembantu (helpers), dan hak akses (middleware):

text
eventifyy/
├── actions/         : Logika pemrosesan form & transaksi (admin, auth, user)
├── assets/          : File statis (gambar banner/slider, ikon, skrip JavaScript)
├── components/      : Komponen antarmuka yang dapat digunakan ulang (header, footer, sidebar)
├── config/          : Konfigurasi koneksi database (database.php)
├── helpers/         : Fungsi pembantu untuk merender elemen UI & format data
├── middleware/      : Pengecekan sesi login dan hak akses (admin & user)
├── pages/           : Halaman utama antarmuka pengguna dan dasbor admin
├── index.php        : Halaman beranda utama aplikasi
└── READme.text      : Halaman penjelasan seluruh projek


---

Instalasi
Ikuti langkah-langkah berikut untuk menjalankan proyek ini di perangkat Anda:

1. Clone Repositori
   bash
   git clone https://github.com
2. Pindahkan ke Direktori Web Server
   Pindahkan folder 'eventifyy' ke dalam direktori server lokal Anda (misalnya 'C:\laragon\www\' jika menggunakan Laragon).
3. Konfigurasi Database
   Buka phpMyAdmin dan buat database baru atau bisa import dari database kami yang terlampir dalam assigment (harus punya database sendiri lalu diselect) (misalnya: 'db_eventify').
   Impor file '.sql' database proyek Anda ke dalam database tersebut.
   Buka file 'config/database.php' dan sesuaikan nama host, username, password, serta nama database Anda.
4. Jalankan Server
   Aktifkan modul MySQL melalui panel kontrol Laragon.

---

Penggunaan
Akses Halaman Pengguna:
  Buka browser dan kunjungi 'http://localhost/eventifyy/' untuk mulai mencari konser, mendaftar akun, memilih kursi, dan memesan tiket.
Akses Halaman Admin(sebagai admin):
  Kunjungi 'http://localhost/eventifyy/pages/admin/loginpage_admin.php' untuk masuk ke dasbor administrator, mengelola jadwal konser, dan memindai tiket.

---

Kontribusi
Kontribusi sangat terbuka untuk pengembangan fitur lebih lanjut:

1. Fork repositori ini.
2. Buat branch fitur baru ('git checkout -b fitur-baru').
3. Commit perubahan Anda ('git commit -m "Menambahkan fitur baru"').
4. Push ke branch ('git push origin fitur-baru').
5. Buat Pull Request.

---

Lisensi
Proyek ini dilisensikan di bawah MIT License — bebas digunakan, dimodifikasi, dan didistribusikan untuk keperluan pembelajaran maupun pengembangan lebih lanjut.
