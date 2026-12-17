# AutoMngr

Manage cars, contacts and contracts: export as Excel, print contracts as PDF.

Laravel 13 + Vue 3 (Inertia.js) + Vite + Tailwind CSS 4, on Postgres.

## First run

Only Docker is needed, and [devdoor](https://github.com/NateMS/devdoor) running
beside this checkout: the one front door every project's dev stack shares
(`*.test` DNS and the trusted certificate are set up there, once per machine).

```bash
docker compose up -d        # builds, installs, migrates
docker compose exec app php artisan db:seed
```

The first start takes a few minutes: Postgres initialises its volume, then
the app installs the PHP and Node dependencies. `docker compose logs -f app`
shows how far it is.

## Addresses

- https://automngr.test — the application (sign in with `USER_1_EMAIL` / `USER_1_PW` from `.env`)
- https://mail.automngr.test — Mailpit, every mail the application sent
- Postgres at `127.0.0.1:5435` from the host (`automngr` / `automngr`), `DB_HOST_PORT` in `.env`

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
  `compose.yaml` (caddy-docker-proxy's format; production does not use
  them).
- **app** (`docker/app/Dockerfile`): PHP, Composer, Node and pnpm. Its
  entrypoint creates `.env`, installs what is missing, generates the key and
  migrates; then `php artisan dev` runs `artisan serve`, Pail and Vite
  (https://vite.automngr.test). The queue is `sync`, as in production, so no
  worker runs.
- **postgres**: Postgres 17, set up as production's (ICU's Swiss German
  sorting, Swiss time). The test database is created beside the development
  one on the volume's first boot (`database/docker/`). The cache and the
  sessions are in the database, as in production.
- **mailpit**: catches every mail; nothing leaves the machine.
- **Laravel Boost**: `.mcp.json` runs its MCP server in the app container
  (`docker exec -i automngr-app php artisan boost:mcp`), so agents need no PHP
  on the host.

## Production

https://admin.yourswisscar.ch runs on the business's sites server (today the
VPS), from `/srv/sites/automngr`: the image from
`docker/production/Dockerfile` (Laravel on FrankenPHP on port 8080, as
`www-data`, with no root and no capabilities, on a read-only filesystem:
the sites' image pattern, infra's docs/sites.md), with Postgres 17 beside
it, behind the front door the business's sites share. The `infra` repository holds that stack
(`inventory/group_vars/sites/automngr.yml`,
`roles/sites/templates/sites/automngr/`) and ships it; its `docs/sites.md` is
the manual. A push to `master` runs the suite on GitHub
(`.github/workflows/test.yml`); it builds no image.

Shipping a change, with the development stack running:

```bash
git push
../infra/bin/site deploy automngr
```

`bin/site` runs Pint and the suite in the development stack, builds the
image on your machine from the commit (`git archive`, so nothing
uncommitted gets in; the commit must be on `origin`), pushes it to
`ghcr.io/natems/automngr` tagged with the full commit hash and has the
server start it. The server backs the database up first. When the container
starts it caches and migrates (`docker/production/entrypoint.sh`); the
deploy is done when `/up`, which asks the database, answers through the
front door, and goes back to the release before if it never does.

```bash
../infra/bin/site rollback automngr      # the release before; again: one further back
```

A rollback does not undo a migration: one that older code cannot live with
needs the database from the deploy's backup too (infra's docs/sites.md,
"Restoring").

On the server:

```bash
cd /srv/sites/automngr
sudo docker compose logs -f app
sudo docker compose exec app php artisan …
```

Every hour the database (a `pg_dump`), `storage/` and the documents go to
the business's Storage Box. The documents are under `data/documents/` on
the server, mounted at `storage/app/documents`.
