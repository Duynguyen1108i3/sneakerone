<?php
if (!defined("ROOT"))
{
	echo "Err!"; exit;	
}
	$book = new Book();
	$ac=getIndex("ac", "home");
	if ($ac=="home")
		{
			include ROOT."/module/book/home.php";
		}
	if ($ac=="list")
		{
			include ROOT."/module/book/list.php";
		}
	if ($ac=="detail")
		{
			include dirname(ROOT, 2) . "/include/book-detail.php";	
		}
	if ($ac=="search")
		{
			include ROOT."/module/book/search.php";	
		}

?>