#!/bin/bash
set -euo pipefail
export DOCKER_CONFIG=/opt/projeto-integrador/docker-config
exec 9>/run/lock/ponto-de-escuta-deploy.lock
flock -n 9 || { echo 'Outro deploy em andamento'; exit 75; }
sha="${1:?Commit obrigatorio}"
[[ "$sha" =~ ^[0-9a-f]{40}$ ]] || exit 64
base=/opt/projeto-integrador
cd "$base/repo"
git fetch --quiet origin main
git cat-file -e "$sha^{commit}"
[[ "$(git rev-parse origin/main)" == "$sha" ]] || { echo 'Commit fora da ponta da main'; exit 65; }
previous=$(cat "$base/current-release" 2>/dev/null || true)
release="$base/releases/$sha"
mkdir -p "$release"
git archive "$sha" | tar -x -C "$release"
export APP_RELEASE="$sha"
compose=(docker compose --project-name projeto-integrador --env-file "$base/.env" --project-directory "$release" -f "$release/deploy/compose.yaml")
bash "$release/deploy/backup.sh"
"${compose[@]}" build --quiet web
# Aditiva e idempotente; a aplicacao antiga continua compativel durante a migracao.
if [[ -f "$release/deploy/migrate.php" ]]; then
 docker run --rm --network projeto-integrador_backend --env-file "$base/.env" -e DB_HOST=ponto-de-escuta-db -e DB_DATABASE=ponto_de_escuta -e DB_USERNAME=ponto_app -v "$release:/release:ro" -v "$base/admin-credentials.txt:/run/professional-bootstrap:ro" "ponto-de-escuta:$sha" php /release/deploy/migrate.php
fi
if "${compose[@]}" up -d --no-deps --wait --wait-timeout 180 web && curl -fsS http://127.0.0.1:8080/health.php | grep -q "$sha"; then
 printf '%s\n' "$sha" > "$base/current-release"
 ln -sfn "$release" "$base/current"
 echo "Deploy validado: $sha"
 exit 0
fi
if [[ -n "$previous" ]] && [[ -f "$base/releases/$previous/deploy/compose.yaml" ]]; then
 APP_RELEASE="$previous" docker compose --project-name projeto-integrador --env-file "$base/.env" --project-directory "$base/releases/$previous" -f "$base/releases/$previous/deploy/compose.yaml" up -d --no-deps --no-build web
fi
echo 'Deploy falhou; verificar logs e backup'
exit 1
