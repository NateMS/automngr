# AutoMngr

Manage cars, contacts and contracts: export as Excel, print contracts as PDF.

Laravel 13 + Vue 3 (Inertia.js) + Vite + Tailwind CSS 4, on MySQL.

## First run

Only Docker is needed, and [devdoor](https://github.com/NateMS/devdoor) running
beside this checkout: the one front door every project's dev stack shares
(`*.test` DNS and the trusted certificate are set up there, once per machine).

```bash
docker compose up -d        # builds, installs, migrates
docker compose exec app php artisan db:seed
```

The first start takes a few minutes: MySQL initialises its volume, then the
app installs the PHP and Node dependencies. `docker compose logs -f app`
shows how far it is.

## Addresses

- https://automngr.test — the application (sign in with `USER_1_EMAIL` / `USER_1_PW` from `.env`)
- https://mail.automngr.test — Mailpit, every mail the application sent
- MySQL at `127.0.0.1:3306` from the host (`automngr` / `automngr`), `DB_HOST_PORT` in `.env`

## Day to day

```bash
docker compose up -d / down              # start, stop (the database is kept)
docker compose logs -f app               # server, logs, Vite
docker compose exec app …                # artisan, composer, pnpm
docker compose exec app composer test    # the suite, in its own database (automngr_testing)
docker compose exec app composer lint    # format with Pint
docker compose exec app php artisan migrate:fresh --seed
```

## How it runs

- **Front door**: devdoor finds the routes in the `caddy` labels in
  `compose.yaml`, written as production's caddy-docker-proxy reads them.
- **app** (`docker/app/Dockerfile`): PHP, Composer, Node and pnpm. Its
  entrypoint creates `.env`, installs what is missing, generates the key and
  migrates; then `php artisan dev` runs `artisan serve`, Pail and Vite
  (https://vite.automngr.test). The queue is `sync`, as in production, so no
  worker runs.
- **mysql**: MySQL 8.0, as production. The test database is created beside the
  development one on the volume's first boot (`database/docker/`).
- **mailpit**: catches every mail; nothing leaves the machine.
- **Laravel Boost**: `.mcp.json` runs its MCP server in the app container
  (`docker exec -i automngr-app php artisan boost:mcp`), so agents need no PHP
  on the host.

## Production

The app runs as a Docker container on the Hetzner VPS, behind the VPS's
caddy-docker-proxy (ansible-homeserver, `stacks/vps/services/automngr`).

1. A push to `master` runs `.github/workflows/deploy.yml`: the suite, then the
   image from `docker/production/Dockerfile` (nginx and PHP-FPM), pushed to
   `ghcr.io/natems/automngr`.
2. On the VPS, pull the new image and restart; migrations and caching run on
   container start (`docker/production/entrypoint.sh`).

```bash
cd /opt/vps/services/automngr
docker compose pull && docker compose up -d
```
