<?php
$list = $book->getRand(10);
foreach($list as $r)
{
	?>
    <div class=book>
        <a href="index.php?mod=book&amp;ac=detail&amp;id=<?= rawurlencode($r["book_id"]) ?>"><?= htmlspecialchars($r["book_name"], ENT_QUOTES, "UTF-8") ?></a><br />
        <a href="index.php?mod=cart&ac=add&id=<?php echo $r["book_id"];?>">Mua hàng</a>
    </div>
    <?php	
}
?>