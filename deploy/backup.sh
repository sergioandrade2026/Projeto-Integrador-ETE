#!/bin/bash
set -euo pipefail
umask 077
mkdir -p /opt/projeto-integrador/backups
docker exec ponto-de-escuta-db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot --single-transaction --routines --triggers --all-databases' | gzip > "/opt/projeto-integrador/backups/mysql-$(date -u +%Y%m%dT%H%M%SZ).sql.gz"
