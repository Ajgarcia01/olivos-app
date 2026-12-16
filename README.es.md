# Gestión de olivar

Aplicación web para llevar una finca de olivos: parcelas con su contorno en el mapa, tratamientos, producción por campaña e informes, con recordatorios por notificación push.

**[Read in English](README.md)**

## Capturas

Todos los datos son ficticios.

![Resumen](docs/screenshots/resumen.webp)

| Parcela | Tratamientos |
| --- | --- |
| ![Parcela](docs/screenshots/parcela.webp) | ![Tratamientos](docs/screenshots/tratamientos.webp) |

![Producción](docs/screenshots/produccion.webp)

<img src="docs/screenshots/resumen-mobile.webp" alt="Resumen en el móvil" width="300">

## Stack

- **Backend:** PHP 8.2+, Laravel 12, Sanctum.
- **Frontend:** Vue 3, TypeScript, Pinia, Vue Router, Leaflet, PWA.

## Puesta en marcha

```bash
cd olivos-backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Define `ADMIN_PASSWORD` en `.env`.

```bash
php artisan migrate --seed
php artisan serve
```

```bash
cd olivos-frontend
npm install
npm run dev
```

Abre `http://localhost:5173`. Tests: `php artisan test`.

### Recordatorios (opcional)

Genera las claves con `php artisan app:generar-vapid-keys`, ponlas en los dos `.env` y deja en marcha `php artisan schedule:work`.

## Licencia

[MIT](LICENSE) © Jesús García Luque
