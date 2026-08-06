# Bank Proxy — Secure PHP HTTP Forwarding Service

Lightweight PHP 8.3 reverse-proxy that sits on a Windows Server (Docker) and forwards approved requests from an external cPanel application to an internal banking API reachable only via IPsec.

This is **not** an open proxy. Clients cannot choose the destination host.

## Architecture

```
cPanel Application
        |
      HTTPS
        |
        V
+-------------------------+
| Windows Server          |
| Docker (bank-proxy)     |
| PHP Forwarding Service  |
+-------------------------+
        |
      HTTPS
        |
        V
Target Banking API
(Accessible only through IPsec)
```

## Stack

- PHP 8.3 (built-in web server — no Apache)
- Slim Framework 4
- Guzzle HTTP Client
- Monolog
- PHP-DI
- Docker / Docker Compose

## Quick start

No `.env` file is required.

```bash
docker compose up -d --build
```

Then open the setup UI:

**http://localhost:8080/setup**

1. Password: `12345678`
2. Fill in `API Key`, `Bank base URL`, timeout, etc. (defaults are pre-filled)
3. Save — values are stored in `storage/config.json`

Container name: **`bank-proxy`** · Port: **8080**

Health check:

```bash
curl http://localhost:8080/health
```

```json
{
  "status": "ok",
  "service": "bank-proxy",
  "version": "1.0",
  "configured": true
}
```

## Configuration (UI)

| Field | Description | UI default |
|-------|-------------|------------|
| API Key | Shared secret for `X-API-Key` header | _(empty — required)_ |
| Bank base URL | Upstream banking API base URL | `https://10.0.0.25` |
| Timeout | Outbound timeout (seconds) | `60` |
| Verify SSL | Verify upstream TLS certificate | on |
| Debug mode | Expose internal error messages | off |
| Log level | Monolog level | `info` |

Config file: `storage/config.json` (Docker volume `./storage`).

Until configured, proxied routes return **HTTP 503** pointing you to `/setup`.

## Authentication

### Setup UI

`/setup` is protected with password **`12345678`**.

### Proxy API

Every proxied request must include:

```http
X-API-Key: <API_KEY from setup>
```

Missing or invalid keys receive **HTTP 401**.

`GET /health` and `/setup` are public to the API-key middleware (setup still needs its password).

## Predefined routes

Routes are defined in `config/routes_map.php`. Clients may only call these paths.

| Proxy route | Upstream |
|-------------|----------|
| `/cbe-dev/sandbox/unfied-remitance-new-oauth/oauth2/token` | `{BANK_BASE_URL}/cbe-dev/sandbox/unfied-remitance-new-oauth/oauth2/token` |
| `/cbe-dev/sandbox/unified_remitance_new_rest/QUERY` | `{BANK_BASE_URL}/cbe-dev/sandbox/unified_remitance_new_rest/QUERY` |
| `/cbe-dev/sandbox/unified_remitance_new_rest/PAYMENT` | `{BANK_BASE_URL}/cbe-dev/sandbox/unified_remitance_new_rest/PAYMENT` |

Supported methods on these routes: `POST`.

Set `BANK_BASE_URL` in `/setup` to `https://172.30.113.20:2014` (or your IPsec-reachable host).

### Example

```bash
curl -X POST "http://196.188.187.145/PHP-Proxy/public/cbe-dev/sandbox/unfied-remitance-new-oauth/oauth2/token" \
  -H "X-API-Key: your-setup-api-key" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  --data-binary @token-body.txt
```

## Forwarding behavior

Forwarded as-is:

- JSON body (unmodified)
- Query parameters
- `Authorization`, `Content-Type`, `Accept`, and other non–hop-by-hop headers

Returned as-is from upstream:

- HTTP status code
- Response headers (safe subset)
- Response body

If the upstream cannot be reached:

**HTTP 502**

```json
{
  "success": false,
  "message": "Unable to reach upstream server"
}
```

## Logging

Every request is logged (file + stdout) with timestamp, client IP, route, method, processing time, and response code.

Logs: `logs/app.log` (Docker volume `./logs`).

## Project structure

```
.
├── config/
├── public/
├── src/
│   ├── Controller/     # includes SetupController
│   ├── Middleware/
│   └── Services/       # ConfigStore, ForwardingService, …
├── storage/            # config.json (persisted)
├── logs/
├── postman/
├── Dockerfile
└── docker-compose.yml
```

## Adding a new route

Edit `config/routes_map.php`, then rebuild/restart the container.

## Local development (without Docker)

```bash
composer install
composer start
# open http://localhost:8080/setup
```

## Postman

Import `postman/bank-proxy.postman_collection.json`.

Set collection variables `baseUrl` and `apiKey` (matching the value saved in `/setup`).

## Security notes

- The setup password is hardcoded for this deployment (`12345678`). Do not expose `/setup` on the public internet without additional network controls / TLS.
- Rotate the proxy `API_KEY` regularly.
- Keep Verify SSL enabled in production.
- Destination hosts are never taken from the client.

## Extensibility

| Feature | Extension point |
|---------|-----------------|
| Multiple upstream banks | `settings.upstream` + `upstream` key in `routes_map.php` |
| Retry policy | Wrap `ForwardingService` / Guzzle middleware |
| Rate limiting | New Slim middleware |
| Request signing | Hook in `ForwardingService` before send |
| JWT authentication | Replace/extend `ApiKeyMiddleware` |
| Metrics / Prometheus | New controller + middleware counters |
| HTTPS certificate | Reverse proxy (IIS/nginx) or TLS sidecar |
| IP whitelist | `security.ip_whitelist` in settings |

## License

Proprietary — internal use.
