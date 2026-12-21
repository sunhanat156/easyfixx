<?php 
// 1. เปิดการแสดง Error เพื่อดูสาเหตุที่แท้จริง (ถ้าแก้ Path แล้วยังไม่หาย จะได้เห็น Error)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. ตรวจสอบ Path ของไฟล์เชื่อมต่อฐานข้อมูล
// โครงสร้างคือ: chang/admin/admin_register.php เรียกไปที่ chang/config/db.php
$db_path = '../config/db.php';

if (file_exists($db_path)) {
    require_once $db_path; 
} else {
    die("ไม่พบไฟล์เชื่อมต่อฐานข้อมูลที่: " . realpath($db_path));
}

$msg = "";
$msg_type = "";

// --- ส่วนประมวลผลการสมัคร ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_admin'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $firstname = $_POST['firstname'];
    $lastname = $_POST['lastname'];
    $phone = $_POST['phone'];
    $role_id = $_POST['role_id'];

    try {
        $check = $conn->prepare("SELECT id FROM admins WHERE username = ?");
        $check->execute([$username]);
        
        if ($check->rowCount() > 0) {
            $msg = "Username นี้มีผู้ใช้งานแล้ว";
            $msg_type = "error";
        } else {
            $sql = "INSERT INTO admins (username, password, firstname, lastname, phone, role_id) 
                    VALUES (:username, :password, :firstname, :lastname, :phone, :role_id)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':username' => $username,
                ':password' => $password,
                ':firstname' => $firstname,
                ':lastname' => $lastname,
                ':phone' => $phone,
                ':role_id' => $role_id
            ]);
            $msg = "ลงทะเบียนสำเร็จ!";
            $msg_type = "success";
        }
    } catch(PDOException $e) {
        $msg = "Database Error: " . $e->getMessage();
        $msg_type = "error";
    }
}

// ดึง Roles (ตรวจสอบว่าตาราง roles มีข้อมูลแล้วหรือยัง)
try {
    $stmt_roles = $conn->query("SELECT * FROM roles WHERE role_name IN ('CEO', 'Admin')");
    $roles = $stmt_roles->fetchAll();
} catch(PDOException $e) {
    $roles = []; // ป้องกันหน้าเว็บล่มถ้าไม่มีตาราง
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ลงทะเบียนผู้ดูแลระบบ - EasyFixx</title>
    <link rel="icon" type="image/png" href="../public/icon/easylogo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>body { font-family: 'Kanit', sans-serif; }</style>
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">

    <?php if ($msg != ""): ?>
    <script>
        Swal.fire({
            icon: '<?= $msg_type == "success" ? "success" : "error" ?>',
            title: '<?= $msg_type == "success" ? "สำเร็จ" : "แจ้งเตือน" ?>',
            text: '<?= $msg ?>',
            confirmButtonColor: '#2563eb'
        }).then(() => {
            if ('<?= $msg_type ?>' === 'success') { window.location.href = '../index.php'; }
        });
    </script>
    <?php endif; ?>

    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl overflow-hidden">
        <div class="p-8">
            <div class="text-center mb-8">
                <img src="../public/icon/easylogo.png" alt="Logo" class="h-16 mx-auto mb-4">
                <h2 class="text-2xl font-bold text-slate-800">Admin Register</h2>
            </div>

            <form action="" method="POST" class="space-y-4">
                <input type="text" name="username" placeholder="Username" required class="w-full px-4 py-3 rounded-xl border outline-none focus:ring-2 focus:ring-blue-500">
                <input type="password" name="password" placeholder="Password" required class="w-full px-4 py-3 rounded-xl border outline-none focus:ring-2 focus:ring-blue-500">
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="firstname" placeholder="ชื่อ" required class="px-4 py-3 rounded-xl border outline-none">
                    <input type="text" name="lastname" placeholder="นามสกุล" required class="px-4 py-3 rounded-xl border outline-none">
                </div>
                <input type="tel" name="phone" placeholder="เบอร์โทรศัพท์" required class="w-full px-4 py-3 rounded-xl border outline-none">
                
                <select name="role_id" required class="w-full px-4 py-3 rounded-xl border outline-none bg-white">
                    <option value="">-- เลือกตำแหน่ง --</option>
                    <?php foreach($roles as $role): ?>
                        <option value="<?= $role['id'] ?>"><?= $role['role_name'] ?></option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" name="register_admin" class="w-full bg-blue-600 text-white font-bold py-4 rounded-xl hover:bg-blue-700 transition">
                    ลงทะเบียน
                </button>
            </form>
        </div>
    </div>

</body>
</html>