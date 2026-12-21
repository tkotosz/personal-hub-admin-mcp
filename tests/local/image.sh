#!/bin/sh
set -eu
mkdir -p var
bin/manifest tests/fixtures/admin.graphql search >var/image-manifest.json
cid=$(docker run --rm -d -p 127.0.0.1::8080 \
    -e IDENTITY_ISSUER=https://auth.example.test/dex -e ADMIN_EMAIL=owner@example.test \
    -e MCP_RESOURCE=https://admin.example.test/mcp -e MCP_CLIENTS=claude -e OWNER_ZONE=UTC \
    -e GATEWAY_SECRET="$(openssl rand -hex 32)" -e GATEWAY_URL=http://gateway-admin:4000/internal/admin-mcp/graphql \
    -v "$PWD/var/image-manifest.json:/app/var/manifest.json:ro" admin-mcp:local)
trap 'docker stop -t 1 "$cid" >/dev/null' EXIT
base="http://$(docker port "$cid" 8080/tcp)"
curl --retry 8 --retry-all-errors --retry-delay 1 -fsS "$base/health"
curl -fsS "$base/ready"
curl -fsS "$base/.well-known/oauth-protected-resource/mcp" | grep -q 'auth.example.test'
test "$(curl -s -o /dev/null -w '%{http_code}' -XPOST "$base/mcp")" = 401
echo " image smoke passed"
