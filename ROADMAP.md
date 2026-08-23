Menurutku roadmap sebaiknya tidak hanya berdasarkan versi, tetapi juga berdasarkan kematangan produk. Dengan begitu, setiap tahap memiliki tujuan yang jelas dan tidak terburu-buru.


---

# NOTEDS ROADMAP

## Visi & Positioning

Noteds bukan "Steam untuk edukasi" atau "YouTube simulasi". Noteds adalah **platform Interactive Experience** — kategori baru yang memungkinkan pengetahuan berubah menjadi pengalaman interaktif.

### Perbandingan Platform

| Platform | Konten Utama | Tujuan |
|----------|--------------|--------|
| YouTube | Video | Menonton |
| GitHub | Source Code | Kolaborasi kode |
| Steam | Game | Bermain game |
| Figma Community | Design | Berbagi desain |
| Canva | Template | Membuat desain |
| **Noteds** | **Interactive Experience** | **Belajar dengan berinteraksi** |

### Kenapa Bukan Video?

Video bersifat pasif. Noteds bersifat aktif.

**Contoh: Belajar Hukum Newton**
- **YouTube**: Menonton orang menjelaskan
- **Noteds**: Mengubah massa, gaya, gesekan, lalu melihat hasilnya

### Kenapa Bukan Game?

Game dibuat untuk hiburan. Experience dibuat untuk memahami konsep. Walaupun sama-sama interaktif, tujuannya berbeda.

### Tagline

> **Noteds: Rasakan ilmunya.**

---

## PHASE 1 — Foundation (V1) ✅ DONE

**Status**: ✅ Production — Semua item tercapai (updated 2026-08-22)

**Tujuan**

Membuktikan bahwa pengguna tertarik belajar melalui Experience interaktif.

Fokus

- ✅ Website production.
- ✅ Authentication.
- ✅ Dashboard.
- ✅ Experience Engine v1.
- ✅ HTML Renderer.
- ✅ Upload HTML.
- ✅ Kategori.
- ✅ Mata pelajaran.
- ✅ Search.
- ✅ Trending.
- ✅ Bookmark.
- ✅ Like.
- ✅ Komentar.
- ✅ Follow Creator.
- ✅ Notification.
- ✅ Analytics dasar (View & Play).
- ✅ Creator Profile.
- ✅ Creator Dashboard.
- ✅ Revenue Dashboard.
- ✅ Admin Dashboard.
- ✅ Rate Limiting (6 limiters).
- ✅ Middleware: TrackPlayHistory, IncrementViewCount.
- ✅ Route Splitting (web.php → studio.php, admin.php, api.php).
- ✅ Creator Broadcast (async queued).
- ✅ Play History tab di profil pengguna.
- ✅ Bug fixes & code quality improvements.


Arsitektur

```
Experience Engine
└── HTML Renderer

Route Structure:
web.php          → User side (beranda, explore, simulasi, profil, collections)
studio.php       → Creator side (dashboard, CRUD, analytics, broadcast)
admin.php        → Admin panel (moderasi, users, ads, SEO, analytics)
api.php          → Public REST API + ad tracking
auth.php         → Autentikasi (login, register, OAuth)
```


---

PHASE 2 — Experience Package (V2)

Tujuan

Mengubah HTML menjadi paket Experience yang mudah didistribusikan.

Fitur Baru

Upload ZIP.

manifest.json.

Thumbnail.

Preview.

Asset Management.

Versioning.

Auto Publish.

Auto Validation.

Auto Metadata.

Auto Notification.

Draft.

Preview sebelum Publish.


Struktur

experience.zip

index.html
manifest.json
thumbnail.webp
preview.webp
assets/

Keuntungan

Upload lebih mudah.

Metadata standar.

Siap untuk banyak renderer.



---

PHASE 3 — Multi Renderer (V3)

Tujuan

Noteds tidak lagi bergantung pada HTML.

Renderer

HTML

Canvas

SVG

ThreeJS

BabylonJS

Unity WebGL

Godot Web

Flutter Web

WebAssembly


Experience Engine

Experience Engine

├── HTML Renderer
├── Canvas Renderer
├── SVG Renderer
├── ThreeJS Renderer
├── Unity Renderer
├── Flutter Renderer
├── Godot Renderer
├── WASM Renderer
└── BabylonJS Renderer

Hasil

Creator bebas memilih teknologi.

Pengguna tidak peduli teknologi.


---

PHASE 4 — Experience Studio (V4)

Tujuan

Menurunkan hambatan membuat Experience.

Fitur

Visual Builder.

Drag & Drop.

Komponen.

Components

Slider

Button

Switch

Text

Formula

Graph

Chart

Canvas

SVG

Timeline

Map

Quiz

Video

Audio

Image

Animation

Code Block

Markdown

Table

3D Viewer


Workflow

Create

↓

Drag Component

↓

Preview

↓

Publish

Targetnya, guru yang tidak bisa coding tetap dapat membuat Experience.


---

PHASE 5 — Marketplace (V5)

Tujuan

Membangun ekosistem.

Marketplace

Experience

Components

Templates

Themes

Icons

Physics Module

Chemistry Module

Biology Module

Circuit Module

Timeline Module

Graph Module


Monetisasi

Paid Experience

Premium Component

Premium Theme

Premium Template



---

PHASE 6 — Creator Economy (V6)

Tujuan

Menjadikan Experience sebagai profesi.

Fitur

Creator Dashboard.

Revenue Dashboard.

Followers.

Analytics.

Creator Verification.

Creator Badge.

Monetization.

Play Revenue.

Creator Ranking.

Experience Ranking.

Trending Creator.

Top Creator.

Sponsor.

Affiliate.


---

PHASE 7 — Experience SDK (V7)

Tujuan

Developer dapat membuat renderer sendiri.

SDK

Plugin.

Renderer.

Experience Component.

Experience API.

Contoh

VR Renderer.

AR Renderer.

XR Renderer.

3D Renderer.

Physics Renderer.

Chemical Renderer.

Biology Renderer.

Timeline Renderer.


---

PHASE 8 — Experience Package Format (V8)

Tujuan

Noteds memiliki standar paket sendiri.

Misalnya

gravity.nxp

atau

atom.nxp

atau

photosynthesis.nxp

Di dalamnya

manifest.json

renderer/

assets/

config/

media/

scripts/

Semua renderer menggunakan format yang sama.


---

PHASE 9 — Universal Experience Engine (V9)

Tujuan

Noteds menjadi Operating System untuk Experience.

Semua Experience.

Semua Renderer.

Semua Device.

Semua Platform.

Support

Browser

Android

iOS

Windows

Linux

macOS

Smart TV

VR

AR

XR



---

PHASE 10 — Global Experience Ecosystem (Vision)

Tujuan

Menjadi standar dunia untuk distribusi Experience.

Seperti:

YouTube → Video

GitHub → Source Code

Figma → Design

Steam → Game

Noteds → Experience


Di tahap ini, Experience menjadi media pembelajaran baru yang dapat dibuat, dibagikan, dimainkan, dimonetisasi, dan diintegrasikan ke berbagai platform.


---

Prinsip Arsitektur (Tidak Berubah)

1. Backward Compatibility

Semua Experience lama tetap dapat dijalankan.

HTML yang dibuat pada V1 tetap dapat dimainkan di V10.



2. Technology Agnostic

Noteds tidak bergantung pada satu framework atau renderer.

Renderer boleh berganti, Experience tetap berjalan.



3. Creator First

Membuat Experience harus semakin mudah di setiap versi.

Dari upload HTML → Experience Package → Drag & Drop Studio.



4. Experience First

Pengguna tidak melihat teknologi di baliknya.

Yang mereka lihat hanyalah Experience yang menarik, interaktif, dan mudah dipelajari.




Menurutku, roadmap ini menjaga keseimbangan antara target jangka pendek (mengembangkan produk yang sudah production), target menengah (membangun ekosistem kreator), dan visi jangka panjang (menjadikan Noteds sebagai standar distribusi Experience interaktif), tanpa mengorbankan kompatibilitas dengan konten yang sudah dibuat sejak versi pertama.

---

## Progress

```
Phase 1 (Foundation)    ████████████████████ 100% ✅ DONE
Phase 2 (Package)       ░░░░░░░░░░░░░░░░░░░░   0% — Next
Phase 3 (Multi Renderer)░░░░░░░░░░░░░░░░░░░░   0%
Phase 4 (Studio)        ░░░░░░░░░░░░░░░░░░░░   0%
Phase 5 (Marketplace)   ░░░░░░░░░░░░░░░░░░░░   0%
Phase 6 (Creator Econ)  ░░░░░░░░░░░░░░░░░░░░   0%
Phase 7 (SDK)           ░░░░░░░░░░░░░░░░░░░░   0%
Phase 8 (Package Format)░░░░░░░░░░░░░░░░░░░░   0%
Phase 9 (Universal)     ░░░░░░░░░░░░░░░░░░░░   0%
Phase 10 (Global)       ░░░░░░░░░░░░░░░░░░░░   0%
```

---

## Next Steps (Post Phase 1)

1. **Phase 2 — Experience Package**: Upload ZIP, manifest.json, thumbnail, preview, asset management, versioning.
2. **Multi-language support**: Implementasi i18n untuk ekspansi internasional.
3. **PWA**: Progressive Web App untuk pengalaman mobile-like.
4. **Performance optimization**: CDN, lazy loading, database indexing lanjutan.

---

## Changelog (Quality Improvements)

### v14.0 — Architecture, Security & Creator Tools (2026-08-22)

#### Added
- Route splitting: `web.php` dipecah menjadi `studio.php`, `admin.php`, `api.php` untuk maintainability.
- 6 rate limiters: `api`, `login`, `comment`, `search`, `action`, `broadcast` di [`AppServiceProvider`](app/Providers/AppServiceProvider.php).
- Middleware [`TrackPlayHistory`](app/Http/Middleware/TrackPlayHistory.php): mencatat riwayat bermain + play_count + durasi sesi.
- Middleware [`IncrementViewCount`](app/Http/Middleware/IncrementViewCount.php): mencatat view dengan deduplikasi 5 menit.
- Tab "Riwayat Bermain" di profil pengguna.
- Creator Broadcast: kirim pesan ke followers secara async via [`SendBroadcastJob`](app/Jobs/SendBroadcastJob.php).
- Rate limit `broadcast`: maks 1 per jam per user.

#### Fixed
- [`ProcessTagsJob`](app/Jobs/ProcessTagsJob.php): `$tagString` parameter diubah menjadi nullable.
- Tailwind CSS: hapus konflik `@tailwindcss/vite`, gunakan Tailwind 3 via PostCSS.

### v13.0 — Accessibility & UX Improvements (2026-08-21)

#### Added
- Skip-to-content link untuk screen reader accessibility
- Prefers-reduced-motion CSS untuk user yang sensitif terhadap animasi
- Keyboard shortcuts untuk simulation player (`Space`, `K`, `F`, `Esc`, `?`)
- Empty state component reusable (`<x-empty-state>`)
- Loading state pada tombol aksi (bookmark, favorite, follow, reactions, rating)
- Confirmation dialog component reusable (`<x-confirm-dialog>`)

#### Fixed
- N+1 query di related simulations ([`SimulationController`](app/Http/Controllers/SimulationController.php))
- N+1 query di marketplace creator info ([`MarketplaceController`](app/Http/Controllers/MarketplaceController.php))
- `APP_ENV=local` → `production` di [`.env.production.example`](.env.production.example)
- `LOG_LEVEL=debug` → `warning` di [`.env.production.example`](.env.production.example)
- Emoji → SVG icons di leaderboard dan marketplace card

#### Improved
- Mobile responsiveness audit (semua halaman sudah responsive)
- Navigation role-based audit (sudah konsisten)
- Eloquent relations audit (3 fix diterapkan)

---

### v12.2 — Security & i18n Improvements (2026-08-18)

**Security**
- `APP_DEBUG` di `.env.production` diubah ke `false` untuk mencegah leaking stack traces di production.

**Deployment**
- Membuat [`update.sh`](update.sh) — script incremental update untuk VPS production (git pull, composer install, migrate, npm build, cache rebuild, queue restart). Auto-detects PHP binary untuk aaPanel/custom builds.

**Internationalization (i18n)**
- Membuat file terjemahan Bahasa Indonesia: [`lang/id.json`](lang/id.json) (27 keys — profile, auth, common UI), [`lang/id/auth.php`](lang/id/auth.php) (pesan error auth), [`lang/id/validation.php`](lang/id/validation.php) (lengkap + attribute labels).
- Membuat file terjemahan English sebagai fallback: [`lang/en.json`](lang/en.json), [`lang/en/auth.php`](lang/en/auth.php), [`lang/en/validation.php`](lang/en/validation.php).

**Bug Fix**
- Admin Panel mobile navigation: Superadmin sekarang bisa melihat link "Admin Panel" di mobile menu. Sebelumnya hanya `isAdmin()` yang dicek, sekarang ditambah `isSuperAdmin()` ([`app-header.blade.php`](resources/views/components/app-header.blade.php:267)).

**Configuration**
- `.env.example` disinkronkan dengan production: `APP_NAME=NotEDs`, `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`.
- Membuat `.env.production.example` sebagai template deployment tanpa secrets.

---

### v12.1 — Lightweight Improvements (2026-08-06)

**Code Quality & UX**
- Social media links di footer sekarang menggunakan configurable URLs via `config('app.social.*')` dengan env variables (`SOCIAL_TWITTER_URL`, `SOCIAL_INSTAGRAM_URL`, `SOCIAL_GITHUB_URL`). Link tidak akan muncul jika env kosong.
- CSS inline pada WhatsApp contact button dipindahkan ke [`app.css`](resources/css/app.css) untuk konsistensi dan caching yang lebih baik.
- CSS inline hover effects pada [`explore.blade.php`](resources/views/simulations/explore.blade.php) dan [`creators/show.blade.php`](resources/views/creators/show.blade.php) dipindahkan ke [`app.css`](resources/css/app.css) sebagai reusable classes.
- Touch-friendly active states dan `@media (hover: none)` media query ditambahkan ke app.css untuk mobile UX yang lebih baik.

**Dark Mode**
- Marketplace search input ([`marketplace/index.blade.php`](resources/views/marketplace/index.blade.php:55)) mendapatkan dark mode styling (`dark:text-white`, `dark:bg-gray-800/95`).

**Accessibility**
- Play overlay pada halaman simulasi ([`simulations/show.blade.php`](resources/views/simulations/show.blade.php:79)) mendapatkan `role="button"`, `tabindex="0"`, `aria-label="Putar simulasi"`, dan keyboard support (Enter/Space).
