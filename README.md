# Application de gestion relever Eau et Electriciter
## Quick start
```bash
composer start
```

Create the Jirama SQLite tables and insert repeatable demo data with:

```bash
php runway seed
```

The demo account is inactive and cannot be used to log in. The seeder currently supports SQLite only.

## Front-end (pages Rano & Jiro)

Les pages Jirama utilisent un CSS Tailwind compilé localement (aucun CDN, aucune police ou image distante).

```bash
npm install
npm run build
```

Les fichiers générés sont servis depuis `public/assets/` (`css/jirama.css`, `fonts/`, `img/`).

