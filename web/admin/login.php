<?php
// 1. เริ่ม Session และเปิด Error Reporting เพื่อตรวจสอบการทำงาน
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 2. เรียกใช้ไฟล์เชื่อมต่อฐานข้อมูล
$db_path = '../config/db.php';
if (file_exists($db_path)) {
    require_once $db_path;
} else {
    die("ไม่พบไฟล์เชื่อมต่อฐานข้อมูลที่: " . realpath($db_path));
}

$msg = "";
$msg_type = "";

// 3. ส่วนประมวลผลการ Login (Logic)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login_admin'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    try {
        // ดึงข้อมูล Admin พร้อมชื่อตำแหน่ง (Role Name)
        $sql = "SELECT a.*, r.role_name 
                FROM admins a 
                JOIN roles r ON a.role_id = r.id 
                WHERE a.username = :username 
                LIMIT 1";
        
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($password, $admin['password'])) {
            // ล็อคอินสำเร็จ: เก็บข้อมูลใน Session
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['firstname'] . " " . $admin['lastname'];
            $_SESSION['admin_role'] = $admin['role_name'];

            $msg = "ยินดีต้อนรับคุณ " . $admin['firstname'];
            $msg_type = "success";
        } else {
            // ล็อคอินไม่สำเร็จ
            $msg = "Username หรือ Password ไม่ถูกต้อง";
            $msg_type = "error";
        }
    } catch (PDOException $e) {
        $msg = "เกิดข้อผิดพลาด: " . $e->getMessage();
        $msg_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบจัดการ - EasyFixx</title>
    <link rel="icon" type="image/png" href="../public/icon/easylogo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Kanit', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">

    <?php if ($msg != ""): ?>
    <script>
        Swal.fire({
            icon: '<?= $msg_type ?>',
            title: '<?= $msg_type == "success" ? "สำเร็จ" : "ข้อผิดพลาด" ?>',
            text: '<?= $msg ?>',
            confirmButtonColor: '#2563eb'
        }).then((result) => {
            if ('<?= $msg_type ?>' === 'success') {
                // แก้ไขจาก dashboard.php เป็น adminpanel.php ตามความต้องการของคุณ
                window.location.href = 'index.php'; 
            }
        });
    </script>
    <?php endif; ?>

    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200">
        <div class="p-8">
            <div class="text-center mb-10">
                <img src="../public/icon/easylogo.png" alt="Logo" class="h-16 mx-auto mb-4 object-contain">
                <h2 class="text-3xl font-bold text-slate-800 tracking-tight">Admin Login</h2>
                <p class="text-slate-500 italic text-sm">ระบบจัดการหลังบ้าน EasyFixx</p>
            </div>

            <form action="" method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Username</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i class="fas fa-user-shield"></i>
                        </span>
                        <input type="text" name="username" required 
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none transition" 
                            placeholder="ชื่อผู้ใช้งาน">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-2">Password</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i class="fas fa-key"></i>
                        </span>
                        <input type="password" name="password" required 
                            class="w-full pl-10 pr-4 py-3 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 outline-none transition" 
                            placeholder="รหัสผ่าน">
                    </div>
                </div>

                <button type="submit" name="login_admin" 
                    class="w-full bg-blue-600 text-white font-bold py-4 rounded-xl shadow-lg shadow-blue-200 hover:bg-blue-700 transition transform active:scale-95">
                    เข้าสู่ระบบ <i class="fas fa-sign-in-alt ml-2"></i>
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-100 text-center">
                <p class="text-sm text-slate-500 mb-2">ยังไม่มีบัญชีผู้ดูแล?</p>
                <a href="admin_register.php" class="text-blue-600 font-semibold hover:underline">
                    สร้างบัญชีแอดมินใหม่ที่นี่
                </a>
            </div>
            
            <div class="mt-4 text-center">
                <a href="../index.php" class="text-xs text-slate-400 hover:text-slate-600 transition">
                    <i class="fas fa-home mr-1"></i> กลับสู่หน้าเว็บไซต์หลัก
                </a>
            </div>
        </div>
    </div>

</body>
</html>