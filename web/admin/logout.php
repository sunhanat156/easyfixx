<?php
session_start();

// 1. ล้างค่าตัวแปร Session
$_SESSION = array();

// 2. ลบ Cookie ของ Session (ถ้ามี)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 3. ทำลาย Session
session_destroy();

// 4. ส่งกลับไปหน้า Login (อยู่ในโฟลเดอร์เดียวกัน)
header("Location: login.php"); 
exit();
?>