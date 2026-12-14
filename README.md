# Sinetix — Sistem Reservasi & Pemesanan Tiket Bioskop

Implementasi web full-stack sesuai **PRD v2.3**, **DESIGN-pelanggan / admin / petugas (Obsidian Screen)**, desain Figma, dan **BUILD-GUIDE.md**.

## Stack
- **Backend & Frontend:** Laravel 12 + Blade + Tailwind CSS v4 (*Obsidian Screen*) + Alpine.js + Vite
- **Seat Layout Engine:** `LayoutGenerator`, `LayoutValidator`, `SeatSync` + `resources/js/seatmap.js` & `resources/js/seat-editor.js`
- **Database:** Dual-ready **PostgreSQL 16** (Docker Compose) & **SQLite lokal** (keduanya mendukung partial unique index `uq_active_seat`)
- **QR Code:** HMAC-SHA256 (`endroid/qr-code`) — 1 QR per kursi

## Menjalankan Secara Lokal (Mode SQLite — Langsung Jalan)
```powershell
cd sinetix
C:\laragon\bin\php\php-8.4.18-Win32-vs17-x64\php.exe -d extension=pdo_sqlite -d extension=sqlite3 artisan migrate:fresh --seed
C:\laragon\bin\php\php-8.4.18-Win32-vs17-x64\php.exe -d extension=pdo_sqlite -d extension=sqlite3 artisan serve
```
Lalu buka `http://127.0.0.1:8000`.

## Menjalankan dengan Docker Compose (PostgreSQL 16 + Mailpit)
```bash
cp .env.pgsql.example .env
docker compose up -d --build
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate:fresh --seed
```
Akses aplikasi di `http://localhost:8080` dan Mailpit di `http://localhost:8025`.

## Akun Demo (Hasil Seeder)
| Portal | URL | Email | Kata Sandi |
| :--- | :--- | :--- | :--- |
| Pelanggan | `/masuk` | `budi@sinetix.local` | `Pelanggan123!` |
| Petugas (Kasir + Validator) | `/staff/masuk` | `andi@sinetix.local` | `Staff1234!` |
| Petugas (Validator) | `/staff/masuk` | `dewi@sinetix.local` | `Staff1234!` |
| Admin / Pengelola | `/admin/masuk` | `admin@sinetix.local` | `Admin1234!` |

Demo 3 template denah studio (Reguler 120, Premiere 48, IMAX 282 + Prime): `/demo/denah`.
