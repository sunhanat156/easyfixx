<?php 
require_once '../../config/db.php'; 
$msg = ""; $msg_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_user'])) {
    $fullname = trim($_POST['firstname']) . " " . trim($_POST['lastname']);
    $phone = trim($_POST['phone']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // ตรวจสอบ Checkbox ยอมรับเงื่อนไข
    if(!isset($_POST['agree_terms'])){
        $msg = "กรุณายอมรับข้อกำหนดและเงื่อนไข"; $msg_type = "error";
    } else {
        try {
            $check = $conn->prepare("SELECT id FROM users WHERE phone = ?");
            $check->execute([$phone]);
            if ($check->rowCount() > 0) {
                $msg = "เบอร์โทรศัพท์นี้ถูกใช้งานแล้ว"; $msg_type = "error";
            } else {
                $sql = "INSERT INTO users (fullname, phone, status, password) VALUES (?, ?, 'active', ?)";
                $conn->prepare($sql)->execute([$fullname, $phone, $password]);
                $msg = "สมัครสมาชิกสำเร็จ!"; $msg_type = "success";
            }
        } catch(PDOException $e) { 
            $msg = "เกิดข้อผิดพลาด: " . $e->getMessage(); $msg_type = "error"; 
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิกลูกค้า | EasyFixx</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-blue: #003366;
            --accent-orange: #FF8C00;
            --light-bg: #f4f7f9;
        }

        body {
            font-family: 'Kanit', sans-serif;
            background: linear-gradient(135deg, #f4f7f9 0%, #e9ecef 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .reg-card {
            border: none;
            border-radius: 25px;
            box-shadow: 0 15px 35px rgba(0, 51, 102, 0.1);
            overflow: hidden;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }

        .reg-header {
            background-color: var(--primary-blue);
            padding: 30px;
            text-align: center;
            color: white;
            position: relative;
            overflow: hidden;
        }
        
        /* Pattern ตกแต่ง Header */
        .reg-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 10%, transparent 10%);
            background-size: 20px 20px;
            opacity: 0.3;
        }

        .logo-img {
            max-width: 100px;
            background: white;
            padding: 10px;
            border-radius: 18px;
            margin-bottom: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
            position: relative;
            z-index: 2;
        }

        .form-label {
            font-weight: 500;
            color: var(--primary-blue);
            font-size: 0.95rem;
            margin-bottom: 8px;
        }

        .input-group-text {
            background-color: #fff;
            border: 1px solid #dee2e6;
            border-right: none;
            color: var(--primary-blue);
            border-radius: 12px 0 0 12px;
            padding-left: 15px;
        }

        .form-control {
            border-left: none;
            border-radius: 0 12px 12px 0;
            padding: 12px;
            background-color: #fff;
            font-size: 0.95rem;
        }

        .form-control:focus {
            box-shadow: none;
            border-color: var(--primary-blue);
        }
        
        .input-group:focus-within .input-group-text {
            border-color: var(--primary-blue);
        }

        /* --- New Terms & Conditions Style --- */
        .terms-wrapper {
            background-color: #f8faff;
            border: 1px solid #e1e8ed;
            border-radius: 12px;
            padding: 20px 15px 20px 20px; /* Right padding less for scrollbar */
        }

        .terms-scroll {
            height: 200px; /* สูงขึ้นเล็กน้อยเพื่อให้อ่านง่าย */
            overflow-y: auto;
            padding-right: 10px;
        }

        .term-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 12px;
            font-size: 0.85rem;
            color: #4a5568;
            line-height: 1.6;
        }

        .term-item:last-child {
            margin-bottom: 0;
        }

        .term-number {
            flex-shrink: 0;
            width: 24px;
            height: 24px;
            background-color: var(--primary-blue);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
            margin-right: 12px;
            margin-top: 2px;
        }

        .term-text strong {
            color: var(--primary-blue);
            font-weight: 600;
        }

        /* Custom Scrollbar */
        .terms-scroll::-webkit-scrollbar {
            width: 6px;
        }
        .terms-scroll::-webkit-scrollbar-track {
            background: #edf2f7;
            border-radius: 10px;
        }
        .terms-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 10px;
        }
        .terms-scroll::-webkit-scrollbar-thumb:hover {
            background: var(--accent-orange);
        }
        /* --- End Terms Style --- */

        .btn-orange {
            background: linear-gradient(45deg, var(--accent-orange), #ffae42);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(255, 140, 0, 0.2);
        }

        .btn-orange:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 15px rgba(255, 140, 0, 0.3);
            color: white;
        }

        .login-link {
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s;
        }

        .login-link:hover {
            color: var(--accent-orange);
        }

        @media (max-width: 576px) {
            .reg-card { border-radius: 0; min-height: 100vh; }
            body { background: #fff; align-items: flex-start; }
            .reg-header { border-radius: 0 0 25px 25px; }
        }
    </style>
</head>
<body>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card reg-card">
                <div class="reg-header">
                    <img src="../icon/easylogo.png" alt="EasyFixx Logo" class="logo-img">
                    <h4 class="mb-1 fw-bold position-relative" style="z-index:2;">สร้างบัญชีผู้ใช้งาน</h4>
                    <p class="small mb-0 opacity-75 position-relative" style="z-index:2;">ลงทะเบียนเพื่อเริ่มใช้งานบริการช่างมืออาชีพ</p>
                </div>
                
                <div class="card-body p-4 p-md-5">
                    <form method="POST" id="regForm">
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label">ชื่อจริง</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-user small"></i></span>
                                    <input type="text" name="firstname" class="form-control" placeholder="ระบุชื่อจริง" required>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label">นามสกุล</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-user small"></i></span>
                                    <input type="text" name="lastname" class="form-control" placeholder="ระบุนามสกุล" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">เบอร์โทรศัพท์ <span class="text-muted small fw-normal">(ใช้สำหรับเข้าสู่ระบบ)</span></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-phone small"></i></span>
                                <input type="tel" name="phone" class="form-control" placeholder="08XXXXXXXX" pattern="[0-9]{10}" title="กรุณากรอกเบอร์โทรศัพท์ 10 หลัก" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">รหัสผ่าน</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-lock small"></i></span>
                                <input type="password" name="password" class="form-control" placeholder="กำหนดรหัสผ่านอย่างน้อย 6 ตัว" minlength="6" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label mb-0"><i class="fa-solid fa-file-contract me-2 text-warning"></i>ข้อกำหนดและเงื่อนไข</label>
                                <span class="badge bg-light text-secondary border">กรุณาอ่านให้ครบถ้วน</span>
                            </div>
                            
                            <div class="terms-wrapper">
                                <div class="terms-scroll">
                                    <div class="term-item">
                                        <div class="term-number">1</div>
                                        <div class="term-text">
                                            <strong>ข้อมูลที่ถูกต้อง:</strong> ผู้ใช้บริการยืนยันว่าข้อมูลส่วนตัวที่ลงทะเบียนเป็นข้อมูลจริงและเป็นปัจจุบัน เพื่อความสะดวกในการติดต่อ
                                        </div>
                                    </div>
                                    <div class="term-item">
                                        <div class="term-number">2</div>
                                        <div class="term-text">
                                            <strong>อายุผู้ใช้งาน:</strong> ผู้สมัครต้องมีอายุไม่ต่ำกว่า 18 ปีบริบูรณ์ ณ วันที่สมัครสมาชิก
                                        </div>
                                    </div>
                                    <div class="term-item">
                                        <div class="term-number">3</div>
                                        <div class="term-text">
                                            <strong>ความปลอดภัยหน้างาน:</strong> ผู้ใช้บริการต้องเตรียมพื้นที่ให้ปลอดภัยสำหรับช่าง และเก็บของมีค่าให้เรียบร้อย
                                        </div>
                                    </div>
                                    <div class="term-item">
                                        <div class="term-number">4</div>
                                        <div class="term-text">
                                            <strong>การชำระเงิน:</strong> ชำระค่าบริการตามราคาที่ตกลงไว้ในระบบ EasyFixx หรือตามใบเสนอราคาที่ได้รับอนุมัติเท่านั้น
                                        </div>
                                    </div>
                                    <div class="term-item">
                                        <div class="term-number">5</div>
                                        <div class="term-text">
                                            <strong>การติดต่อช่าง:</strong> ห้ามจ้างงานช่างโดยตรง (Direct Dealing) โดยไม่ผ่านระบบ เพื่อความปลอดภัยและการรับประกัน
                                        </div>
                                    </div>
                                    <div class="term-item">
                                        <div class="term-number">6</div>
                                        <div class="term-text">
                                            <strong>มารยาทและการปฏิบัติ:</strong> โปรดใช้วาจาที่สุภาพต่อช่าง หากมีการคุกคาม ระบบขอสงวนสิทธิ์ในการระงับบัญชี
                                        </div>
                                    </div>
                                    <div class="term-item">
                                        <div class="term-number">7</div>
                                        <div class="term-text">
                                            <strong>การยกเลิกงาน:</strong> ต้องแจ้งล่วงหน้าอย่างน้อย 3 ชั่วโมงก่อนเวลานัด มิฉะนั้นอาจมีค่าธรรมเนียม
                                        </div>
                                    </div>
                                    <div class="term-item">
                                        <div class="term-number">8</div>
                                        <div class="term-text">
                                            <strong>ความรับผิดชอบ:</strong> EasyFixx เป็นแพลตฟอร์มจับคู่ ความเสียหายจากเนื้องานอยู่ภายใต้ความรับผิดชอบของช่าง
                                        </div>
                                    </div>
                                    <div class="term-item">
                                        <div class="term-number">9</div>
                                        <div class="term-text">
                                            <strong>การรับประกัน:</strong> การรับประกันงานซ่อม ครอบคลุมเฉพาะงานที่จ้างผ่านระบบเท่านั้น
                                        </div>
                                    </div>
                                    <div class="term-item">
                                        <div class="term-number">10</div>
                                        <div class="term-text">
                                            <strong>บัญชีผู้ใช้:</strong> ผู้ใช้บริการต้องเก็บรักษารหัสผ่านเป็นความลับ และรับผิดชอบต่อการกระทำผ่านบัญชีของตน
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-check mt-3 ps-4">
                                <input class="form-check-input" type="checkbox" name="agree_terms" id="agreeTerm" required style="transform: scale(1.2); cursor: pointer;">
                                <label class="form-check-label ms-2 small text-secondary" for="agreeTerm" style="cursor: pointer;">
                                    ฉันได้อ่านและยอมรับ <a href="#" class="text-decoration-none fw-bold" style="color: var(--accent-orange);">ข้อกำหนดและเงื่อนไข</a> ทั้งหมด
                                </label>
                            </div>
                        </div>
                        <button type="submit" name="register_user" class="btn btn-orange w-100 shadow-sm mb-4">
                            ยืนยันการสมัครสมาชิก <i class="fa-solid fa-arrow-right ms-2"></i>
                        </button>

                        <div class="text-center">
                            <p class="small text-muted mb-2">มีบัญชีอยู่แล้ว? <a href="../login.php" class="login-link">เข้าสู่ระบบที่นี่</a></p>
                            <div class="mt-3">
                                <span class="text-muted small">ต้องการร่วมงานกับเรา?</span>
                                <a href="tech_register.php" class="d-inline-flex align-items-center ms-2 px-3 py-1 rounded-pill bg-light text-decoration-none border" style="color: var(--accent-orange); font-size: 0.85rem; font-weight: 600;">
                                    <i class="fa-solid fa-helmet-safety me-2"></i>สมัครเป็นช่าง
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <p class="text-center mt-4 text-muted small opacity-75">© 2026 EasyFixx. All Rights Reserved.</p>
        </div>
    </div>
</div>

<?php if($msg): ?>
<script>
    Swal.fire({
        icon: '<?=$msg_type?>',
        title: '<?=$msg?>',
        confirmButtonColor: 'var(--primary-blue)',
        timer: 2500,
        showConfirmButton: false
    }).then(() => {
        <?php if($msg_type == "success") echo "window.location.href='../login.php';"; ?>
    });
</script>
<?php endif; ?>

</body>
</html>