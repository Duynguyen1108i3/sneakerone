<?php

$config = dirname(__DIR__, 2) . '/api/config.php';
if (is_file($config)) {
    require_once $config;
}

function connectLabDatabase(bool $vietnameseSchema = false): PDO
{
    $host = defined('LAB_DB_HOST') ? LAB_DB_HOST : 'localhost';
    $user = defined('LAB_DB_USER') ? LAB_DB_USER : 'root';
    $password = defined('LAB_DB_PASS') ? LAB_DB_PASS : '';
    $database = defined('LAB_DB_NAME') ? LAB_DB_NAME : 'bookstore';
    if ($vietnameseSchema) {
        $database = defined('LAB_DB_VN_NAME') ? LAB_DB_VN_NAME : 'bookstore_vn';
    }

    if (defined('DB_NAME') && $database === DB_NAME && $host === DB_HOST) {
        http_response_code(503);
        exit('Cấu hình database bài lab đang trùng với database cửa hàng. Hãy chọn database riêng cho LABTHWEB.');
    }

    try {
        return new PDO("mysql:host={$host};dbname={$database};charset=utf8mb4", $user, $password);
    } catch (PDOException $error) {
        error_log('LABTHWEB MySQL: ' . $error->getMessage());
        $errorCode = (int) ($error->errorInfo[1] ?? $error->getCode());
        $message = match ($errorCode) {
            1044, 1045 => 'MySQL từ chối đăng nhập hoặc quyền vào database bài lab. Hãy kiểm tra tài khoản và mật khẩu MySQL.',
            1049 => 'Không tìm thấy database bài lab. Hãy kiểm tra tên database trong cấu hình LABTHWEB.',
            2002, 2003, 2005 => 'Không kết nối được tới máy chủ MySQL. Hãy kiểm tra MySQL Hostname trong cấu hình.',
            default => 'Không thể kết nối MySQL cho bài lab. Hãy kiểm tra cấu hình và database bài thực hành.',
        };
        http_response_code(503);
        exit($message);
    }
}
