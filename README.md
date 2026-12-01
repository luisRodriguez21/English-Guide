# English Guide

Sitio de recursos de inglés para los alumnos (Libros 1–3), sin login. Laravel 13 + Blade + Alpine.js + Tailwind (Vite).
Interfaz en español; el avance, los errores de los quizzes y las preferencias se guardan en el navegador (localStorage).

## Correr en local

```bash
composer install
cp .env.example .env && php artisan key:generate
npm install && npm run build      # o `npm run dev` mientras editas
php artisan serve                 # http://127.0.0.1:8000
php artisan test
```

No necesita base de datos: el contenido vive en `content/` (JSON) y las sesiones/caché usan archivos.

## Rutas

| Ruta | Pantalla |
|---|---|
| `/` | Inicio: buscador, "sigue donde te quedaste", libros con avance, práctica corta |
| `/buscar?q=` | Buscador bilingüe (español → inglés con `content/sinonimos.json`, ignora acentos) |
| `/practicar` | Quizzes disponibles y próximos |
| `/repaso` | Tarjetas de phrasal verbs y errores guardados |
| `/libro/{n}` | Lecciones del libro, con checkpoint tras la lección 7 |
| `/libro/{n}/{seccion}` | Sección (p. ej. `/libro/3/8a`) |
| `/quiz/{id}` | Quiz con corrección inmediata (p. ej. `/quiz/3-8a`, `/quiz/mix-3`) |

## Contenido

- Libros 1, 2 y 3 completos: 84 secciones, 84 quizzes y 3 checkpoints.
- `php artisan content:new <libro> <sección>` crea la plantilla de una sección nueva.
- `php artisan content:check --online` valida estructura, quizzes, enlaces y videos.


Ver [`content/README.md`](content/README.md) para el formato. Para agregar una sección con contenido propio basta crear
`content/secciones/libro-N/<id>.json` (y su quiz en `content/quizzes/`); no hay que tocar código.

## Código

- `app/Support/Content.php`: lee y normaliza el JSON (temario, secciones, quizzes, mazos, índice del buscador).
- `app/Support/Inline.php`: marcado ligero del contenido (`**negrita**`, `*cursiva*`, `==resaltado==`, `~~tachado~~`, `[[S:función]]`).
- `resources/views/blocks/*`: un parcial por tipo de bloque (phrasal_verbs, grammar, vocabulary, quiz, speaking, video).
- `resources/js/app.js`: Alpine (tema claro/oscuro, letra grande, avance, buscador, quiz, tarjetas).
- `resources/css/app.css`: tokens de diseño de `diseno/decisiones-diseno.md`.

El tema sigue al sistema; el botón de luna/sol fija claro u oscuro. Si eliges el mismo tema que el sistema, vuelve a seguirlo.

## Publicar en Vercel

Vercel no trae PHP, así que el sitio corre en un **contenedor** (`Dockerfile` con FrankenPHP), como en la
[guía oficial de Vercel para Laravel](https://vercel.com/kb/guide/laravel-php-with-docker). El contenedor compila el CSS/JS
con Vite, instala Composer y deja listas las cachés de rutas y vistas.

1. En Vercel: **Add New → Project** e importa este repositorio de GitHub (sin cambiar el preset; `vercel.json` ya lo configura).
2. Agrega la variable de entorno `APP_KEY` (genera una con `php artisan key:generate --show`).
3. Deploy. Cada `git push` a `main` vuelve a publicar.

Para probar el contenedor en tu compu:

```bash
docker build -t english-guide .
docker run --rm -p 8090:80 -e APP_KEY="$(php artisan key:generate --show)" english-guide
```
