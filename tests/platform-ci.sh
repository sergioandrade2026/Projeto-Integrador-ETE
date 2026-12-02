#!/bin/bash
set -euo pipefail
suffix="$RANDOM$RANDOM"
network="pi-test-$suffix"
db="pi-db-$suffix"
web="pi-web-$suffix"
image="pi-platform-ci:$suffix"
cleanup() { docker rm -f "$web" "$db" >/dev/null 2>&1 || true; docker network rm "$network" >/dev/null 2>&1 || true; }
trap cleanup EXIT
docker network create "$network" >/dev/null
docker run -d --name "$db" --network "$network" --network-alias db -e MYSQL_ROOT_PASSWORD=ci-root-only -e MYSQL_DATABASE=ponto_de_escuta -e MYSQL_USER=ponto_app -e MYSQL_PASSWORD=ci-app-only mysql:8.4 >/dev/null
for n in {1..90}; do
 if docker exec -e MYSQL_PWD=ci-root-only "$db" mysql -uroot -N -e 'SELECT 1' >/dev/null 2>&1; then break; fi
 sleep 2
done
docker exec -i -e MYSQL_PWD=ci-root-only "$db" mysql -uroot < database/schema.sql
docker exec -i -e MYSQL_PWD=ci-root-only "$db" mysql -uroot < database/demo.sql
sed 's/ponto_de_escuta/ponto_schema_check/g' database/schema-v3.sql | docker exec -i -e MYSQL_PWD=ci-root-only "$db" mysql -uroot
docker exec -i -e MYSQL_PWD=ci-root-only "$db" mysql -uroot < database/exercicios.sql
docker build -q -t "$image" -f deploy/Dockerfile .
envs=(-e DB_HOST=db -e DB_DATABASE=ponto_de_escuta -e DB_USERNAME=ponto_app -e DB_PASSWORD=ci-app-only -e APP_TEST_MODE=1 -e APP_PREVIEW=1 -e TEST_STAFF_PASSWORD=CI-isolated-staff-password-2026)
cli=(docker run --rm --network "$network" "${envs[@]}" -v "$PWD:/src:ro" "$image" php)
printf 'Senha: CI-isolated-bootstrap-password-2026\n' > /tmp/pi-bootstrap-$suffix.txt
chmod 644 /tmp/pi-bootstrap-$suffix.txt
docker run --rm --network "$network" "${envs[@]}" -v "$PWD:/src:ro" -v "/tmp/pi-bootstrap-$suffix.txt:/run/professional-bootstrap:ro" "$image" php /src/deploy/migrate.php
docker exec -e MYSQL_PWD=ci-root-only "$db" mysql -uroot -e "UPDATE ponto_de_escuta.usuarios SET login='profissional.renomeada' WHERE login='psicologa';"
docker run --rm --network "$network" "${envs[@]}" -v "$PWD:/src:ro" -v "/tmp/pi-bootstrap-$suffix.txt:/run/professional-bootstrap:ro" "$image" php /src/deploy/migrate.php
[[ "$(docker exec -e MYSQL_PWD=ci-root-only "$db" mysql -uroot -N -e "SELECT COUNT(*) FROM ponto_de_escuta.usuarios WHERE perfil='psicologa'")" == 1 ]]
"${cli[@]}" /src/tests/seed.php
docker run -d --name "$web" --network "$network" "${envs[@]}" -p 127.0.0.1::80 "$image" >/dev/null
port=$(docker inspect --format '{{(index (index .NetworkSettings.Ports "80/tcp") 0).HostPort}}' "$web")
for n in {1..30}; do if curl -fsS "http://127.0.0.1:$port/health.php" >/dev/null; then break; fi; sleep 1; done
TEST_BASE_URL="http://127.0.0.1:$port/" TEST_STAFF_PASSWORD=CI-isolated-staff-password-2026 python3 tests/integration.py
"${cli[@]}" /src/deploy/migrate.php
docker exec -e MYSQL_PWD=ci-root-only "$db" mysql -uroot -N -e 'SELECT COUNT(*) FROM ponto_de_escuta_demo.usuarios; SELECT COUNT(*) FROM ponto_de_escuta_demo.agendamentos; SELECT COUNT(*) FROM ponto_de_escuta_demo.chamados_ajuda;' | diff - <(printf '20\n20\n20\n')
