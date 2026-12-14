<?php
// Hàm lấy dữ liệu từ form POST
function postIndex($index, $value = "")
{
	if (!isset($_POST[$index])) return $value; // Nếu biến $_POST[$index] chưa tồn tại thì trả về giá trị mặc định $value
	return $_POST[$index]; // Nếu có thì trả về dữ liệu người dùng nhập
}

// Lấy dữ liệu từ form
$sm     = postIndex("submit"); // Nút submit
$ten    = postIndex("ten");    // Tên người dùng
$gt     = postIndex("gt");     // Giới tính
// Mảng chứa các loại file hình hợp lệ
$imageExtensions = [IMAGETYPE_PNG => "png", IMAGETYPE_JPEG => "jpg", IMAGETYPE_BMP => "bmp"];

// Nếu chưa nhấn submit thì quay về trang 1.php
if ($sm == "") {
	header("location:1.php");
	exit; // chuyển hướng về 1.php và dừng chương trình
}

// Biến chứa thông báo lỗi
$err = "";
// Kiểm tra tên có nhập chưa
if ($ten == "") $err .= "Phải nhập tên <br>";
// Kiểm tra giới tính có chọn chưa
if ($gt == "") $err .= "Phải chọn giới tính <br>";

// Kiểm tra nội dung ảnh và tạo tên file với phần mở rộng tương ứng.
$file = $_FILES["hinh"] ?? null;
if (!$file || $file["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"])) {
	$err .= "Lỗi file hình <br>";
} elseif ($err === "") {
	$image = @getimagesize($file["tmp_name"]);
	$extension = $imageExtensions[$image[2] ?? 0] ?? null;
	if ($extension === null) {
		$err .= "Không phải file hình <br>";
	} else {
		$name = bin2hex(random_bytes(16)) . "." . $extension;
		if (!move_uploaded_file($file["tmp_name"], __DIR__ . "/image/" . $name)) {
			$err .= "Không thể lưu file<br>";
		}
	}
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" ...>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<title>Lab5_3/2</title>
</head>

<body>
	<?php
	// Nếu có lỗi thì in ra lỗi
	if ($err != "")
		echo $err;
	else {
		// Nếu giới tính là 1 thì chào Anh, ngược lại chào Chị
		if ($gt == "1") echo "Chào Anh: " . htmlspecialchars($ten, ENT_QUOTES, "UTF-8");
		else echo "Chào Chị " . htmlspecialchars($ten, ENT_QUOTES, "UTF-8");
	?>
		<hr>
		<!-- Hiển thị hình ảnh đã upload -->
		<img src="image/<?php echo $name; ?>">
	<?php
	}
	?>
	<p>
		<!-- Link quay về trang 1.php -->
		<a href="1.php">Tiếp tục</a>
	</p>
</body>

</html>