#!/bin/bash
# Creates the database for the tests of the application (tests/App): "<MARIADB_DATABASE>_test", e.g. vaiicko_db_test.
# The tests delete its data, so they never use the database of the application. The script runs together with the SQL
# scripts in this directory, only when the database is created for the first time. For an existing database, run:
#     docker compose exec db sh /docker-entrypoint-initdb.d/03-test-database.sh

mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" <<SQL
CREATE DATABASE IF NOT EXISTS \`${MARIADB_DATABASE}_test\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON \`${MARIADB_DATABASE}_test\`.* TO '${MARIADB_USER}'@'%';
SQL
