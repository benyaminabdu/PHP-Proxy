<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\ConfigStore;
use App\Support\RequestPath;
use App\Support\SetupCredentials;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;
use Throwable;

final class SetupController
{
    private const SESSION_KEY = 'setup_authenticated';

    public function __construct(
        private readonly ConfigStore $configStore,
    ) {
    }

    public function home(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        unset($request, $response);

        return $this->redirect($this->configStore->isConfigured() ? $this->url('/health') : $this->url('/setup'));
    }

    public function show(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        unset($request, $response);
        $this->startSession();

        if (!$this->isAuthenticated()) {
            return $this->html($this->renderLogin());
        }

        return $this->html($this->renderForm($this->configStore->all()));
    }

    public function login(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        unset($response);
        $this->startSession();

        $body = (array) $request->getParsedBody();
        $password = (string) ($body['password'] ?? '');

        if (!SetupCredentials::verify($password)) {
            return $this->html($this->renderLogin('Invalid password.'), 401);
        }

        $_SESSION[self::SESSION_KEY] = true;

        return $this->redirect($this->url('/setup'));
    }

    public function save(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        unset($response);
        $this->startSession();

        if (!$this->isAuthenticated()) {
            return $this->redirect($this->url('/setup'));
        }

        $body = (array) $request->getParsedBody();

        $input = [
            'api_key' => (string) ($body['api_key'] ?? ''),
            'bank_base_url' => (string) ($body['bank_base_url'] ?? ''),
            'timeout' => (float) ($body['timeout'] ?? ConfigStore::DEFAULTS['timeout']),
            'verify_ssl' => isset($body['verify_ssl']),
            'app_debug' => isset($body['app_debug']),
            'log_level' => (string) ($body['log_level'] ?? 'info'),
        ];

        if ($input['api_key'] === '' || $input['bank_base_url'] === '') {
            return $this->html(
                $this->renderForm($input + ['configured_at' => null], 'API key and Bank base URL are required.'),
                422
            );
        }

        try {
            $saved = $this->configStore->save($input);
        } catch (Throwable $e) {
            return $this->html(
                $this->renderForm($input + ['configured_at' => null], 'Failed to save: ' . $e->getMessage()),
                500
            );
        }

        return $this->html($this->renderForm($saved, null, 'Configuration saved successfully.'));
    }

    public function logout(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        unset($request, $response);
        $this->startSession();
        unset($_SESSION[self::SESSION_KEY]);

        return $this->redirect($this->url('/setup'));
    }

    private function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true,
            ]);
        }
    }

    private function isAuthenticated(): bool
    {
        return ($_SESSION[self::SESSION_KEY] ?? false) === true;
    }

    /**
     * Base path for subdirectory installs (e.g. /php-proxy/public). Empty for Docker/root.
     */
    private function basePath(): string
    {
        return RequestPath::basePath();
    }

    private function url(string $path): string
    {
        return $this->basePath() . $path;
    }

    private function redirect(string $location): ResponseInterface
    {
        return (new Response(302))->withHeader('Location', $location);
    }

    private function html(string $body, int $status = 200): ResponseInterface
    {
        $response = new Response($status);
        $response->getBody()->write($body);

        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    private function renderLogin(?string $error = null): string
    {
        $errorHtml = $error !== null
            ? '<div class="banner error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</div>'
            : '';

        $loginAction = htmlspecialchars($this->url('/setup/login'), ENT_QUOTES, 'UTF-8');

        return $this->layout(
            'Setup login',
            <<<HTML
            <h1>Bank Proxy Setup</h1>
            <p class="lead">Enter the setup password to configure this service.</p>
            {$errorHtml}
            <form method="post" action="{$loginAction}" class="card">
                <label>
                    <span>Password</span>
                    <input type="password" name="password" required autofocus autocomplete="current-password">
                </label>
                <button type="submit">Continue</button>
            </form>
            HTML
        );
    }

    /**
     * @param array<string, mixed> $config
     */
    private function renderForm(array $config, ?string $error = null, ?string $success = null): string
    {
        $errorHtml = $error !== null
            ? '<div class="banner error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</div>'
            : '';
        $successHtml = $success !== null
            ? '<div class="banner success">' . htmlspecialchars($success, ENT_QUOTES, 'UTF-8') . '</div>'
            : '';

        $apiKey = htmlspecialchars((string) ($config['api_key'] ?? ''), ENT_QUOTES, 'UTF-8');
        $baseUrl = htmlspecialchars((string) ($config['bank_base_url'] ?? ConfigStore::DEFAULTS['bank_base_url']), ENT_QUOTES, 'UTF-8');
        $timeout = htmlspecialchars((string) ($config['timeout'] ?? ConfigStore::DEFAULTS['timeout']), ENT_QUOTES, 'UTF-8');
        $verifySsl = !empty($config['verify_ssl']) ? 'checked' : '';
        $appDebug = !empty($config['app_debug']) ? 'checked' : '';
        $logLevel = (string) ($config['log_level'] ?? 'info');
        $configuredAt = htmlspecialchars((string) ($config['configured_at'] ?? 'Not saved yet'), ENT_QUOTES, 'UTF-8');
        $status = $this->configStore->isConfigured() ? 'Configured' : 'Not configured';

        $levels = ['debug', 'info', 'notice', 'warning', 'error'];
        $levelOptions = '';
        foreach ($levels as $level) {
            $selected = $logLevel === $level ? 'selected' : '';
            $levelOptions .= '<option value="' . $level . '" ' . $selected . '>' . $level . '</option>';
        }

        $logoutAction = htmlspecialchars($this->url('/setup/logout'), ENT_QUOTES, 'UTF-8');
        $saveAction = htmlspecialchars($this->url('/setup'), ENT_QUOTES, 'UTF-8');

        return $this->layout(
            'Setup',
            <<<HTML
            <div class="top">
                <div>
                    <h1>Bank Proxy Setup</h1>
                    <p class="lead">Status: <strong>{$status}</strong> · Last saved: {$configuredAt}</p>
                </div>
                <form method="post" action="{$logoutAction}">
                    <button type="submit" class="secondary">Logout</button>
                </form>
            </div>
            {$errorHtml}
            {$successHtml}
            <form method="post" action="{$saveAction}" class="card">
                <label>
                    <span>API Key <em>(required — clients send this as X-API-Key)</em></span>
                    <input type="text" name="api_key" value="{$apiKey}" required autocomplete="off" placeholder="Generate a long random secret">
                </label>
                <label>
                    <span>Bank base URL <em>(required — IPsec-reachable upstream)</em></span>
                    <input type="url" name="bank_base_url" value="{$baseUrl}" required placeholder="https://10.0.0.25">
                </label>
                <label>
                    <span>Timeout (seconds)</span>
                    <input type="number" name="timeout" min="1" step="1" value="{$timeout}" required>
                </label>
                <label>
                    <span>Log level</span>
                    <select name="log_level">{$levelOptions}</select>
                </label>
                <label class="check">
                    <input type="checkbox" name="verify_ssl" value="1" {$verifySsl}>
                    <span>Verify upstream TLS certificate</span>
                </label>
                <label class="check">
                    <input type="checkbox" name="app_debug" value="1" {$appDebug}>
                    <span>Debug mode (expose internal error messages)</span>
                </label>
                <button type="submit">Save configuration</button>
            </form>
            <p class="hint">Config is stored in <code>storage/config.json</code>. Proxied routes use these values immediately after save.</p>
            HTML
        );
    }

    private function layout(string $title, string $content): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

        return <<<HTML
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>{$safeTitle} · bank-proxy</title>
            <style>
                :root {
                    --bg: #f3f1eb;
                    --ink: #1c2430;
                    --muted: #5c6672;
                    --card: #fffdf8;
                    --line: #d7d2c6;
                    --accent: #0f5c4c;
                    --accent-ink: #f4fffb;
                    --danger: #8a1f1f;
                    --ok: #145c32;
                }
                * { box-sizing: border-box; }
                body {
                    margin: 0;
                    font-family: "Iowan Old Style", "Palatino Linotype", Palatino, Georgia, serif;
                    color: var(--ink);
                    background:
                        radial-gradient(circle at top left, rgba(15,92,76,.08), transparent 40%),
                        linear-gradient(180deg, #ebe7de, var(--bg));
                    min-height: 100vh;
                    padding: 2.5rem 1.25rem 3rem;
                }
                .wrap { max-width: 640px; margin: 0 auto; }
                h1 { margin: 0 0 .35rem; font-size: 2rem; letter-spacing: -.02em; }
                .lead { margin: 0; color: var(--muted); }
                .top { display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start; margin-bottom: 1.25rem; }
                .card {
                    margin-top: 1.25rem;
                    background: var(--card);
                    border: 1px solid var(--line);
                    padding: 1.25rem;
                    display: grid;
                    gap: 1rem;
                }
                label { display: grid; gap: .4rem; font-size: .95rem; }
                label span em { color: var(--muted); font-style: normal; font-size: .85rem; }
                label.check { grid-template-columns: auto 1fr; align-items: center; gap: .65rem; }
                input[type="text"], input[type="url"], input[type="number"], input[type="password"], select {
                    width: 100%;
                    border: 1px solid var(--line);
                    background: #fff;
                    color: var(--ink);
                    padding: .7rem .8rem;
                    font: inherit;
                }
                button {
                    border: 0;
                    background: var(--accent);
                    color: var(--accent-ink);
                    padding: .8rem 1rem;
                    font: inherit;
                    cursor: pointer;
                }
                button.secondary { background: transparent; color: var(--ink); border: 1px solid var(--line); }
                .banner { margin-top: 1rem; padding: .8rem 1rem; border: 1px solid var(--line); }
                .banner.error { color: var(--danger); background: #fff5f5; border-color: #e2b4b4; }
                .banner.success { color: var(--ok); background: #f1fff5; border-color: #b7d7c1; }
                .hint { margin-top: 1rem; color: var(--muted); font-size: .9rem; }
                code { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
            </style>
        </head>
        <body>
            <div class="wrap">{$content}</div>
        </body>
        </html>
        HTML;
    }
}
