# Employee CRUD (PHP + JSON, tanpa MySQL)

Sistem CRUD sederhana untuk data Employee, meniru tampilan pada gambar referensi
(header merah "Employee", tombol ADD EMPLOYEE, CLEAR FILTERING, search per kolom,
tombol aksi Edit/View/Delete berwarna hijau/biru/merah).

## Struktur File

```
employee_crud/
├── index.php                 # Halaman utama (tampilan/UI)
├── api.php                   # Endpoint AJAX (list, search, add, update, delete)
├── includes/
│   ├── config.php            # Konfigurasi path & konstanta
│   └── functions.php         # Fungsi-fungsi CRUD (baca/tulis JSON)
├── data/
│   └── employees.json        # "Database" JSON (tanpa MySQL)
├── assets/
│   ├── css/style.css         # Styling tampilan
│   └── js/app.js             # Logika AJAX & interaksi (modal, search, dll)
└── README.md
```

## Cara Menjalankan

1. Pastikan PHP terpasang (PHP 7.4+ atau 8.x, tanpa ekstensi tambahan yang diperlukan).
2. Pastikan folder `data/` dapat ditulis oleh web server (`chmod 755 data` atau lebih permisif jika perlu).
3. Jalankan server bawaan PHP dari dalam folder `employee_crud`:

   ```bash
   php -S localhost:8000
   ```

4. Buka browser ke `http://localhost:8000/`.

Atau taruh folder `employee_crud` ke dalam htdocs (XAMPP/Laragon) lalu akses
`http://localhost/employee_crud/`.

## Fitur

- **List Employee** — data dimuat otomatis via AJAX saat halaman terbuka.
- **Add Employee** — melalui modal, tanpa reload halaman.
- **Edit Employee** — klik ikon hijau (pensil) untuk membuka modal edit.
- **View Employee** — klik ikon biru (mata) untuk melihat detail.
- **Delete Employee** — klik ikon merah (tempat sampah), dengan modal konfirmasi.
- **Search per kolom** — isi kolom filter di bawah header tabel lalu tekan Enter
  atau klik tombol ungu (↻) di pojok kiri baris filter.
- **Search All** — kotak pencarian global di atas tabel, cocok di seluruh kolom.
- **Clear Filtering** — mengosongkan semua filter dan menampilkan seluruh data.

## Catatan Teknis

- Database berupa file `data/employees.json`, dibaca/ditulis dengan `file locking`
  (`flock`) agar aman dari race condition saat diakses bersamaan.
- ID employee baru dibuat otomatis (auto-increment dari ID tertinggi + 1).
- Validasi dasar: Name, Last Name, dan E-Mail wajib diisi; format email divalidasi
  dengan `filter_var(..., FILTER_VALIDATE_EMAIL)`.
- Whitelist kolom pencarian (`ALLOWED_COLUMNS` di `config.php`) untuk mencegah
  akses ke properti yang tidak diinginkan.
