#!/usr/bin/env bash

# Run by the mysql image on the volume's first boot only: the suite's own
# database beside the development one, so `php artisan test` never truncates
# the data you were looking at. phpunit.xml pins its name.
set -euo pipefail

mysql --protocol=socket -uroot -p"${MYSQL_ROOT_PASSWORD}" <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}_testing\`;
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}_testing\`.* TO '${MYSQL_USER}'@'%';
SQL
