<?php
$list = $book->getBookRand(10);
foreach($list as $r)
{
	?>
    <div class=book>
        <a href="index.php?mod=book&amp;ac=detail&amp;id=<?= rawurlencode($r["book_id"]) ?>"><?= htmlspecialchars($r["book_name"], ENT_QUOTES, "UTF-8") ?></a>
    </div>
    <?php	
}
?>