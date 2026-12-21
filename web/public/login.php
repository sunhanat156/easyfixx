<?php
session_start();

// 1. เคลียร์ Session เก่าทิ้งทั้งหมดเมื่อเข้ามาหน้า Login เพื่อความปลอดภัย (ป้องกัน Session ค้าง)
if (!empty($_SESSION)) {
    session_unset();
    session_destroy();
    session_start(); // เริ่ม Session ใหม่อีกครั้งให้เป็นค่าว่าง
}

require_once '../config/db.php';
$msg = ""; $msg_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $identifier = $_POST['identifier'];
    $password = $_POST['password'];
    try {
        // 1. เช็ค Admin
        $stmt = $conn->prepare("SELECT id, password, firstname, 'admin' as role FROM admins WHERE username = ?");
        $stmt->execute([$identifier]);
        $user = $stmt->fetch();

        // 2. เช็ค User (ลูกค้า)
        if (!$user) {
            $stmt = $conn->prepare("SELECT id, password, fullname as firstname, 'user' as role FROM users WHERE phone = ? AND status = 'active'");
            $stmt->execute([$identifier]);
            $user = $stmt->fetch();
        }

        // 3. เช็ค Tech (ช่าง)
        if (!$user) {
            $stmt = $conn->prepare("SELECT id, password, firstname, 'tech' as role, status FROM technicians WHERE phone = ? OR id_card_number = ?");
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();
            if ($user && $user['status'] !== 'approved') { 
                $msg = "บัญชีช่างของคุณอยู่ระหว่างรอการอนุมัติ"; 
                $msg_type = "warning"; 
                $user = false; 
            }
        }

        if ($user && password_verify($password, $user['password'])) {
            // 2. สร้าง Session ID ใหม่ ป้องกันการโจมตีแบบ Session Fixation
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id']; 
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['firstname'];
            
            // Redirect ตามสิทธิ์
            header("Location: ../index.php"); 
            exit();
        } else if($msg == "") { 
            $msg = "ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง"; 
            $msg_type = "error"; 
        }
    } catch (PDOException $e) { 
        $msg = "เกิดข้อผิดพลาดทางเทคนิค"; 
        $msg_type = "error"; 
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | EasyFixx - แพลตฟอร์มงานช่างครบวงจร</title>
    <link rel="icon" type="image/png" href="icon/easylogo.png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-blue: #003366;
            --accent-orange: #FF8C00;
            --soft-white: #f8f9fa;
        }

        body {
            font-family: 'Kanit', sans-serif;
            background: linear-gradient(135deg, var(--primary-blue) 0%, #001f3f 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
        }

        .login-container {
            width: 100%;
            max-width: 450px;
            padding: 15px;
        }

        .login-box {
            background: white;
            border-radius: 30px;
            padding: 40px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
            position: relative;
        }

        .logo-area {
            margin-top: -90px;
            margin-bottom: 20px;
        }

        .logo-login {
            width: 130px;
            height: 130px;
            object-fit: contain;
            background: white;
            padding: 10px;
            border-radius: 50%;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .form-control {
            border-radius: 12px;
            padding: 12px 15px;
            border: 1px solid #ddd;
            background: #fdfdfd;
        }

        .form-control:focus {
            box-shadow: 0 0 0 0.25 red; /* Hidden shadow */
            border-color: var(--accent-orange);
            box-shadow: 0 0 8px rgba(255, 140, 0, 0.2);
        }

        .input-group-text {
            border-radius: 12px 0 0 12px;
            background: #f1f1f1;
            border-right: none;
            color: var(--primary-blue);
        }

        .input-group .form-control {
            border-radius: 0 12px 12px 0;
            border-left: none;
        }

        .btn-orange {
            background: var(--accent-orange);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s ease;
        }

        .btn-orange:hover {
            background: #e67e00;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 140, 0, 0.3);
            color: white;
        }

        .register-link {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 500;
        }

        .register-link:hover {
            color: var(--accent-orange);
        }

        .divider {
            height: 1px;
            background: #eee;
            margin: 25px 0;
        }

        .password-toggle {
            cursor: pointer;
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            z-index: 10;
            color: #999;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-box text-center">
        <div class="logo-area">
            <img src="icon/easylogo.png" alt="EasyFixx Logo" class="logo-login">
        </div>

        <h3 class="fw-bold mb-1" style="color: var(--primary-blue);">เข้าสู่ระบบ</h3>
        <p class="text-muted small mb-4">ยินดีต้อนรับสู่ EasyFixx แพลตฟอร์มงานช่าง</p>

        <form method="POST">
            <div class="mb-3 text-start">
                <label class="form-label small ms-1">เบอร์โทรศัพท์ / ชื่อผู้ใช้งาน</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="identifier" class="form-control" placeholder="ระบุเบอร์โทรหรือชื่อผู้ใช้" required>
                </div>
            </div>

            <div class="mb-4 text-start">
                <label class="form-label small ms-1">รหัสผ่าน</label>
                <div class="input-group position-relative">
                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" id="passwordField" class="form-control" placeholder="ระบุรหัสผ่าน" required>
                    <i class="fa-solid fa-eye password-toggle" id="togglePass"></i>
                </div>
            </div>

            <button type="submit" name="login" class="btn btn-orange w-100 mb-3 shadow-sm">
                <i class="fa-solid fa-right-to-bracket me-2"></i> เข้าสู่ระบบ
            </button>

            <div class="divider"></div>

            <div class="small">
                <span class="text-muted">ยังไม่มีบัญชีสมาชิก?</span><br>
                <div class="mt-2">
                    <a href="register/user_register.php" class="register-link">สมัครสมาชิกลูกค้า</a>
                    <span class="mx-2 text-muted">|</span>
                    <a href="register/tech_register.php" class="register-link text-warning">สมัครเป็นช่างพาร์ทเนอร์</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    // แสดง/ซ่อนรหัสผ่าน
    const togglePass = document.querySelector('#togglePass');
    const passwordField = document.querySelector('#passwordField');

    togglePass.addEventListener('click', function() {
        const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordField.setAttribute('type', type);
        this.classList.toggle('fa-eye-slash');
    });

    // แจ้งเตือนด้วย SweetAlert2
    <?php if($msg): ?>
    Swal.fire({
        icon: '<?= $msg_type ?>',
        title: '<?= $msg ?>',
        confirmButtonColor: 'var(--primary-blue)',
        timer: 3000
    });
    <?php endif; ?>
</script>

</body>
</html>