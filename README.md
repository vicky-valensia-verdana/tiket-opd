# Tiket Pengaduan OPD

Aplikasi Laravel untuk membuat, memantau, dan memproses tiket pengaduan antar-OPD. Aplikasi menggunakan Blade, CSS lokal, sesi Laravel, dan PostgreSQL. Tidak memerlukan koneksi internet untuk dijalankan setelah dependensi tersedia.

## 1. Menjalankan aplikasi

1. Buka Laragon dan pastikan layanan PostgreSQL berjalan.
2. Pastikan `.env` menunjuk ke database PostgreSQL `tiket_pengaduan_opd`.
3. Dari PowerShell, jalankan:

   ```powershell
   cd C:\laragon\www\tiket-opd
   php artisan migrate
   php artisan db:seed
   php artisan serve --host=127.0.0.1 --port=8000
   ```

`migrate` hanya menjalankan migrasi yang belum diterapkan. Seeder memakai `updateOrCreate` untuk data contoh. Jangan gunakan `migrate:fresh` pada database yang berisi data yang ingin dipertahankan.

## 2. Alamat aplikasi

- Aplikasi lokal: <http://localhost:8000>
- Halaman login: <http://localhost:8000/login>
- Dashboard operator: <http://localhost:8000/operator/dashboard>

## 3. API rekap

- Metode dan alamat: `GET http://localhost:8000/api/rekap`
- Endpoint membutuhkan sesi login **operator** yang sama dengan sesi web.
- Permintaan tanpa login menerima HTTP `401`; sesi dengan role selain operator menerima HTTP `403`.
- Respons berisi seluruh OPD, termasuk OPD tanpa tiket. Nilai `baru`, `diproses`, `selesai`, dan `total` dikirim sebagai integer.

## 4. Database

- DBMS: PostgreSQL
- Nama database: `tiket_pengaduan_opd`
- Pengaturan koneksi berada di `.env` (`DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, dan `DB_DATABASE`).

## 5. Login operator

Gunakan akun seed lokal berikut:

| Peran | Email | Password lokal |
|---|---|---|
| Operator | `operator@tiket-opd.test` | `abc12345` |

Setelah login, operator diarahkan ke dashboard. Akun dan password ini hanya untuk pengembangan/pengujian lokal, bukan untuk produksi.

## 6. Login akun OPD

Semua akun OPD seed menggunakan password lokal `abc12345`.

| OPD | Email |
|---|---|
| Sekretariat Daerah | `sekretariat@tiket-opd.test` |
| Dinas Pendidikan | `pendidikan@tiket-opd.test` |
| Dinas Kesehatan | `kesehatan@tiket-opd.test` |

Akun OPD hanya melihat tiket milik OPD yang terhubung ke akunnya.

## 7. Membuat, memproses, dan menyelesaikan tiket

1. Login sebagai akun OPD, lalu pilih **Tambah Tiket**.
2. Isi judul dan uraian. OPD pelapor diambil dari akun yang sedang login; kode tiket dibuat server dan status awal selalu `Baru`.
3. Login sebagai operator dan buka dashboard atau daftar tiket untuk melihat tiket dari semua OPD.
4. Operator dapat mengubah status dari daftar tiket, dashboard, atau halaman detail. Urutan statusnya adalah:

   ```text
   Baru -> Diproses -> Selesai
   ```

   Operator dapat maju atau mundur satu tahap; status tidak dapat melompati tahap.

Operator juga dapat membuat tiket dan memilih OPD pelapor dari daftar OPD terdaftar.

## 8. Tabel rekap

Login sebagai operator dan buka Dashboard Operator. Dashboard menampilkan statistik keseluruhan, rekap `Baru`/`Diproses`/`Selesai`/`Total` untuk tiap OPD, serta daftar tiket dengan filter status. OPD yang belum memiliki tiket tetap ditampilkan dengan angka nol.

## 9. Menguji API

Cara termudah adalah login sebagai operator di browser, lalu buka `http://localhost:8000/api/rekap` pada browser yang sama. Alternatif PowerShell berikut mempertahankan cookie sesi dan mengambil token CSRF dari halaman login:

```powershell
$base = 'http://localhost:8000'
$session = New-Object Microsoft.PowerShell.Commands.WebRequestSession

$loginPage = Invoke-WebRequest -Uri "$base/login" -WebSession $session -UseBasicParsing
$tokenMatch = [regex]::Match($loginPage.Content, 'name="csrf-token"\s+content="([^"]+)"')
$csrf = $tokenMatch.Groups[1].Value

$null = Invoke-WebRequest -Uri "$base/login" -Method Post -WebSession $session -UseBasicParsing -Body @{
    _token = $csrf
    email = 'operator@tiket-opd.test'
    password = 'TiketOpd-Lokal-2026!'
}

$response = Invoke-WebRequest -Uri "$base/api/rekap" -WebSession $session -UseBasicParsing
$response.StatusCode
$response.Content
```

Respons yang diharapkan berstatus `200` dan berbentuk array JSON seperti:

```json
[
  {
    "opd": "Sekretariat Daerah",
    "baru": 1,
    "diproses": 1,
    "selesai": 0,
    "total": 2
  },
  {
    "opd": "Dinas Pendidikan",
    "baru": 1,
    "diproses": 0,
    "selesai": 0,
    "total": 1
  },
  {
    "opd": "Dinas Kesehatan",
    "baru": 0,
    "diproses": 0,
    "selesai": 0,
    "total": 0
  }
]
```

Angka akan berubah mengikuti data PostgreSQL terbaru. Untuk memeriksa respons anonim, jalankan `curl.exe -i http://localhost:8000/api/rekap`; hasilnya HTTP `401`.

Tes otomatis dapat dijalankan dengan:

```powershell
php artisan test
```

Suite pengujian memakai database SQLite sementara sesuai konfigurasi PHPUnit. Aplikasi yang dijalankan melalui Laragon tetap memakai PostgreSQL dari `.env`.

## 10. Menghentikan dan menjalankan kembali

- Untuk menghentikan server Laravel, tekan `Ctrl+C` pada terminal tempat `php artisan serve` berjalan.
- Untuk menjalankan lagi, pastikan PostgreSQL aktif lalu jalankan:

  ```powershell
  cd C:\laragon\www\tiket-opd
  php artisan serve --host=127.0.0.1 --port=8000
  ```

- PostgreSQL dikelola terpisah melalui Laragon. Menghentikan server Laravel tidak menghapus atau mereset database.

## Reset data contoh setelah pengujian khusus

Seeder tidak menghapus tiket tambahan secara otomatis. Jika tiket uji khusus `T-004` masih ada, hapus hanya tiket yang cocok dengan data uji tersebut, lalu jalankan seeder untuk memastikan `T-001` sampai `T-003` kembali sesuai fixture:

```powershell
cd C:\laragon\www\tiket-opd
php artisan tinker --execute="dump(App\Models\Ticket::query()->where('kode_tiket', 'T-004')->where('judul', 'Printer loket')->where('uraian', 'Printer mengalami gangguan saat digunakan')->where('status', 'Diproses')->delete());"
php artisan db:seed
```

Perintah delete bersyarat tersebut hanya menargetkan tiket uji khusus, tidak menghapus tabel atau source code. Jangan menggantinya dengan `migrate:fresh` untuk reset data contoh.
