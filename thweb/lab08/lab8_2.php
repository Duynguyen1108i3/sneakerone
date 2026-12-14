<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" 
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Lab8_2 - PDO - MySQL - select - insert - parameter</title>
</head>

<body>
    <?php
    // ------------------- KẾT NỐI CSDL -------------------
    require_once dirname(__DIR__) . "/include/database.php";
    $pdh = connectLabDatabase();

    // ------------------- TRUY VẤN SELECT -------------------
    $search = "a"; // từ khóa tìm kiếm
    $sql = "select * from publisher where pub_name like :ten"; // câu lệnh SQL có tham số
    $stm = $pdh->prepare($sql); // chuẩn bị câu lệnh
    $stm->bindValue(":ten", "%$search%"); // gán giá trị cho tham số :ten
    $stm->execute(); // thực thi câu lệnh
    $rows = $stm->fetchAll(PDO::FETCH_ASSOC); // lấy tất cả kết quả dưới dạng mảng kết hợp

    // In kết quả ra màn hình
    echo "<pre>";
    print_r($rows); // hiển thị mảng kết quả
    echo "</pre>";
    echo "<hr>";

    if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
        // INSERT với tham số. Chạy lại bài sẽ giữ nguyên loại sách đã có.
        $sql = "INSERT INTO category (cat_id, cat_name) VALUES (:maloai, :tenloai)
                ON DUPLICATE KEY UPDATE cat_id = cat_id";
        $stm = $pdh->prepare($sql);
        $stm->execute([":maloai" => "LS1", ":tenloai" => "Lịch sử"]);
        echo $stm->rowCount() ? "Đã thêm 1 loại sách" : "Loại sách LS1 đã tồn tại.";
    }
    ?>
    <form method="post">
        <button type="submit">Thử thêm loại sách LS1</button>
    </form>
</body>

</html>
