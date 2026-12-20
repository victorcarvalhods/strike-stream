#!/bin/bash
set -euo pipefail
cql() { cqlsh "$CASSANDRA_HOST" "$CASSANDRA_PORT" -k "$CASSANDRA_KEYSPACE" "$@"; }
history=$(cql -e "SELECT JSON installed_rank, version, script, success, type FROM flyway_schema_history WHERE partition = 'flyway' ORDER BY installed_rank DESC")
rows=$(grep '"type": "SQL"' <<< "$history" | grep -v '"version": null' || true)
[ -n "$rows" ] || { echo "Nothing to revert."; exit 0; }
last=$(head -n 1 <<< "$rows")
rank=$(sed -E 's/.*"installed_rank": ([0-9]+).*/\1/' <<< "$last")
script=$(sed -E 's/.*"script": "([^"]+)".*/\1/' <<< "$last")
grep -q '"success": true' <<< "$last" || { echo "Migration $script failed. Clean up and run repair first." >&2; exit 1; }
file="/flyway/reverts/U${script#V}"
[ -f "$file" ] || { echo "Missing $file" >&2; exit 1; }
cql -f "$file"
cql -e "DELETE FROM flyway_schema_history WHERE partition = 'flyway' AND installed_rank = $rank"
echo "Reverted $script"
