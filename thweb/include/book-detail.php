<?php

if (!defined('ROOT')) {
    return;
}

$bookId = getIndex('id');
$details = null;
if (is_string($bookId) && $bookId !== '') {
    $statement = connectLabDatabase()->prepare('SELECT book_name, description, price FROM book WHERE book_id = ?');
    $statement->execute([$bookId]);
    $details = $statement->fetch(PDO::FETCH_ASSOC);
}

if (!$details) {
    http_response_code(404);
    echo '<p>Không tìm thấy sách.</p>';
    return;
}
?>
<article class="book">
    <h2><?= htmlspecialchars($details['book_name'], ENT_QUOTES, 'UTF-8') ?></h2>
    <p><?= nl2br(htmlspecialchars($details['description'], ENT_QUOTES, 'UTF-8')) ?></p>
    <p><?= number_format((float) $details['price'], 0, ',', '.') ?> ₫</p>
</article>
