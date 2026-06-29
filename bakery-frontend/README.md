# Frontend Dashboard (React + Vite + TypeScript)

Frontend untuk konsumsi Laravel API dengan 3 role internal (via Spatie Permission):
`super_admin` (Owner), `admin` (Manager), `cashier` (Cashier).

Auth: **Sanctum Bearer token** (bukan cookie/SPA auth).

## Stack

- Vite + React + TypeScript
- Tailwind CSS v4 + shadcn/ui
- React Router v6 (auth & role guard)
- Zustand (auth state, token disimpan di localStorage)
- TanStack Query (data fetching dari API)
- Axios (auto-attach header `Authorization: Bearer <token>`)

## Menjalankan project

```bash
npm install
npm run dev
```

Buka `http://localhost:5173`.

## Konfigurasi backend Laravel

Karena ini Bearer token (bukan cookie), konfigurasinya jauh lebih simpel —
tidak ada urusan `SANCTUM_STATEFUL_DOMAINS`, `SESSION_DOMAIN`, atau
`statefulApi()` middleware.

### 1. `config/cors.php`

Kalau belum ada, publish dulu:

```bash
php artisan config:publish cors
```

Lalu set:

```php
'paths' => ['api/*'],
'allowed_origins' => ['http://localhost:5173'],
'supports_credentials' => false, // tidak perlu true untuk Bearer token
```

### 2. Endpoint yang dibutuhkan frontend ini

| Method | Route | Status |
|---|---|---|
| POST | `/api/login` | ✅ sudah ada (`Login.php`) |
| POST | `/api/logout` | ✅ sudah ada (`Logout.php`) |
| GET | `/api/user` | ⚠️ **belum ada — perlu ditambahkan** |

`/api/user` dibutuhkan supaya session tidak hilang saat user refresh
halaman (frontend re-validasi token yang tersimpan). Tambahkan di
`routes/api.php`:

```php
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    $user = $request->user();

    return response()->json([
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'roles' => $user->getRoleNames(),
    ]);
});
```

Bentuk response harus konsisten dengan yang dikembalikan `Login.php`
(field `roles` sebagai array, bukan `role` string tunggal — frontend
yang akan ambil index pertamanya).

### 3. Pastikan Sanctum sudah terinstall

```bash
composer show laravel/sanctum
```

Kalau belum ada:

```bash
composer require laravel/sanctum
php artisan vendor:publish --tag=sanctum-config
php artisan migrate
```

## Struktur folder penting

```
src/
├── lib/
│   ├── api.ts          # axios instance + Bearer token interceptor + localStorage helpers
│   └── roles.ts         # mapping role asli -> label tampilan (Owner/Manager/Cashier)
├── stores/
│   └── auth-store.ts    # zustand store: login, logout, fetchUser
├── components/
│   ├── auth/
│   │   └── route-guards.tsx   # RequireAuth & RequireRole
│   └── ui/              # komponen shadcn/ui
├── layouts/
│   └── dashboard-layout.tsx   # sidebar, menu beda per role
├── pages/
│   ├── login.tsx
│   ├── dashboard.tsx
│   └── unauthorized.tsx
└── router.tsx            # semua route + guard didefinisikan di sini
```

## Cara kerja auth (Bearer token)

1. User submit form login → `POST /api/login` dengan `{ email, password }`.
2. Backend balas `{ user, token }`. Token disimpan di `localStorage`
   (lihat `src/lib/api.ts` — `setToken`).
3. Setiap request API selanjutnya otomatis menyertakan header
   `Authorization: Bearer <token>` (lewat axios interceptor).
4. Saat refresh halaman, frontend baca token dari localStorage lalu
   panggil `GET /api/user` untuk validasi & ambil ulang data user.
5. Kalau backend balas 401 (token invalid/expired), token dihapus dari
   localStorage otomatis dan user diarahkan ke `/login`.
6. Logout → `POST /api/logout` (backend hapus token via
   `currentAccessToken()->delete()`), lalu token dihapus juga dari
   localStorage di frontend.

⚠️ **Catatan keamanan**: token di localStorage bisa diakses lewat JavaScript,
jadi rawan kalau ada celah XSS di aplikasi (misal render HTML dari input
user tanpa sanitasi). Untuk dashboard internal ini risikonya relatif kecil,
tapi tetap hindari `dangerouslySetInnerHTML` atau sejenisnya tanpa sanitasi.

## Cara kerja role & permission

1. **Role asli tidak pernah diubah** — selalu `super_admin` / `admin` / `cashier`,
   sesuai apa yang backend kirim lewat Spatie `getRoleNames()`. Lihat `src/lib/roles.ts`.
2. **Label tampilan** (Owner/Manager/Cashier) di-mapping di satu tempat saja:
   `ROLE_LABELS` dalam `src/lib/roles.ts`.
3. **Guard routing**: `router.tsx` membungkus halaman dengan `<RequireAuth />`
   (wajib login) dan `<RequireRole allowed={[...]} />` (wajib role tertentu).
4. **Menu sidebar**: `dashboard-layout.tsx` filter item menu berdasarkan
   `item.roles` vs role user yang login.
5. Backend Spatie mendukung multi-role per user, tapi project ini berasumsi
   **1 user = 1 role** (sesuai konfirmasi). Kalau nanti berubah jadi
   multi-role, `AuthUser.role: Role` di `auth-store.ts` perlu diubah jadi
   `roles: Role[]`, dan semua pengecekan role di guard/komponen perlu disesuaikan.

## Penting: validasi ulang di backend

Guard di frontend ini HANYA untuk UX (sembunyikan menu, redirect halaman).
Backend Laravel tetap WAJIB validasi role di setiap endpoint — dan dari kode
`UserController` yang sudah ada, ini sudah dilakukan dengan baik lewat
`$this->authorize(...)` (Policy). Pertahankan pola ini di semua controller baru.

## Menambah halaman baru

1. Buat file di `src/pages/`.
2. Daftarkan route di `router.tsx`, bungkus dengan `<RequireRole allowed={[...]} />`
   kalau perlu dibatasi.
3. Tambahkan item menu di `dashboard-layout.tsx` (opsional, isi `roles` kalau perlu).