# TechNest Store

A single-page product store with a protected admin dashboard, built with **PHP**, **Bootstrap 5** and a **Neon (PostgreSQL)** database, deployed on **Vercel**.

Products added, edited or deleted in the admin dashboard appear on the landing page automatically.

**Live demo:** _add your Vercel link here_

## Features

- **Landing page** (`/`): public product catalog with image, category, brand, rating, price and stock status. Only products marked *Active* are shown.
- **Admin login** (`/login`): username and password check against the `admins` table. There is no registration page.
- **Admin dashboard** (`/dashboard`): available only after login. A jQuery DataTable (search, sort, pagination) with **Add, Edit and Delete** for products.
- **Image upload**: choose an image from your device while adding or editing a product. It is resized in the browser and stored in the database.
- **Logout** (`/logout`).

## Tech stack

| Part | Technology |
|---|---|
| Backend | PHP 8.3 (Vercel PHP runtime, `vercel-php`) |
| Database | Neon PostgreSQL (PDO `pgsql`) |
| Styling | Bootstrap 5 and Bootstrap Icons (CDN), no custom CSS |
| Table | jQuery and DataTables (CDN) |
| Hosting | Vercel |

No separate API is used. Add, edit and delete are plain PHP form submissions.

## Project structure

```
.
├── api/
│   ├── _lib.php        # database connection, login cookie, shared helpers
│   ├── index.php       # landing page
│   ├── login.php       # admin login
│   ├── dashboard.php   # product CRUD (login required)
│   └── logout.php
├── vercel.json         # tells Vercel this is a PHP project and sets routes
└── neon.sql            # database tables and sample data
```

## Database

`neon.sql` creates two tables.

**`admins`**: `id`, `username`, `password` (SHA-256 hash). One admin row is inserted by default.

**`products`** (10 data fields): `sku`, `name`, `category`, `brand`, `price`, `stock`, `rating`, `image_url`, `description`, `status`, plus `id` and `created_at`.

## Admin login

| Username | Password |
|---|---|
| `admin` | `admin123` |

Change the credentials in the `admins` table before using this for anything real.

## Setup and deployment

1. **Create a Neon database.** Create a Neon Postgres database (for example from the Vercel **Storage** tab) and copy its connection string.
2. **Create the tables.** Open the Neon **SQL Editor**, paste the contents of `neon.sql` and run it.
3. **Push the code to GitHub.**
4. **Import the repo in Vercel.** Add a new project, choose this repository and set the framework preset to **Other**.
5. **Add the environment variable.** Set `DATABASE_URL` to the Neon connection string. If the database was created from Vercel Storage, this is added automatically.
6. **Deploy.** Open the Vercel link, log in at `/login` and manage products from `/dashboard`.

Optional: set `AUTH_SECRET` to a long random string to sign the login cookie. If it is not set, the database URL is used instead.

## How it works

- `vercel.json` uses the `vercel-php` runtime and routes `/`, `/login`, `/dashboard` and `/logout` to the files in `api/`.
- Login sets a signed, HTTP-only cookie, because PHP sessions are not shared between serverless invocations on Vercel.
- The dashboard redirects to `/login` if the cookie is missing or invalid.
- All database queries use prepared statements.
- Images are stored in the database as base64 data, because Vercel does not keep uploaded files.

## Notes

- This is a student project for learning CRUD, authentication and deployment.
- Do not commit real database credentials to the repository. Keep them in Vercel environment variables.
