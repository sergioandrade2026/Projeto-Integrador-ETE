#!/bin/bash
set -euo pipefail
name="pi-mysql-ci-$RANDOM"
trap 'docker rm -f "$name" >/dev/null 2>&1 || true' EXIT
docker run -d --name "$name" -e MYSQL_ROOT_PASSWORD=ci-test-only mysql:8.4 >/dev/null
for n in {1..90}; do
 if docker exec -e MYSQL_PWD=ci-test-only "$name" mysql -uroot -N -e 'SELECT 1' >/dev/null 2>&1; then break; fi
 sleep 2
done
docker exec -i -e MYSQL_PWD=ci-test-only "$name" mysql -uroot < database/schema.sql
docker exec -i -e MYSQL_PWD=ci-test-only "$name" mysql -uroot < database/demo.sql
docker exec -i -e MYSQL_PWD=ci-test-only "$name" mysql -uroot < database/exercicios.sql
count=$(docker exec -e MYSQL_PWD=ci-test-only "$name" mysql -uroot -N -e 'SELECT COUNT(*) FROM ponto_de_escuta_demo.usuarios; SELECT COUNT(*) FROM ponto_de_escuta_demo.agendamentos; SELECT COUNT(*) FROM ponto_de_escuta_demo.chamados_ajuda;')
[[ "$count" == $'20\n20\n20' ]]
