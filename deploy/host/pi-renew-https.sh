#!/bin/bash
set -euo pipefail
docker exec nginx-proxy-manager certbot renew --cert-name pi-ip-public --non-interactive --quiet --deploy-hook "nginx -t && nginx -s reload"
