<?php

if (!defined('ROOT')) {
    return;
}

$action = getIndex('ac');
$smtpReady = defined('LAB_SMTP_HOST') && LAB_SMTP_HOST !== ''
    && LAB_SMTP_USER !== '' && LAB_SMTP_PASS !== ''
    && filter_var(LAB_SMTP_RECIPIENT, FILTER_VALIDATE_EMAIL);

if ($action === 'sendmail') {
    ?>
    <fieldset>
        <legend>Gửi email thử nghiệm</legend>
        <?php if ($smtpReady): ?>
            <form method="post" action="index.php?mod=user&amp;ac=dosendmail">
                <p><label for="message">Nội dung</label></p>
                <textarea id="message" name="message" rows="15" cols="40" required></textarea>
                <p><button type="submit">Gửi email thử</button></p>
            </form>
        <?php else: ?>
            <p>Chưa cấu hình SMTP cho bài lab này.</p>
        <?php endif; ?>
    </fieldset>
    <?php
    return;
}

if ($action === 'finish') {
    echo '<p>Hoàn tất bài thực hành gửi email.</p>';
    return;
}

if ($action !== 'dosendmail') {
    return;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo '<p>Hãy gửi email từ biểu mẫu của bài lab.</p>';
    return;
}

if (!$smtpReady) {
    http_response_code(503);
    echo '<p>Chưa cấu hình SMTP cho bài lab này.</p>';
    return;
}

$message = $_POST['message'] ?? '';
if (!is_string($message) || trim($message) === '') {
    http_response_code(400);
    echo '<p>Vui lòng nhập nội dung email.</p>';
    return;
}

require_once ROOT . '/lib/PHPMailer/PHPMailerAutoload.php';
$mail = new PHPMailer();
$mail->isSMTP();
$mail->Host = LAB_SMTP_HOST;
$mail->Port = 587;
$mail->SMTPAuth = true;
$mail->SMTPSecure = 'tls';
$mail->Timeout = 10;
$mail->Username = LAB_SMTP_USER;
$mail->Password = LAB_SMTP_PASS;
$mail->CharSet = 'UTF-8';
$mail->setFrom(LAB_SMTP_USER, 'Bookstore online');
$mail->addAddress(LAB_SMTP_RECIPIENT);
$mail->Subject = 'Thử gửi email từ bài Lab 10';
$mail->Body = $message;

if ($mail->send()) {
    echo '<p>Gửi email thành công.</p>';
} else {
    error_log('LABTHWEB SMTP: ' . $mail->ErrorInfo);
    http_response_code(502);
    echo '<p>Không gửi được email. Hãy kiểm tra cấu hình SMTP.</p>';
}
