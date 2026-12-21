<?php
session_start();
require_once '../config/db.php';
$msg = ""; $msg_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login_tech'])) {
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];

    try {
        $stmt = $conn->prepare("SELECT * FROM technicians WHERE phone = ?");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // ตรวจสอบสถานะการอนุมัติ
            if ($user['status'] === 'pending') {
                $msg = "บัญชีของท่านอยู่ระหว่างรอการอนุมัติ"; 
                $msg_type = "warning";
            } elseif ($user['status'] === 'inactive') {
                $msg = "บัญชีนี้ถูกระงับการใช้งานชั่วคราว"; 
                $msg_type = "error";
            } else {
                // Login สำเร็จ
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = 'tech';
                $_SESSION['name'] = $user['firstname'];
                $_SESSION['last_login'] = date("Y-m-d H:i:s");
                
                $msg = "ยินดีต้อนรับเข้าสู่ระบบ";
                $msg_type = "success";
            }
        } else {
            $msg = "เบอร์โทรศัพท์หรือรหัสผ่านไม่ถูกต้อง"; 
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
    <title>เข้าสู่ระบบช่าง | EasyFixx Partner</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --dark-blue: #001f3f;
            --primary-blue: #003366;
            --accent-orange: #FF8C00;
            --soft-white: #f8f9fa;
        }

        body {
            background: radial-gradient(circle at center, #003366 0%, #001f3f 100%);
            font-family: 'Kanit', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 450px;
            perspective: 1000px;
        }

        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 30px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.3);
            padding: 50px 40px;
            border: 1px solid rgba(255,255,255,0.2);
            transition: transform 0.3s ease;
        }

        .logo-area {
            margin-bottom: 30px;
        }

        .logo-area img {
            max-width: 160px;
            filter: drop-shadow(0 5px 10px rgba(0,0,0,0.1));
        }

        .welcome-text {
            color: var(--primary-blue);
            font-weight: 600;
            margin-bottom: 5px;
        }

        .subtitle {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 30px;
        }

        .form-label {
            font-weight: 500;
            font-size: 0.85rem;
            color: var(--primary-blue);
            margin-left: 5px;
        }

        .input-group {
            background: var(--soft-white);
            border-radius: 15px;
            overflow: hidden;
            border: 1px solid #eee;
            transition: 0.3s;
        }

        .input-group:focus-within {
            border-color: var(--accent-orange);
            box-shadow: 0 0 0 4px rgba(255, 140, 0, 0.1);
        }

        .input-group-text {
            background: transparent;
            border: none;
            color: #aaa;
            padding-left: 20px;
        }

        .form-control {
            background: transparent;
            border: none;
            padding: 15px 15px 15px 5px;
            font-size: 1rem;
        }

        .form-control:focus {
            box-shadow: none;
            background: transparent;
        }

        .btn-tech {
            background: linear-gradient(45deg, var(--accent-orange), #ffae42);
            color: white;
            border: none;
            border-radius: 15px;
            padding: 15px;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            margin-top: 10px;
            box-shadow: 0 10px 20px rgba(255, 140, 0, 0.2);
            transition: 0.3s;
        }

        .btn-tech:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 25px rgba(255, 140, 0, 0.3);
            color: white;
        }

        .footer-links {
            margin-top: 30px;
            font-size: 0.9rem;
        }

        .link-register {
            color: var(--accent-orange);
            text-decoration: none;
            font-weight: 600;
        }

        .link-register:hover {
            text-decoration: underline;
        }

        .btn-back {
            position: fixed;
            top: 20px;
            left: 20px;
            color: white;
            text-decoration: none;
            font-size: 0.9rem;
            opacity: 0.8;
            transition: 0.3s;
        }

        .btn-back:hover {
            opacity: 1;
            color: var(--accent-orange);
        }
    </style>
</head>
<body>

    <a href="../index.php" class="btn-back">
        <i class="fa-solid fa-chevron-left me-2"></i> กลับหน้าเลือกประเภทผู้ใช้
    </a>

    <div class="login-container">
        <div class="login-card text-center">
            <div class="logo-area">
                <img src="icon/easylogo.png" alt="EasyFixx Logo">
            </div>
            
            <h3 class="welcome-text">ระบบพาร์ทเนอร์ช่าง</h3>
            <p class="subtitle">เข้าสู่ระบบจัดการงานและตารางเวลาของท่าน</p>

            <form method="POST" autocomplete="off">
                <div class="text-start mb-3">
                    <label class="form-label">เบอร์โทรศัพท์</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                        <input type="tel" name="phone" class="form-control" placeholder="08XXXXXXXX" required>
                    </div>
                </div>

                <div class="text-start mb-4">
                    <label class="form-label">รหัสผ่าน</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" name="login_tech" class="btn btn-tech">
                    เข้าสู่ระบบ <i class="fa-solid fa-arrow-right-to-bracket ms-2"></i>
                </button>

                <div class="footer-links">
                    <p class="text-muted mb-2">ยังไม่ได้เป็นพาร์ทเนอร์ช่าง?</p>
                    <a href="register/tech_register.php" class="link-register">
                        ลงทะเบียนร่วมงานกับเราที่นี่ <i class="fa-solid fa-circle-plus ms-1"></i>
                    </a>
                </div>
            </form>
        </div>
        <p class="text-center mt-4 text-white-50 small">© 2026 EasyFixx Technician Platform</p>
    </div>

    <?php if($msg): ?>
    <script>
        Swal.fire({
            icon: '<?=$msg_type?>',
            title: '<?=$msg?>',
            confirmButtonColor: 'var(--primary-blue)',
            timer: <?php echo ($msg_type == "success") ? "2000" : "3500"; ?>,
            showConfirmButton: <?php echo ($msg_type == "success") ? "false" : "true"; ?>
        }).then(() => {
            <?php if($msg_type == "success"): ?>
                window.location.href = "../tech_dashboard/index.php";
            <?php endif; ?>
        });
    </script>
    <?php endif; ?>

</body>
</html>