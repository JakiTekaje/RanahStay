# RanahStay

Asisten reservasi dan mitigasi gangguan perjalanan berbasis agen AI untuk operator *homestay* di Sumatera Barat. Dibuat untuk Tech League 2026, cabang *Software Development*, tema *Agentic Era: Human-AI Collaboration in the Digital Economy*.

**Aplikasi:** https://ranahstay-cihuy.up.railway.app

**Tim:** anak pak idev nak menang: Heru Zaki Ryanda, Ahmad Zaky, Alya Septriasa, Khairunnisah

## Fitur Utama

- **Agen AI dengan *tool calling*:** menerima perintah operator, mengecek cuaca, mencari *booking*, mengecek kamar, membaca kebijakan, dan membaca laporan keuangan.
- **Kendali manusia (*human-in-the-loop*):** operator menyetujui atau menolak usulan agen.
- **Manajemen *booking*, kamar, dan tamu** dengan pengecekan jadwal bentrok.
- **Tautan bertanda tangan untuk tamu** untuk mengajukan pindah tanggal atau pembatalan, serta melihat *invoice*.
- **Peringatan BMKG terjadwal** dan peta risiko. Mode bencana baru aktif setelah dikonfirmasi operator.
- **Pesan WhatsApp siap kirim** lewat `wa.me`. Pengiriman dilakukan manual.

## *Tech Stack*

| Bagian | Teknologi |
|---|---|
| *Backend* | PHP 8.4, Laravel 13 |
| *Frontend* | Blade, Vue 3, Tailwind CSS 4, Vite 8, Leaflet |
| *Database* | MySQL (produksi), SQLite (lokal) |
| AI | Groq API, model `openai/gpt-oss-20b` |
| Data eksternal | BMKG, Open-Meteo, RainViewer, OpenStreetMap |
| *Deployment* | Railway |

## Prasyarat Sistem

PHP 8.4+, Composer, Node.js LTS, Git, dan *API key* Groq.

## *Environment Variables*

| Variabel | Keterangan |
|---|---|
| `APP_KEY` | Dibuat dengan `php artisan key:generate` |
| `APP_URL` | Alamat aplikasi |
| `APP_ENV`, `APP_DEBUG` | Produksi: `production`, `false` |
| `DB_CONNECTION` | `sqlite` (lokal) atau `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi MySQL |
| `GROQ_API_KEY` | Wajib untuk agen AI |
| `GROQ_MODEL` | Opsional |
| `WHATSAPP_ADMIN_NUMBER` | Nomor admin yang dihubungi tamu |

## Memulai

```bash
git clone https://github.com/JakiTekaje/RanahStay.git
cd RanahStay
composer install
npm install
cp .env.example .env
php artisan key:generate
# isi GROQ_API_KEY di .env
php artisan migrate --seed
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Untuk sinkronisasi BMKG berkala, jalankan `php artisan schedule:work` di terminal lain.

## Contoh Penggunaan

1. Masuk dengan akun demo.
2. Buka halaman *AI Risk* dan ketik perintah, misalnya: "Cek cuaca dan cari tamu yang terdampak besok."
3. Periksa langkah dan usulan agen, lalu setujui atau tolak.
4. Kirim pesan ke tamu lewat tombol WhatsApp.
5. Tamu membuka tautan pribadi untuk mengajukan perubahan, lalu operator memprosesnya.

## Akun Demo

| Email | Kata sandi |
|---|---|
| `test@example.com` | `password` |

Akun ini hanya untuk demonstrasi.

## Lisensi dan Ucapan Terima Kasih

Dirilis dengan lisensi MIT (lihat berkas `LICENSE`).

Terima kasih kepada BMKG, Open-Meteo, RainViewer, kontributor OpenStreetMap, Groq, Laravel, Vue, Tailwind CSS, dan Leaflet.

**Deklarasi penggunaan AI:** Claude dan Qoder membantu dalam memberi masukan dan penyempurnaan atas frontend dan backend yang telah dikerjakan.
