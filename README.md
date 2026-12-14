<div align="center">

# ⚡ GitVibe

**GitHub Developer Persona Card Generator**

Masukkan username GitHub → dapatkan persona developer, skor vibe, dan roasting tipis-tipis dalam satu kartu yang bisa diunduh sebagai PNG.

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-003B57?logo=sqlite&logoColor=white)
![Tailwind](https://img.shields.io/badge/Tailwind-CDN-38BDF8?logo=tailwindcss&logoColor=white)
![No Build Step](https://img.shields.io/badge/build%20step-none-10b981)

</div>

---

## 📸 Screenshot

| Home | Kartu Persona |
| --- | --- |
| ![Home](docs/screenshot-home.png) | ![Result](docs/screenshot-card.png) |

> _Placeholder — ganti dengan screenshot kamu sendiri di folder `docs/`._

## ✨ Fitur

- **4 metrik vibe (0–100)**
  - 🔥 **Hype** — gabungan followers + total stars (skala logaritmik).
  - ⚙️ **Grind** — jumlah repo original (non-fork) + repo yang aktif 90 hari terakhir.
  - 🌙 **Nocturnal** — persentase push di jam kalong (22:00–04:00 WIB) dari 15 repo terakhir.
  - 🧼 **Hygiene** — persentase repo yang punya description.
- **Persona + roasting bahasa Indonesia**: _The 2 AM PHP Alchemist_, _Open-Source Rockstar_, _Repo Hoarder_, _Framework Hopper_, _Silent Cowboy Coder_, _The Ghost Lurker_, atau _[Top Language] Pragmatic Builder_.
- **Download kartu sebagai PNG** (html-to-image, `pixelRatio: 2`) — avatar diproxy lewat `/avatar/{username}` supaya tidak kena CORS.
- **Riwayat 8 pengecekan terbaru** di halaman utama (SQLite).
- **Cache 1 jam** untuk response GitHub API, plus dukungan `GITHUB_TOKEN` opsional untuk rate limit lebih tinggi.
- Tanpa login, tanpa Node.js build step — cukup PHP.

## 🚀 Instalasi Cepat

Butuh PHP 8.2+ (ekstensi `pdo_sqlite`) dan Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate && php artisan migrate && php artisan serve
```

Buka http://localhost:8000. File `database/database.sqlite` dibuat otomatis saat `composer install`.

### Opsional: GitHub token

Tanpa token, GitHub API membatasi 60 request/jam per IP. Buat [personal access token](https://github.com/settings/tokens) (tanpa scope apa pun) lalu isi di `.env`:

```env
GITHUB_TOKEN=ghp_xxx
```

## 🗺️ Rute

| Method | URI | Nama | Keterangan |
| --- | --- | --- | --- |
| GET | `/` | `home` | Form + grid riwayat |
| POST | `/search` | `search` | Validasi & bersihkan `@`/spasi, redirect ke kartu |
| GET | `/u/{username}` | `result` | Kartu persona |
| GET | `/avatar/{username}` | `avatar` | Proxy avatar GitHub (same-origin) |

## 🧱 Struktur

```
app/
├── Http/Controllers/PersonaController.php
├── Models/ProfileCheck.php
└── Services/
    ├── GitHubFetcherService.php     # HTTP + cache GitHub API
    └── PersonaAnalyzerService.php   # Metrik, persona, roasting
resources/views/
├── layout.blade.php
├── home.blade.php
└── result.blade.php
```

## 🧪 Test

```bash
php artisan test
```

## 📄 Lisensi

MIT. Dibuat untuk lucu-lucuan — bukan penilaian kinerja. 😉
