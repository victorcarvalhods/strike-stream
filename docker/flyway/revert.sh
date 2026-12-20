#!/bin/sh
set -eu
export MYSQL_PWD="$DB_PASSWORD"
db() { mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" --default-character-set=utf8mb4 "$@" "$DB_DATABASE"; }
last=$(db -N -B -e "SELECT version, script, success FROM flyway_schema_history WHERE version IS NOT NULL AND type = 'SQL' ORDER BY installed_rank DESC LIMIT 1")
[ -n "$last" ] || { echo "Nothing to revert."; exit 0; }
set -- $last
[ "$3" = 1 ] || { echo "Migration $1 failed. Clean up and run repair first." >&2; exit 1; }
file="/flyway/reverts/U${2#V}"
[ -f "$file" ] || { echo "Missing $file" >&2; exit 1; }
db < "$file"
db -e "DELETE FROM flyway_schema_history WHERE version = '$1'"
echo "Reverted $2"
