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

```bash
# Optional: customize secrets and upstream
cp .env.example .env
# Edit API_KEY and BANK_BASE_URL

docker compose up -d --build
```

Service listens on **http://localhost:8080** (container name: `bank-proxy`).

Health check:

```bash
curl http://localhost:8080/health
```

```json
{
  "status": "ok",
  "service": "bank-proxy",
  "version": "1.0"
}
```

## Configuration

| Variable | Description | Default |
|----------|-------------|---------|
| `API_KEY` | Shared secret for `X-API-Key` header | `change-me-to-a-strong-secret-key` |
| `BANK_BASE_URL` | Upstream banking API base URL | `https://10.0.0.25` |
| `TIMEOUT` | Outbound timeout (seconds) | `60` |
| `VERIFY_SSL` | Verify upstream TLS certificate | `true` |
| `APP_ENV` | Environment name | `production` |
| `APP_DEBUG` | Expose internal error messages | `false` |
| `LOG_LEVEL` | Monolog level | `info` |

## Authentication

Every proxied request must include:

```http
X-API-Key: <API_KEY>
```

Missing or invalid keys receive **HTTP 401**:

```json
{
  "success": false,
  "message": "Invalid or missing API key"
}
```

`GET /health` is public (no API key).

## Predefined routes

Routes are defined in `config/routes_map.php`. Clients may only call these paths.

| Proxy route | Upstream |
|-------------|----------|
| `/payments` | `{BANK_BASE_URL}/api/payments` |
| `/payments/{id}` | `{BANK_BASE_URL}/api/payments/{id}` |
| `/refund` | `{BANK_BASE_URL}/api/refund` |

Supported methods: `GET`, `POST`, `PUT`, `PATCH`, `DELETE`.

### Example

```bash
curl -X POST http://localhost:8080/payments \
  -H "X-API-Key: change-me-to-a-strong-secret-key" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"amount":100.50,"currency":"USD"}'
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

Every request is logged (file + stdout) with:

- Timestamp
- Client IP
- Route
- Method
- Processing time (ms)
- Response code

Errors include exception message, Guzzle/cURL detail, and stack trace.

Logs: `logs/app.log` (also mounted via Docker volume).

## Project structure

```
.
├── config/
│   ├── dependencies.php
│   ├── middleware.php
│   ├── routes.php
│   ├── routes_map.php      # predefined proxy → upstream map
│   └── settings.php
├── public/
│   ├── index.php
│   └── router.php
├── src/
│   ├── Controller/
│   ├── Exception/
│   ├── Middleware/
│   └── Services/
├── logs/
├── postman/
├── composer.json
├── .env.example
├── Dockerfile
└── docker-compose.yml
```

## Adding a new route

Edit `config/routes_map.php`:

```php
[
    'methods' => ['GET', 'POST'],
    'proxy_path' => '/balance',
    'upstream_path' => '/api/accounts/balance',
    'upstream' => 'default',
],
```

Rebuild or restart the container after changes.

## Local development (without Docker)

```bash
cp .env.example .env
composer install
composer start
# or: php -S 0.0.0.0:8080 -t public public/router.php
```

## Postman

Import `postman/bank-proxy.postman_collection.json`.

Set collection variables `baseUrl` and `apiKey`.

## Security notes

- Never expose this service to the public internet without TLS termination and network controls.
- Rotate `API_KEY` regularly.
- Keep `VERIFY_SSL=true` in production.
- Destination hosts are never taken from the client.

## Extensibility

Designed for future additions without redesign:

| Feature | Extension point |
|---------|-----------------|
| Multiple upstream banks | `settings.upstream` + `upstream` key in `routes_map.php` |
| Retry policy | Wrap `ForwardingService` / Guzzle middleware |
| Rate limiting | New Slim middleware |
| Request signing | Hook in `ForwardingService` before send |
| JWT authentication | Replace/extend `ApiKeyMiddleware` |
| Metrics / Prometheus | New controller + middleware counters |
| HTTPS certificate | Reverse proxy (IIS/nginx) or TLS sidecar |
| IP whitelist | `security.ip_whitelist` in settings (ready for middleware) |

## License

Proprietary — internal use.
