# Setup backend (Laravel 13, PHP 8.3)
1. `composer create-project laravel/laravel tmp && cp -rn tmp/. . && rm -rf tmp` (di folder `backend/`; `-n` agar file di repo ini tidak tertimpa)
2. `composer require firebase/php-jwt`
3. `bootstrap/app.php` → tambahkan `api: __DIR__.'/../routes/api.php',` pada `->withRouting(...)`
4. `config/auth.php`:
   - `'guards' => ['api' => ['driver' => 'jwt', 'provider' => 'users']]`
   - `'providers' => ['users' => ['driver' => 'eloquent', 'model' => App\Models\Pengguna::class]]`
5. `app/Providers/AppServiceProvider.php` → di `boot()`:
   ```php
   \Illuminate\Support\Facades\Auth::extend('jwt', fn ($app) =>
       new \App\Auth\JwtGuard(\Illuminate\Support\Facades\Auth::createUserProvider('users'), $app['request']));
   ```
6. `.env` (Supabase → Project Settings → Database):
   ```
   DB_CONNECTION=pgsql
   DB_HOST=aws-0-xx.pooler.supabase.com
   DB_PORT=5432
   DB_DATABASE=postgres
   DB_USERNAME=postgres.<project-ref>
   DB_PASSWORD=...
   DB_SSLMODE=require
   JWT_SECRET=<php artisan tinker → Str::random(64)>
   JWT_TTL=28800
   ```
   Jangan jalankan `config:cache` (JWT memakai `env()` langsung).
7. `php artisan migrate --seed` lalu `php artisan serve`
Akun awal: admin@kampus.ac.id / Admin123!
