# PINTER SMKPO
Pembelajaran Terintegrasi Sistem Manajemen Keamanan Pangan Olahan

<h1 align="center">Selamat datang di Aplikasi PINTER SMKPO 👋</h1>

### 📆 Release Date
- Not Yet Release

## 💻 Install

1. **Clone Repository**
```bash
git clone https://github.com/xxx/PINTer-SMKPO.git
cd pintersmkpo
composer install
copy .env.example .env
```

2. **Buka ```.env``` lalu ubah baris berikut sesuai dengan databasemu dan mail driver yang ingin dipakai, karena di project ini menggunakan PostgresSQL dan email BPOM jadi saya kasih contoh seperti berikut, dan jika kamu ingin menggunakan MySQL dan mail driver yang lain atau lainnya tinggal sesuaikan.**
```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=namadatabase
DB_USERNAME=usernamedatabase
DB_PASSWORD=passworddatabase

MAIL_DRIVER=smtp
MAIL_HOST=mail.pom.go.id
MAIL_PORT=25
MAIL_USERNAME=emailcorporateanda
MAIL_PASSWORD=passwordemail
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@peredaranpangan.pom.go.id
MAIL_FROM_NAME="${APP_NAME}"

TELEGRAM_BOT_TOKEN=your_bot_token_here
TELEGRAM_CHAT_ID=your_chat_id_here
```

3. **Instalasi website**
```bash
php artisan key:generate

php artisan migrate:status
php artisan migrate --pretend
php artisan migrate

php artisan laravolt:indonesia:seed
```

4. **Jalankan website**
```command
php artisan serve
```

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains over 1500 video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
