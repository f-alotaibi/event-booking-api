#!/bin/sh
# Runs once, when the MySQL volume is first initialised (dev and test stacks only,
# mounted by compose.override.yaml). Doctrine's test environment appends "_test" to
# the database name (config/packages/doctrine.yaml), so that database has to exist
# and belong to the app user too. Credentials come from the container's environment.
set -eu

MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql --protocol=socket -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`${MYSQL_DATABASE}_test\`;
GRANT ALL PRIVILEGES ON \`${MYSQL_DATABASE}_test\`.* TO '${MYSQL_USER}'@'%';
SQL
