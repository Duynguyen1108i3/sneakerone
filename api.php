<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/api/config.php';
require_once __DIR__ . '/api/db.php';
require_once __DIR__ . '/api/auth.php';

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function readJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function serializeProductRow(array $row): array
{
    return [
        'id' => (string) $row['id'],
        'name' => $row['name'],
        'price' => (float) $row['price'],
        'image' => $row['image'],
        'category' => $row['category'],
        'brand' => $row['brand'],
        'description' => $row['description'],
        'colors' => json_decode($row['colors_json'] ?: '[]', true) ?: [],
        'sizes' => json_decode($row['sizes_json'] ?: '[]', true) ?: [],
        'rating' => (float) $row['rating'],
        'reviews' => (int) $row['reviews'],
        'featured' => (bool) $row['featured'],
        'isNewArrival' => (bool) $row['is_new_arrival'],
        'createdAt' => $row['created_at'],
    ];
}

function serializeUserRow(PDO $pdo, array $user): array
{
    $stmt = $pdo->prepare('SELECT product_id FROM wishlist WHERE user_id = ? ORDER BY created_at ASC');
    $stmt->execute([(int) $user['id']]);
    $wishlistIds = array_map(static fn($r) => (string) $r['product_id'], $stmt->fetchAll());

    return [
        'id' => (string) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'wishlist' => $wishlistIds,
    ];
}

function serializeOrderRow(array $row): array
{
    return [
        'id' => (string) $row['id'],
        'userId' => (string) $row['user_id'],
        'items' => json_decode($row['items_json'] ?: '[]', true) ?: [],
        'totalPrice' => (float) $row['total_price'],
        'shippingAddress' => json_decode($row['shipping_address_json'] ?: '{}', true) ?: [],
        'paymentMethod' => $row['payment_method'],
        'status' => $row['status'],
        'createdAt' => $row['created_at'],
    ];
}

function normalizeSizes(array $sizes): array
{
    $result = [];
    foreach ($sizes as $size) {
        if (!is_array($size) || empty($size['label'])) {
            continue;
        }
        $label = strtoupper(trim((string) $size['label']));
        if ($label !== '') {
            $result[] = [
                'label' => $label,
                'stock' => max(0, (int) ($size['stock'] ?? 0)),
            ];
        }
    }
    return $result;
}

function validateProductPayload(array $payload): ?string
{
    foreach (['name', 'price', 'image', 'category', 'brand', 'description'] as $field) {
        if (empty($payload[$field])) {
            return "$field is required.";
        }
    }
    if (!in_array($payload['category'], ['Vans', 'Converse'], true)) {
        return 'Category must be Vans or Converse.';
    }
    if (!count(normalizeSizes($payload['sizes'] ?? []))) {
        return 'At least one size entry is required.';
    }
    if ((float) $payload['price'] <= 0) {
        return 'Price must be greater than 0.';
    }
    return null;
}

function buildCartResponse(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('
        SELECT c.id AS cart_id, c.size, c.quantity, p.*
        FROM cart_items c
        INNER JOIN products p ON p.id = c.product_id
        WHERE c.user_id = ?
        ORDER BY c.created_at DESC
    ');
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    $items = [];
    $itemCount = 0;
    $totalPrice = 0.0;

    foreach ($rows as $row) {
        $product = serializeProductRow($row);
        $availableStock = 0;
        foreach ($product['sizes'] as $s) {
            if (strtoupper($s['label']) === strtoupper($row['size'])) {
                $availableStock = (int) $s['stock'];
                break;
            }
        }
        $qty = (int) $row['quantity'];
        $itemCount += $qty;
        $totalPrice += $product['price'] * $qty;

        $items[] = [
            'id' => (string) $row['cart_id'],
            'size' => $row['size'],
            'quantity' => $qty,
            'availableStock' => $availableStock,
            'product' => $product,
        ];
    }

    return [
        'items' => $items,
        'itemCount' => $itemCount,
        'totalPrice' => $totalPrice,
    ];
}

function lockCartOwner(PDO $pdo, int $userId): void
{
    // Serialize checkout with changes to this user's cart.
    $stmt = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
    $stmt->execute([$userId]);
    $stmt->fetch();
}

function loadWishlistResponse(PDO $pdo, array $user): array
{
    $stmt = $pdo->prepare('
        SELECT p.*
        FROM wishlist w
        INNER JOIN products p ON p.id = w.product_id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
    ');
    $stmt->execute([(int) $user['id']]);
    $products = array_map('serializeProductRow', $stmt->fetchAll());

    return [
        'user' => serializeUserRow($pdo, $user),
        'wishlist' => $products,
    ];
}

const LAB_SOURCE_DIRECTORY = __DIR__ . '/thweb';

function scanLabDirectoryPhp(): array
{
    $labDir = LAB_SOURCE_DIRECTORY;
    if (!is_dir($labDir)) {
        return ['serverMode' => 'php', 'phpAvailable' => true, 'phpMode' => 'native', 'basePath' => 'thweb/', 'groups' => []];
    }

    $ignoredSubdirs = array_flip([
        'classes', 'config', 'css', 'js', 'image', 'images', 'image_data',
        'include', 'module', 'database', 'lib', 'files', 'ckfinder',
        'ckeditor', 'error', 'resources', 'font', 'fonts',
    ]);

    $makeItem = static function (string $fullPath, string $groupFolder) use ($labDir): array {
        $rel = ltrim(str_replace('\\', '/', substr($fullPath, strlen($labDir))), '/');
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $display = ($groupFolder !== '' && str_starts_with($rel, $groupFolder . '/'))
            ? str_replace('/', ' / ', substr($rel, strlen($groupFolder) + 1))
            : $rel;
        return ['name' => $display, 'path' => $rel, 'ext' => $ext];
    };

    $findIndex = static function (string $dir): ?string {
        foreach (['index.php', 'index.html'] as $cand) {
            if (is_file($dir . '/' . $cand)) {
                return $dir . '/' . $cand;
            }
        }
        return null;
    };

    $scanDb = static function (string $dir, string $groupFolder, array &$items) use (&$scanDb, $makeItem): void {
        $allowed = ['sql', 'png', 'jpg', 'jpeg', 'gif', 'html', 'php'];
        foreach (@scandir($dir) ?: [] as $entry) {
            if ($entry[0] === '.') continue;
            $full = $dir . '/' . $entry;
            if (is_dir($full)) {
                $scanDb($full, $groupFolder, $items);
            } elseif (is_file($full) && in_array(strtolower(pathinfo($entry, PATHINFO_EXTENSION)), $allowed, true)) {
                $items[] = $makeItem($full, $groupFolder);
            }
        }
    };

    $scanSub = static function (string $dir, string $groupFolder, int $depth, array &$items) use (&$scanSub, $ignoredSubdirs, $findIndex, $makeItem): void {
        if ($depth >= 1) {
            $idx = $findIndex($dir);
            if ($idx) {
                $items[] = $makeItem($idx, $groupFolder);
                foreach (['admin', 'admins'] as $adm) {
                    if (is_dir($dir . '/' . $adm)) {
                        $admIdx = $findIndex($dir . '/' . $adm);
                        if ($admIdx) {
                            $items[] = $makeItem($admIdx, $groupFolder);
                        }
                    }
                }
                return;
            }
        }
        foreach (@scandir($dir) ?: [] as $entry) {
            if ($entry[0] === '.') continue;
            $full = $dir . '/' . $entry;
            if (is_file($full)) {
                $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
                if ($ext === 'php' || $ext === 'html') {
                    $items[] = $makeItem($full, $groupFolder);
                }
            } elseif (is_dir($full) && !isset($ignoredSubdirs[strtolower($entry)])) {
                $scanSub($full, $groupFolder, $depth + 1, $items);
            }
        }
    };

    $rootItems = [];
    $folders = [];
    foreach (@scandir($labDir) ?: [] as $entry) {
        if ($entry[0] === '.') continue;
        $full = $labDir . '/' . $entry;
        if (is_file($full)) {
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if ($ext === 'php' || $ext === 'html') {
                $rootItems[] = $makeItem($full, '');
            }
        } elseif (is_dir($full) && strtolower($entry) !== 'include') {
            $folders[] = $entry;
        }
    }

    usort($folders, static function (string $a, string $b): int {
        $aDb = strtolower($a) === 'database';
        $bDb = strtolower($b) === 'database';
        if ($aDb !== $bDb) return $aDb ? 1 : -1;
        return strnatcasecmp($a, $b);
    });

    $groups = [];
    if ($rootItems) {
        usort($rootItems, static fn($a, $b) => strnatcasecmp($a['path'], $b['path']));
        $groups[] = ['id' => 'root', 'title' => 'Chung', 'items' => $rootItems];
    }

    foreach ($folders as $folder) {
        $items = [];
        $full = $labDir . '/' . $folder;
        if (strtolower($folder) === 'database') {
            $scanDb($full, $folder, $items);
        } else {
            $scanSub($full, $folder, 0, $items);
        }
        if ($items) {
            usort($items, static fn($a, $b) => strnatcasecmp($a['path'], $b['path']));
            $title = strtolower($folder) === 'database'
                ? 'Database'
                : (preg_match('/^lab(\d+)$/i', $folder, $m) ? 'Lab ' . str_pad($m[1], 2, '0', STR_PAD_LEFT) : $folder);
            $groups[] = ['id' => $folder, 'title' => $title, 'items' => $items];
        }
    }

    return [
        'serverMode' => 'php',
        'phpAvailable' => true,
        'phpMode' => 'native',
        'basePath' => 'thweb/',
        'groups' => $groups,
    ];
}

// --- Route Dispatcher ---
$route = trim((string) ($_GET['route'] ?? ''), '/');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$segments = $route === '' ? [] : explode('/', $route);

if ($route === 'labs' && $method === 'GET') {
    jsonResponse(scanLabDirectoryPhp());
}

if ($route === 'labs/source' && $method === 'GET') {
    $requestedPath = $_GET['file'] ?? null;
    foreach (scanLabDirectoryPhp()['groups'] as $group) {
        foreach ($group['items'] as $item) {
            if ($item['path'] !== $requestedPath || !in_array($item['ext'], ['php', 'html', 'sql'], true)) {
                continue;
            }
            $root = realpath(LAB_SOURCE_DIRECTORY);
            $sourcePath = realpath(LAB_SOURCE_DIRECTORY . '/' . $item['path']);
            if ($root === false || $sourcePath === false || !str_starts_with($sourcePath, $root . DIRECTORY_SEPARATOR)) {
                break 2;
            }
            $source = file_get_contents($sourcePath);
            if ($source !== false) {
                echo json_encode(['source' => $source], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                exit;
            }
        }
    }
    jsonResponse(['message' => 'Không tìm thấy mã nguồn bài lab.'], 404);
}

try {
    $pdo = getDbConnection();
} catch (Throwable $e) {
    jsonResponse([
        'message' => 'Database connection failed. Please check api/config.php settings for InfinityFree MySQL.',
        'detail' => $e->getMessage(),
    ], 500);
}

// AUTH
if ($method === 'POST' && in_array($route, ['login', 'register'], true) && APP_SECRET === '') {
    jsonResponse(['message' => 'Account access is not configured. Set APP_SECRET in api/config.local.php.'], 503);
}

if ($route === 'register' && $method === 'POST') {
    $body = readJsonBody();
    $name = trim((string) ($body['name'] ?? ''));
    $email = strtolower(trim((string) ($body['email'] ?? '')));
    $password = (string) ($body['password'] ?? '');

    if ($name === '' || $email === '' || $password === '') {
        jsonResponse(['message' => 'Name, email, and password are required.'], 400);
    }
    if (strlen($password) < 6) {
        jsonResponse(['message' => 'Password must be at least 6 characters long.'], 400);
    }

    $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $chk->execute([$email]);
    if ($chk->fetch()) {
        jsonResponse(['message' => 'An account with this email already exists.'], 409);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $ins = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $ins->execute([$name, $email, $hash, 'customer']);
    $userId = (int) $pdo->lastInsertId();

    $user = ['id' => $userId, 'name' => $name, 'email' => $email, 'role' => 'customer'];
    jsonResponse([
        'message' => 'Registration successful.',
        'token' => createAuthToken($userId),
        'user' => serializeUserRow($pdo, $user),
    ], 201);
}

if ($route === 'login' && $method === 'POST') {
    $body = readJsonBody();
    $email = strtolower(trim((string) ($body['email'] ?? '')));
    $password = (string) ($body['password'] ?? '');

    if ($email === '' || $password === '') {
        jsonResponse(['message' => 'Email and password are required.'], 400);
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(['message' => 'Invalid email or password.'], 401);
    }

    jsonResponse([
        'message' => 'Login successful.',
        'token' => createAuthToken((int) $user['id']),
        'user' => serializeUserRow($pdo, $user),
    ]);
}

if ($route === 'me' && $method === 'GET') {
    $user = requireAuth($pdo);
    jsonResponse(['user' => serializeUserRow($pdo, $user)]);
}

// PRODUCTS
if (($segments[0] ?? '') === 'products') {
    $productId = $segments[1] ?? null;

    if ($productId === null && $method === 'GET') {
        $where = [];
        $params = [];

        $category = $_GET['category'] ?? '';
        if ($category !== '' && $category !== 'All') {
            $where[] = 'category = ?';
            $params[] = $category;
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(name LIKE ? OR brand LIKE ? OR description LIKE ?)';
            $like = "%$q%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $rating = (float) ($_GET['rating'] ?? 0);
        if ($rating > 0) {
            $where[] = 'rating >= ?';
            $params[] = $rating;
        }

        $sort = $_GET['sort'] ?? 'default';
        $orderSql = match ($sort) {
            'price-asc' => 'price ASC',
            'price-desc' => 'price DESC',
            'rating-desc' => 'rating DESC, reviews DESC',
            'newest' => 'created_at DESC',
            default => 'category ASC, name ASC',
        };

        $sql = 'SELECT * FROM products' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $orderSql";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = array_map('serializeProductRow', $stmt->fetchAll());
        jsonResponse(['products' => $products]);
    }

    if ($productId !== null && $method === 'GET') {
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $productId]);
        $row = $stmt->fetch();
        if (!$row) {
            jsonResponse(['message' => 'Product not found.'], 404);
        }
        jsonResponse(['product' => serializeProductRow($row)]);
    }

    if ($productId === null && $method === 'POST') {
        $user = requireAuth($pdo);
        requireAdmin($user);
        $body = readJsonBody();
        $err = validateProductPayload($body);
        if ($err) {
            jsonResponse(['message' => $err], 400);
        }

        $ins = $pdo->prepare('
            INSERT INTO products
            (name, brand, category, price, image, description, colors_json, sizes_json, rating, reviews, featured, is_new_arrival)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            trim((string) $body['name']),
            trim((string) $body['brand']),
            $body['category'],
            (float) $body['price'],
            trim((string) $body['image']),
            trim((string) $body['description']),
            json_encode(is_array($body['colors'] ?? null) ? $body['colors'] : [], JSON_UNESCAPED_UNICODE),
            json_encode(normalizeSizes($body['sizes'] ?? []), JSON_UNESCAPED_UNICODE),
            (float) ($body['rating'] ?? 0),
            (int) ($body['reviews'] ?? 0),
            !empty($body['featured']) ? 1 : 0,
            !empty($body['isNewArrival']) ? 1 : 0,
        ]);
        $newId = (int) $pdo->lastInsertId();
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([$newId]);
        jsonResponse([
            'message' => 'Product created successfully.',
            'product' => serializeProductRow($stmt->fetch()),
        ], 201);
    }

    if ($productId !== null && $method === 'PUT') {
        $user = requireAuth($pdo);
        requireAdmin($user);
        $body = readJsonBody();
        $err = validateProductPayload($body);
        if ($err) {
            jsonResponse(['message' => $err], 400);
        }

        $upd = $pdo->prepare('
            UPDATE products
            SET name = ?, brand = ?, category = ?, price = ?, image = ?, description = ?,
                colors_json = ?, sizes_json = ?, rating = ?, reviews = ?, featured = ?, is_new_arrival = ?
            WHERE id = ?
        ');
        $upd->execute([
            trim((string) $body['name']),
            trim((string) $body['brand']),
            $body['category'],
            (float) $body['price'],
            trim((string) $body['image']),
            trim((string) $body['description']),
            json_encode(is_array($body['colors'] ?? null) ? $body['colors'] : [], JSON_UNESCAPED_UNICODE),
            json_encode(normalizeSizes($body['sizes'] ?? []), JSON_UNESCAPED_UNICODE),
            (float) ($body['rating'] ?? 0),
            (int) ($body['reviews'] ?? 0),
            !empty($body['featured']) ? 1 : 0,
            !empty($body['isNewArrival']) ? 1 : 0,
            (int) $productId,
        ]);
        $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $stmt->execute([(int) $productId]);
        $row = $stmt->fetch();
        if (!$row) {
            jsonResponse(['message' => 'Product not found.'], 404);
        }
        jsonResponse([
            'message' => 'Product updated successfully.',
            'product' => serializeProductRow($row),
        ]);
    }

    if ($productId !== null && $method === 'DELETE') {
        $user = requireAuth($pdo);
        requireAdmin($user);
        $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $del->execute([(int) $productId]);
        if ($del->rowCount() === 0) {
            jsonResponse(['message' => 'Product not found.'], 404);
        }
        jsonResponse(['message' => 'Product deleted successfully.']);
    }
}

// CART
if (($segments[0] ?? '') === 'cart') {
    $user = requireAuth($pdo);
    $userId = (int) $user['id'];
    $cartItemId = $segments[1] ?? null;

    if ($cartItemId === null && $method === 'GET') {
        jsonResponse(buildCartResponse($pdo, $userId));
    }

    if ($cartItemId === null && $method === 'POST') {
        $body = readJsonBody();
        $productId = (int) ($body['productId'] ?? 0);
        $size = strtoupper(trim((string) ($body['size'] ?? '')));
        $quantity = filter_var($body['quantity'] ?? null, FILTER_VALIDATE_INT);
        $addQuantity = ($body['addQuantity'] ?? false) === true;

        if ($productId <= 0 || $size === '' || $quantity < 1) {
            jsonResponse(['message' => 'Valid productId, size, and positive quantity are required.'], 400);
        }

        $pdo->beginTransaction();
        lockCartOwner($pdo, $userId);
        $pStmt = $pdo->prepare('SELECT sizes_json FROM products WHERE id = ? FOR UPDATE');
        $pStmt->execute([$productId]);
        $product = $pStmt->fetch();
        if (!$product) {
            $pdo->rollBack();
            jsonResponse(['message' => 'Product not found.'], 404);
        }

        $sizes = json_decode($product['sizes_json'] ?: '[]', true) ?: [];
        $sizeEntry = null;
        foreach ($sizes as $s) {
            if (strtoupper($s['label']) === $size) {
                $sizeEntry = $s;
                break;
            }
        }
        if (!$sizeEntry) {
            $pdo->rollBack();
            jsonResponse(['message' => 'Selected size is not available.'], 400);
        }

        $existingQuantity = 0;
        if ($addQuantity) {
            $existing = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ? AND size = ?');
            $existing->execute([$userId, $productId, $size]);
            $existingQuantity = (int) $existing->fetchColumn();
        }
        if ($quantity > (int) $sizeEntry['stock'] - $existingQuantity) {
            $pdo->rollBack();
            jsonResponse(['message' => "Only {$sizeEntry['stock']} pair(s) left for size $size."], 400);
        }
        $quantity += $existingQuantity;

        $upsert = $pdo->prepare('
            INSERT INTO cart_items (user_id, product_id, size, quantity)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)
        ');
        $upsert->execute([$userId, $productId, $size, $quantity]);
        $pdo->commit();
        jsonResponse(buildCartResponse($pdo, $userId));
    }

    if ($cartItemId !== null && $method === 'DELETE') {
        $pdo->beginTransaction();
        lockCartOwner($pdo, $userId);
        $del = $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND user_id = ?');
        $del->execute([(int) $cartItemId, $userId]);
        $pdo->commit();
        if ($del->rowCount() === 0) {
            jsonResponse(['message' => 'Cart item not found.'], 404);
        }
        jsonResponse(buildCartResponse($pdo, $userId));
    }
}

// ORDERS
if ($route === 'order' && $method === 'POST') {
    $user = requireAuth($pdo);
    $userId = (int) $user['id'];
    $body = readJsonBody();
    $addr = $body['shippingAddress'] ?? [];
    $payment = (string) ($body['paymentMethod'] ?? '');

    foreach (['fullName', 'phone', 'line1', 'city', 'country', 'postalCode'] as $field) {
        if (empty(trim((string) ($addr[$field] ?? '')))) {
            jsonResponse(['message' => "$field is required."], 400);
        }
    }
    if ($payment !== 'cash_on_delivery') {
        jsonResponse(['message' => 'Cash on delivery is the available payment method.'], 400);
    }

    $pdo->beginTransaction();
    try {
        lockCartOwner($pdo, $userId);
        $cart = $pdo->prepare('SELECT product_id, size, quantity FROM cart_items WHERE user_id = ? ORDER BY product_id, size');
        $cart->execute([$userId]);
        $cartItems = $cart->fetchAll();
        if (!$cartItems) {
            throw new DomainException('Your cart is empty.');
        }

        $orderItems = [];
        $totalCents = 0;
        $pStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
        $upd = $pdo->prepare('UPDATE products SET sizes_json = ? WHERE id = ?');
        foreach ($cartItems as $item) {
            $pStmt->execute([(int) $item['product_id']]);
            $pRow = $pStmt->fetch();
            if (!$pRow) {
                throw new DomainException('Product no longer exists.');
            }
            $sizes = json_decode($pRow['sizes_json'] ?: '[]', true) ?: [];
            $found = false;
            foreach ($sizes as &$s) {
                if (strtoupper($s['label']) === strtoupper($item['size'])) {
                    if ((int) $s['stock'] < (int) $item['quantity']) {
                        throw new DomainException("Only {$s['stock']} pair(s) left for {$pRow['name']} size {$item['size']}.");
                    }
                    $s['stock'] = (int) $s['stock'] - (int) $item['quantity'];
                    $found = true;
                    break;
                }
            }
            unset($s);
            if (!$found) {
                throw new DomainException("Size {$item['size']} is no longer available for {$pRow['name']}.");
            }
            $upd->execute([json_encode($sizes, JSON_UNESCAPED_UNICODE), (int) $pRow['id']]);

            $totalCents += (int) round((float) $pRow['price'] * 100) * (int) $item['quantity'];
            $orderItems[] = [
                'productId' => (string) $pRow['id'],
                'name' => $pRow['name'],
                'price' => (float) $pRow['price'],
                'image' => $pRow['image'],
                'category' => $pRow['category'],
                'size' => $item['size'],
                'quantity' => (int) $item['quantity'],
            ];
        }

        $ins = $pdo->prepare('
            INSERT INTO orders (user_id, items_json, total_price, shipping_address_json, payment_method, status)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $ins->execute([
            $userId,
            json_encode($orderItems, JSON_UNESCAPED_UNICODE),
            $totalCents / 100,
            json_encode([
                'fullName' => trim((string) $addr['fullName']),
                'phone' => trim((string) $addr['phone']),
                'line1' => trim((string) $addr['line1']),
                'city' => trim((string) $addr['city']),
                'country' => trim((string) $addr['country']),
                'postalCode' => trim((string) $addr['postalCode']),
            ], JSON_UNESCAPED_UNICODE),
            $payment,
            'placed',
        ]);
        $orderId = (int) $pdo->lastInsertId();

        $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$userId]);
        $oStmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $oStmt->execute([$orderId]);
        $order = serializeOrderRow($oStmt->fetch());
        $pdo->commit();
        jsonResponse([
            'message' => 'Order created successfully.',
            'order' => $order,
        ], 201);
    } catch (DomainException $e) {
        $pdo->rollBack();
        jsonResponse(['message' => $e->getMessage()], 400);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        jsonResponse(['message' => 'Unable to create order.'], 500);
    }
}

if (($segments[0] ?? '') === 'orders') {
    $user = requireAuth($pdo);
    $orderId = $segments[1] ?? null;

    if ($orderId === null && $method === 'GET') {
        $isAll = ($user['role'] === 'admin') && (($_GET['scope'] ?? '') === 'all');
        if ($isAll) {
            $rows = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC')->fetchAll();
        } else {
            $stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
            $stmt->execute([(int) $user['id']]);
            $rows = $stmt->fetchAll();
        }
        jsonResponse(['orders' => array_map('serializeOrderRow', $rows)]);
    }

    if ($orderId !== null && $method === 'PUT') {
        requireAdmin($user);
        $body = readJsonBody();
        $status = (string) ($body['status'] ?? '');
        if (!in_array($status, ['placed', 'paid', 'packed', 'shipped', 'completed', 'cancelled'], true)) {
            jsonResponse(['message' => 'Invalid order status.'], 400);
        }
        $upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $upd->execute([$status, (int) $orderId]);
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([(int) $orderId]);
        $row = $stmt->fetch();
        if (!$row) {
            jsonResponse(['message' => 'Order not found.'], 404);
        }
        jsonResponse(['message' => 'Order updated.', 'order' => serializeOrderRow($row)]);
    }
}

// WISHLIST
if (($segments[0] ?? '') === 'wishlist') {
    $user = requireAuth($pdo);
    $userId = (int) $user['id'];
    $sub = $segments[1] ?? null;

    if ($sub === null && $method === 'GET') {
        jsonResponse(loadWishlistResponse($pdo, $user));
    }

    if ($sub === 'sync' && $method === 'POST') {
        $body = readJsonBody();
        $ids = array_filter(array_map('intval', is_array($body['productIds'] ?? null) ? $body['productIds'] : []));
        if ($ids) {
            $ins = $pdo->prepare('INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)');
            foreach ($ids as $pid) {
                $chk = $pdo->prepare('SELECT id FROM products WHERE id = ?');
                $chk->execute([$pid]);
                if ($chk->fetch()) {
                    $ins->execute([$userId, $pid]);
                }
            }
        }
        jsonResponse(loadWishlistResponse($pdo, $user));
    }

    if ($sub !== null && $method === 'PUT') {
        $pid = (int) $sub;
        $chk = $pdo->prepare('SELECT id FROM products WHERE id = ?');
        $chk->execute([$pid]);
        if (!$chk->fetch()) {
            jsonResponse(['message' => 'Product not found.'], 404);
        }
        $pdo->prepare('INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)')->execute([$userId, $pid]);
        jsonResponse(loadWishlistResponse($pdo, $user));
    }

    if ($sub !== null && $method === 'DELETE') {
        $pid = (int) $sub;
        $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?')->execute([$userId, $pid]);
        jsonResponse(loadWishlistResponse($pdo, $user));
    }
}

// CONTACT
if ($route === 'contact' && $method === 'POST') {
    $body = readJsonBody();
    $firstName = trim((string) ($body['firstName'] ?? ''));
    $lastName = trim((string) ($body['lastName'] ?? ''));
    $email = trim((string) ($body['email'] ?? ''));
    $subject = trim((string) ($body['subject'] ?? ''));
    $message = trim((string) ($body['message'] ?? ''));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        jsonResponse(['message' => 'A valid email and message are required.'], 400);
    }

    $ins = $pdo->prepare('
        INSERT INTO contact_messages (first_name, last_name, email, subject, message)
        VALUES (?, ?, ?, ?, ?)
    ');
    $ins->execute([$firstName, $lastName, $email, $subject, $message]);
    jsonResponse(['message' => 'Your message has been saved.'], 201);
}

jsonResponse(['message' => 'Endpoint not found.'], 404);
