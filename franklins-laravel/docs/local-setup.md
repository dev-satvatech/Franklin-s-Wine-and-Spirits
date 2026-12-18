# Local setup on Windows with WAMP

These steps run the Laravel app from `G:\downloades\franklins-laravel` on your machine.

## 1. Get the code

Clone the repository (or `git pull` if you already have it). The Laravel app is the `franklins-laravel` folder inside it.
If you want it at `G:\downloades\franklins-laravel`, clone the repository somewhere and open that folder, or copy it there.

## 2. Install PHP packages

Open a terminal in the `franklins-laravel` folder and run:

```bash
composer install
```

This reads `composer.lock` and downloads the exact package versions into `vendor/`. `vendor/` is never committed.

## 3. Create your `.env`

```bash
copy .env.example .env
php artisan key:generate
```

`.env` holds settings for your machine only (database password, app key). It is never committed.
`key:generate` writes a random `APP_KEY`, which Laravel uses to encrypt sessions and cookies.

## 4. Create the MySQL database

In phpMyAdmin (WAMP tray icon → phpMyAdmin), create an empty database named `franklins_laravel`
with collation `utf8mb4_unicode_ci`. If your MySQL `root` user has a password, put it in `DB_PASSWORD` in `.env`.

## 5. Create the default tables

```bash
php artisan migrate
```

A migration is a PHP file that creates or changes a table. Laravel's defaults create `users`, `sessions`, `cache`,
`jobs` and a few related tables.

## 6. Check it works

```bash
php -v
php artisan --version
php artisan test
php artisan serve
```

Open http://localhost:8000. You should see a plain placeholder page titled "Franklin's Wine and Spirits". The real website pages come in Phase 4.
