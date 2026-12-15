# Application de gestion relever Eau et Electriciter
## Quick start
```bash
composer start
```

Create the Jirama SQLite tables and insert repeatable demo data with:

```bash
php runway seed
```

The table structure is read from `script/seed.sql`; the command then inserts the demo data. The seeder creates 3 active test accounts sharing one password:

| E-mail | Rôle |
|--------|------|
| `admin@jirama.test` | admin |
| `gestionnaire@jirama.test` | gestionnaire |
| `client@jirama.test` | user |

Set `SEED_TEST_PASSWORD` in `.env` before seeding to choose the password. If it is empty, the command generates a random password and prints it once. The seeder currently supports SQLite only.

## Front-end (pages Rano & Jiro)

Les pages Jirama utilisent un CSS Tailwind compilé localement (aucun CDN, aucune police ou image distante).

```bash
npm install
npm run build
```

Les fichiers générés sont servis depuis `public/assets/` (`css/jirama.css`, `fonts/`, `img/`).

>