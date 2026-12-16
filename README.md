# Olive grove manager

Web app to run an olive farm: plots with their outline on a map, treatments, harvest per season and reports, with push notification reminders.

**[Leer en español](README.es.md)**

## Screenshots

All data is fictitious.

![Overview](docs/screenshots/resumen.webp)

| Plot | Treatments |
| --- | --- |
| ![Plot](docs/screenshots/parcela.webp) | ![Treatments](docs/screenshots/tratamientos.webp) |

![Harvest](docs/screenshots/produccion.webp)

<img src="docs/screenshots/resumen-mobile.webp" alt="Overview on a phone" width="300">

## Stack

- **Backend:** PHP 8.2+, Laravel 12, Sanctum.
- **Frontend:** Vue 3, TypeScript, Pinia, Vue Router, Leaflet, PWA.

## Getting started

```bash
cd olivos-backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Set `ADMIN_PASSWORD` in `.env`.

```bash
php artisan migrate --seed
php artisan serve
```

```bash
cd olivos-frontend
npm install
npm run dev
```

Open `http://localhost:5173`. Tests: `php artisan test`.

### Reminders (optional)

Generate the keys with `php artisan app:generar-vapid-keys`, add them to both `.env` files and keep `php artisan schedule:work` running.

## License

[MIT](LICENSE) © Jesús García Luque
