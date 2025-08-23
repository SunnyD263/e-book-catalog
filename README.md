# Katalog e‑knih — README

Krátký návod k **instalaci** a **nastavení přihlašovacích údajů** pro admin část projektu.

---

## Požadavky
- **PHP 8.3+**
- Composer
- Databáze dle `DATABASE_URL` (SQLite/MySQL/PostgreSQL)
- Node.js + balíček **sass** (pro kompilaci SCSS → CSS)

> Pokud běžíš v Dockeru, příkazy s `php`/`composer` spouštěj **uvnitř** PHP kontejneru.

---

## Instalace
```bash
# do kořene Symfony aplikace (tam, kde je composer.json)
composer install

# lokální konfigurace (nevkládej do git repozitáře)
cp .env .env.local
```

Otevři **.env.local** a nastav alespoň:
# tajný klíč aplikace
APP_SECRET=E-Book123

# HESLO PRO ADMINA (přihlášení na /admin/login)
APP_ADMIN_PASSWORD=admin123

# připojení k databázi (příklad pro MySQL 8)
DATABASE_URL="mysql://books:books@db:3306/books?charset=utf8mb4"
# případně SQLite: DATABASE_URL="sqlite:///%kernel.project_dir%/var/data.db"
```

Vytvoř schéma DB a spusť migrace:
```bash
php bin/console doctrine:database:create   # pokud DB ještě neexistuje
php bin/console doctrine:migrations:migrate -n
```

### CSS (SASS/SCSS)
```bash
npm install
# vývoj
npm run sass:watch
# produkce (minifikace)
npm run sass:build
```

---

## Přihlášení do administrace
- URL: **`/admin/login`**
- Heslo: hodnota z `APP_ADMIN_PASSWORD` v `.env.local`
- Odhlášení: **`/admin/logout`**

> Po přihlášení se session ID regeneruje (ochrana před session fixation). Nepřihlášený uživatel je automaticky přesměrován na `/admin/login`.

---

## Rychlé URL
- Veřejná část: `/`, `/books`, `/books/{id}`, `/books/print`
- Admin: `/admin`, `/admin/books`, `/admin/books/new`, `/admin/import`

---

## Poznámky
- Soubor `.env.local` **necommituj**.
- Pokud vidíš „Welcome to Symfony 7“, zkontroluj routy a vyčisti cache:
  ```bash
  php bin/console debug:router
  php bin/console cache:clear
  ```
