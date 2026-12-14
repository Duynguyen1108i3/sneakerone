<?php
/**
 * Cấu hình kết nối MySQL cho InfinityFree.
 * Sau khi tạo MySQL Database trong VistaPanel của InfinityFree,
 * hãy điền thông tin tài khoản vào api/config.local.php theo README.
 */

$localConfig = __DIR__ . '/config.local.php';
$settings = is_file($localConfig) ? require $localConfig : [];

// 1. Database chính cho cửa hàng TOXI Sneaker Store
define('DB_HOST', $settings['DB_HOST'] ?? 'localhost');
define('DB_NAME', $settings['DB_NAME'] ?? 'toxi');
define('DB_USER', $settings['DB_USER'] ?? 'root');
define('DB_PASS', $settings['DB_PASS'] ?? '');
define('DB_CHARSET', 'utf8mb4');

// 2. Database riêng cho LABTHWEB. Hai bộ dữ liệu lab có thể import chung tại đây.
define('LAB_DB_HOST', $settings['LAB_DB_HOST'] ?? DB_HOST);
define('LAB_DB_NAME', $settings['LAB_DB_NAME'] ?? 'bookstore');
define('LAB_DB_VN_NAME', $settings['LAB_DB_VN_NAME'] ?? $settings['LAB_DB_NAME'] ?? 'bookstore_vn');
define('LAB_DB_USER', $settings['LAB_DB_USER'] ?? DB_USER);
define('LAB_DB_PASS', $settings['LAB_DB_PASS'] ?? DB_PASS);

// 3. Khóa bí mật tạo token đăng nhập (hãy đổi thành chuỗi ngẫu nhiên dài)
define('APP_SECRET', $settings['APP_SECRET'] ?? '');

// 4. Tài khoản Admin mặc định (tự động tạo nếu chưa có)
define('DEFAULT_ADMIN_EMAIL', $settings['DEFAULT_ADMIN_EMAIL'] ?? '');
define('DEFAULT_ADMIN_PASSWORD', $settings['DEFAULT_ADMIN_PASSWORD'] ?? '');

// 5. SMTP cho Lab 10. Chỉ gửi thử tới địa chỉ nhận được cấu hình.
define('LAB_SMTP_HOST', $settings['LAB_SMTP_HOST'] ?? '');
define('LAB_SMTP_USER', $settings['LAB_SMTP_USER'] ?? '');
define('LAB_SMTP_PASS', $settings['LAB_SMTP_PASS'] ?? '');
define('LAB_SMTP_RECIPIENT', $settings['LAB_SMTP_RECIPIENT'] ?? '');
