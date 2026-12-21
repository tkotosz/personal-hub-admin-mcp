# Hub Admin MCP
PHP 8.5, Turnout, official MCP SDK. Use App\ under src/, App\Tests\ under tests/.
Run make check (in Docker) and make mutation (covered MSI 95%) before committing; README covers the integration checks.
Use only synthetic fixtures, isolated localhost tests and dedicated credentials.
Only named registered operations through gateway-admin. Never log inputs, results or secrets.
