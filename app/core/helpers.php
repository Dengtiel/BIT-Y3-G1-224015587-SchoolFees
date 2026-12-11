<?php
declare(strict_types=1);

/** Read a config value using dot notation, e.g. config('db.host'). */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Escape output for HTML (XSS protection). Use on EVERY dynamic value in views. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an internal URL: url('students/edit', ['id' => 3]) -> index.php?r=students/edit&id=3 */
function url(string $route = '', array $params = []): string
{
    $query = $route !== '' ? ['r' => $route] + $params : $params;
    return 'index.php' . ($query ? '?' . str_replace('%2F', '/', http_build_query($query)) : '');
}

function redirect(string $route, array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Previously submitted value (re-populates forms after a validation error). */
function old(string $key, mixed $default = ''): string
{
    return (string) ($GLOBALS['__old'][$key] ?? $default);
}

/** Render the error message for a field, if any. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field])
        ? '<small class="field-error" data-server-error>' . e($errors[$field]) . '</small>'
        : '<small class="field-error"></small>';
}

function money(mixed $amount): string
{
    return config('app.currency') . ' ' . number_format((float) $amount, 2);
}

/** Convert a decimal amount string to integer cents (avoids float comparison bugs). */
function to_cents(mixed $amount): int
{
    return (int) round(((float) $amount) * 100);
}

function csrf_field(): string
{
    return Csrf::field();
}

/** Render a view inside a layout. */
function view(string $template, array $data = [], string $layout = 'main'): void
{
    $GLOBALS['__old'] = $_SESSION['_old'] ?? [];
    $sessionErrors    = $_SESSION['_errors'] ?? [];
    unset($_SESSION['_old'], $_SESSION['_errors']);

    $data['errors'] = $data['errors'] ?? $sessionErrors;
    extract($data, EXTR_SKIP);

    ob_start();
    require APP_PATH . "/views/{$template}.php";
    $content = ob_get_clean();

    require APP_PATH . "/views/layouts/{$layout}.php";
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}

/** Trimmed string from an input array. */
function input(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function status_of(array $fee): string
{
    if ((float) $fee['balance'] <= 0) {
        return 'paid';
    }
    return (float) $fee['amount_paid'] > 0 ? 'partial' : 'unpaid';
}
