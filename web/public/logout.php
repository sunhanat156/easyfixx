<?php
session_start();

// 1. ล้างค่าตัวแปร Session ทั้งหมด
$_SESSION = array();

// 2. หากต้องการทำลาย Session อย่างสมบูรณ์ ต้องลบ Session Cookie ด้วย
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. ทำลาย Session ทิ้ง
session_destroy();

// 4. ป้องกันไม่ให้ Browser จำแคช (Cache) เพื่อป้องกันการกดปุ่มย้อนกลับ (Back)
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ออกจากระบบ | EasyFixx</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Kanit', sans-serif;
            background-color: #f8f9fa; /* สีพื้นหลังอ่อนๆ */
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
    </style>
</head>
<body>

    <script>
        // แสดง Popup แจ้งเตือนสวยงาม
        Swal.fire({
            icon: 'success',
            title: 'ออกจากระบบสำเร็จ',
            text: 'ขอบคุณที่ใช้บริการ EasyFixx แล้วพบกันใหม่ครับ',
            timer: 2000, // แสดง 2 วินาที
            showConfirmButton: false, // ไม่ต้องมีปุ่มกด
            allowOutsideClick: false, // ป้องกันการคลิกพื้นที่ว่างแล้ว Popup หายก่อนเวลา
            allowEscapeKey: false, // ป้องกันการกด ESC
            background: '#fff',
            confirmButtonColor: '#003366'
        }).then(() => {
            // เมื่อครบเวลา ให้เด้งไปหน้าแรก 
            // ใช้ replace เพื่อไม่ให้ Browser จำหน้า Logout ไว้ใน History
            window.location.replace('../index.php'); 
        });
    </script>

</body>
</html>