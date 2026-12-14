<?php
require_once __DIR__ . '/config.php';

function base64UrlEncode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode(string $data): string
{
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/')) ?: '';
}

function createAuthToken(int $userId): string
{
    $header = base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $payload = base64UrlEncode(json_encode([
        'userId' => $userId,
        'exp' => time() + (7 * 24 * 60 * 60),
    ]));
    $signature = base64UrlEncode(hash_hmac('sha256', "$header.$payload", APP_SECRET, true));
    return "$header.$payload.$signature";
}

function verifyAuthToken(string $token): ?array
{
    if (APP_SECRET === '') {
        return null;
    }

    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }

    [$header, $payload, $signature] = $parts;
    $expected = base64UrlEncode(hash_hmac('sha256', "$header.$payload", APP_SECRET, true));
    if (!hash_equals($expected, $signature)) {
        return null;
    }

    $decoded = json_decode(base64UrlDecode($payload), true);
    if (!is_array($decoded) || empty($decoded['userId']) || ($decoded['exp'] ?? 0) < time()) {
        return null;
    }

    return $decoded;
}

function getBearerToken(): string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$header && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $header = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    if (stripos($header, 'Bearer ') === 0) {
        return trim(substr($header, 7));
    }
    return '';
}

function requireAuth(PDO $pdo): array
{
    $token = getBearerToken();
    if (!$token) {
        jsonResponse(['message' => 'Authentication token is missing.'], 401);
    }

    $decoded = verifyAuthToken($token);
    if (!$decoded) {
        jsonResponse(['message' => 'Unauthorized access.'], 401);
    }

    $stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $decoded['userId']]);
    $user = $stmt->fetch();

    if (!$user) {
        jsonResponse(['message' => 'Invalid authentication token.'], 401);
    }

    return $user;
}

function requireAdmin(array $user): void
{
    if (($user['role'] ?? '') !== 'admin') {
        jsonResponse(['message' => 'Admin access is required.'], 403);
    }
}
