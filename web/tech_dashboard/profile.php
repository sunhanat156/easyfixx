<?php
session_start();
require_once '../config/db.php';

// 1. ตรวจสอบสิทธิ์ (ต้องเป็นช่างเท่านั้น)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tech') {
    header("Location: ../public/login.php");
    exit();
}

$tech_id = $_SESSION['user_id'];

// ==========================================
// 2. จัดการ AJAX Request (อัปเดตข้อมูล)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    header('Content-Type: application/json');
    try {
        $phone = $_POST['phone'] ?? '';
        $emerg_name = $_POST['emerg_name'] ?? '';
        $emerg_phone = $_POST['emerg_phone'] ?? '';
        $emerg_relation = $_POST['emerg_relation'] ?? '';

        $stmt = $conn->prepare("UPDATE technicians SET phone = ?, emerg_name = ?, emerg_phone = ?, emerg_relation = ? WHERE id = ?");
        if ($stmt->execute([$phone, $emerg_name, $emerg_phone, $emerg_relation, $tech_id])) {
            echo json_encode(['status' => 'success', 'message' => 'อัปเดตข้อมูลโปรไฟล์เรียบร้อยแล้ว']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถอัปเดตข้อมูลได้']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// ==========================================
// 3. ดึงข้อมูลช่างจากฐานข้อมูล
// ==========================================
$tech = null;
try {
    $stmt = $conn->prepare("
        SELECT t.*, c.name as category_name 
        FROM technicians t
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE t.id = ?
    ");
    $stmt->execute([$tech_id]);
    $tech = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // อัปเดตชื่อใน Session เผื่อมีการเปลี่ยนแปลง
    $_SESSION['fullname'] = $tech['firstname'] . ' ' . $tech['lastname'];
    
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

if (!$tech) {
    session_destroy();
    header("Location: ../public/login.php");
    exit();
}

// ฟังก์ชันแปลงรูปแบบเบอร์โทร และปิดบังเลขบัตรประชาชน
function formatPhone($phone) {
    if(strlen($phone) == 10) {
        return substr($phone, 0, 3) . '-' . substr($phone, 3, 3) . '-' . substr($phone, 6, 4);
    }
    return $phone;
}

function maskIdCard($idCard) {
    if(strlen($idCard) == 13) {
        return 'x-xxxx-xxxx-' . substr($idCard, 9, 4);
    }
    return 'ไม่ระบุ';
}

function formatThaiDateOnly($date) {
    if (empty($date)) return "-";
    $time = strtotime($date);
    $thai_months = ["", "มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน", "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม", "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"];
    return date('d', $time) . ' ' . $thai_months[date('n', $time)] . ' ' . (date('Y', $time) + 543);
}

// กำหนดสีและข้อความของสถานะช่าง
$status_class = 'bg-warning text-warning';
$status_text = 'รอตรวจสอบ';
$status_icon = 'fa-clock';

if ($tech['status'] == 'approved') {
    $status_class = 'bg-success text-success';
    $status_text = 'ยืนยันตัวตนแล้ว';
    $status_icon = 'fa-check-circle';
} elseif ($tech['status'] == 'blocked') {
    $status_class = 'bg-danger text-danger';
    $status_text = 'ถูกระงับการใช้งาน';
    $status_icon = 'fa-ban';
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>โปรไฟล์ของฉัน | Chang Tech</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #4338ca;
            --primary-light: #e0e7ff;
            --primary-gradient: linear-gradient(135deg, #4338ca, #3b82f6);
            --secondary: #f59e0b;
            --danger: #ef4444;
            --success: #10b981;
            --info: #0ea5e9;
            --bg-body: #f8fafc;
            --card-bg: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
        }

        body { 
            background-color: var(--bg-body); 
            font-family: 'Kanit', sans-serif;
            color: var(--text-main);
            padding-top: 0; /* Header is transparent here */
            padding-bottom: 95px; 
            -webkit-tap-highlight-color: transparent;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-slide-up { animation: slideUp 0.4s ease-out forwards; }
        
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        /* --- Profile Header (Curved Background) --- */
        .profile-header-bg {
            background: var(--primary-gradient);
            padding: 50px 20px 80px 20px;
            border-bottom-left-radius: 40px;
            border-bottom-right-radius: 40px;
            color: white;
            text-align: center;
            position: relative;
            box-shadow: 0 10px 30px rgba(67, 56, 202, 0.2);
        }

        .profile-avatar-container {
            margin-top: -60px;
            text-align: center;
            position: relative;
            z-index: 10;
        }

        .profile-avatar {
            width: 120px;
            height: 120px;
            background: #ffffff;
            border-radius: 50%;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: var(--primary);
            font-weight: 700;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border: 5px solid var(--bg-body);
        }

        .profile-name { font-weight: 700; font-size: 1.4rem; margin-top: 15px; color: var(--text-main); }
        .profile-category { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 10px; }

        /* --- Cards --- */
        .info-card {
            background: var(--card-bg); border-radius: 24px; padding: 20px; margin-bottom: 18px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.03); border: 1px solid rgba(0,0,0,0.02);
        }
        .card-title {
            font-weight: 700; font-size: 1.1rem; margin-bottom: 15px; color: var(--text-main);
            display: flex; align-items: center; gap: 8px;
        }

        .info-list { display: flex; flex-direction: column; gap: 15px; }
        .info-item { display: flex; align-items: flex-start; gap: 12px; }
        .info-icon {
            width: 36px; height: 36px; border-radius: 12px;
            background: var(--primary-light); color: var(--primary);
            display: flex; align-items: center; justify-content: center; font-size: 1rem;
            flex-shrink: 0;
        }
        .info-text { display: flex; flex-direction: column; }
        .info-label { font-size: 0.75rem; color: var(--text-muted); margin-bottom: 2px; }
        .info-value { font-size: 0.95rem; font-weight: 500; color: var(--text-main); }

        /* --- Buttons --- */
        .btn-edit {
            background: #f1f5f9; color: var(--text-main); border: none;
            padding: 14px; border-radius: 16px; font-weight: 600; font-size: 0.95rem;
            display: flex; justify-content: center; align-items: center; gap: 8px;
            transition: all 0.2s; width: 100%; margin-bottom: 12px;
        }
        .btn-edit:active { background: #e2e8f0; transform: scale(0.98); }

        .btn-logout {
            background: #fee2e2; color: #dc2626; border: none;
            padding: 14px; border-radius: 16px; font-weight: 600; font-size: 0.95rem;
            display: flex; justify-content: center; align-items: center; gap: 8px;
            transition: all 0.2s; width: 100%;
        }
        .btn-logout:active { background: #fecaca; transform: scale(0.98); }

        /* --- Bottom Navigation --- */
        .bottom-nav {
            position: fixed; bottom: 0; left: 0; right: 0;
            background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(10px);
            height: 75px; display: flex; justify-content: space-around; align-items: center;
            box-shadow: 0 -10px 25px rgba(0,0,0,0.04);
            border-top-left-radius: 25px; border-top-right-radius: 25px;
            padding-bottom: env(safe-area-inset-bottom); z-index: 1000;
        }
        .nav-item {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #94a3b8; text-decoration: none; width: 60px; height: 100%; gap: 5px;
            position: relative; transition: all 0.3s ease;
        }
        .nav-item i { font-size: 1.3rem; transition: transform 0.3s; z-index: 2; }
        .nav-item span { font-size: 0.7rem; font-weight: 500; z-index: 2; }
        .nav-item.active { color: var(--primary); }
        .nav-item.active i { transform: translateY(-3px); }
        .nav-item.active::before {
            content: ''; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
            width: 55px; height: 55px; background: var(--primary-light); border-radius: 20px; z-index: 1; opacity: 0.5;
        }

        /* SweetAlert Input Focus */
        .swal2-input:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 3px rgba(67, 56, 202, 0.1) !important; }

        @media (min-width: 768px) {
            .bottom-nav { display: none; }
            body { padding-bottom: 30px; }
            .container { max-width: 600px; margin: 0 auto; }
        }
    </style>
</head>
<body>

    <div class="profile-header-bg animate-slide-up">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-bold fs-5">โปรไฟล์</div>
            <div>
                <span class="badge <?= $status_class ?> bg-opacity-25 rounded-pill px-3 py-2 fw-bold" style="font-size: 0.8rem;">
                    <i class="fas <?= $status_icon ?> me-1"></i> <?= $status_text ?>
                </span>
            </div>
        </div>
    </div>

    <main class="container px-3">
        
        <div class="profile-avatar-container animate-slide-up">
            <div class="profile-avatar">
                <?= mb_substr($tech['firstname'], 0, 1) ?>
            </div>
            <div class="profile-name"><?= htmlspecialchars($tech['firstname'] . ' ' . $tech['lastname']) ?></div>
            <div class="profile-category">
                <i class="fas fa-tools text-primary me-1"></i> ช่างหมวด: <?= htmlspecialchars($tech['category_name']) ?>
            </div>
        </div>

        <div class="info-card animate-slide-up delay-1 mt-4">
            <div class="card-title">
                <i class="fas fa-user-shield text-primary"></i> ข้อมูลส่วนตัว
            </div>
            <div class="info-list">
                <div class="info-item">
                    <div class="info-icon"><i class="far fa-id-card"></i></div>
                    <div class="info-text">
                        <span class="info-label">เลขประจำตัวประชาชน</span>
                        <span class="info-value"><?= maskIdCard($tech['id_card_number']) ?></span>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon bg-success bg-opacity-10 text-success"><i class="fas fa-phone-alt"></i></div>
                    <div class="info-text">
                        <span class="info-label">เบอร์โทรศัพท์</span>
                        <span class="info-value"><?= formatPhone($tech['phone']) ?></span>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon bg-warning bg-opacity-10 text-warning"><i class="far fa-calendar-alt"></i></div>
                    <div class="info-text">
                        <span class="info-label">วันเกิด</span>
                        <span class="info-value"><?= formatThaiDateOnly($tech['birthdate']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="info-card animate-slide-up delay-2">
            <div class="card-title">
                <i class="fas fa-map-marked-alt text-danger"></i> พื้นที่ให้บริการ / ที่อยู่
            </div>
            <div class="info-list">
                <div class="info-item">
                    <div class="info-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-map-marker-alt"></i></div>
                    <div class="info-text">
                        <span class="info-label">ที่อยู่ปัจจุบัน</span>
                        <span class="info-value">ต.<?= htmlspecialchars($tech['tambon']) ?> อ.<?= htmlspecialchars($tech['amphure']) ?> จ.<?= htmlspecialchars($tech['province']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <?php if($tech['tech_type'] == 'shop' && !empty($tech['shop_name'])): ?>
        <div class="info-card animate-slide-up delay-2">
            <div class="card-title">
                <i class="fas fa-store text-info"></i> ข้อมูลร้านค้า
            </div>
            <div class="info-list">
                <div class="info-item">
                    <div class="info-icon bg-info bg-opacity-10 text-info"><i class="fas fa-store-alt"></i></div>
                    <div class="info-text">
                        <span class="info-label">ชื่อร้าน</span>
                        <span class="info-value"><?= htmlspecialchars($tech['shop_name']) ?></span>
                    </div>
                </div>
                <?php if(!empty($tech['shop_phone'])): ?>
                <div class="info-item">
                    <div class="info-icon bg-info bg-opacity-10 text-info"><i class="fas fa-phone-volume"></i></div>
                    <div class="info-text">
                        <span class="info-label">เบอร์โทรร้าน</span>
                        <span class="info-value"><?= formatPhone($tech['shop_phone']) ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="info-card animate-slide-up delay-3">
            <div class="card-title">
                <i class="fas fa-heartbeat text-danger"></i> ผู้ติดต่อฉุกเฉิน
            </div>
            <div class="info-list">
                <div class="info-item">
                    <div class="info-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-user-friends"></i></div>
                    <div class="info-text">
                        <span class="info-label">ชื่อ-สกุล (<?= htmlspecialchars($tech['emerg_relation'] ?? 'ไม่ระบุ') ?>)</span>
                        <span class="info-value"><?= htmlspecialchars($tech['emerg_name'] ?? 'ไม่ได้ระบุข้อมูล') ?></span>
                    </div>
                </div>
                <?php if(!empty($tech['emerg_phone'])): ?>
                <div class="info-item">
                    <div class="info-icon bg-danger bg-opacity-10 text-danger"><i class="fas fa-phone-alt"></i></div>
                    <div class="info-text">
                        <span class="info-label">เบอร์โทรศัพท์ฉุกเฉิน</span>
                        <span class="info-value"><?= formatPhone($tech['emerg_phone']) ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="animate-slide-up delay-3 pb-4">
            <button class="btn-edit" onclick="editProfile()">
                <i class="fas fa-pen"></i> แก้ไขข้อมูลการติดต่อ
            </button>
            <a href="../public/logout.php" class="btn-logout text-decoration-none" onclick="return confirm('ยืนยันการออกจากระบบ?')">
                <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
            </a>
        </div>

    </main>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-compass"></i>
            <span>ค้นหางาน</span>
        </a>
        <a href="my_jobs.php" class="nav-item">
            <i class="fas fa-clipboard-check"></i>
            <span>งานของฉัน</span>
        </a>
        <a href="history.php" class="nav-item">
            <i class="fas fa-history"></i>
            <span>ประวัติ</span>
        </a>
        <a href="profile.php" class="nav-item active">
            <i class="fas fa-user"></i>
            <span>โปรไฟล์</span>
        </a>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // ข้อมูลปัจจุบันสำหรับใส่ในแบบฟอร์ม
        const currentData = {
            phone: '<?= htmlspecialchars($tech['phone']) ?>',
            emerg_name: '<?= htmlspecialchars($tech['emerg_name'] ?? '') ?>',
            emerg_phone: '<?= htmlspecialchars($tech['emerg_phone'] ?? '') ?>',
            emerg_relation: '<?= htmlspecialchars($tech['emerg_relation'] ?? '') ?>'
        };

        // ฟังก์ชันแก้ไขข้อมูลโปรไฟล์ (ใช้ SweetAlert2 HTML Form)
        function editProfile() {
            Swal.fire({
                title: 'แก้ไขข้อมูลติดต่อ',
                html: `
                    <div class="text-start mt-3" style="font-family: 'Kanit', sans-serif;">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold mb-1">เบอร์โทรศัพท์ของคุณ</label>
                            <input type="tel" id="swal-phone" class="form-control rounded-3 py-2" value="${currentData.phone}" maxlength="10">
                        </div>
                        <hr class="text-muted opacity-25">
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold mb-1">ชื่อผู้ติดต่อฉุกเฉิน</label>
                            <input type="text" id="swal-emerg-name" class="form-control rounded-3 py-2" value="${currentData.emerg_name}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold mb-1">ความสัมพันธ์ (เช่น บิดา, มารดา, แฟน)</label>
                            <input type="text" id="swal-emerg-rel" class="form-control rounded-3 py-2" value="${currentData.emerg_relation}">
                        </div>
                        <div class="mb-1">
                            <label class="form-label text-muted small fw-bold mb-1">เบอร์โทรผู้ติดต่อฉุกเฉิน</label>
                            <input type="tel" id="swal-emerg-phone" class="form-control rounded-3 py-2" value="${currentData.emerg_phone}" maxlength="10">
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonColor: 'var(--primary)',
                cancelButtonColor: '#f1f5f9',
                cancelButtonText: '<span style="color: #64748b; font-weight:600;">ยกเลิก</span>',
                confirmButtonText: '<span style="font-weight:600;">บันทึกข้อมูล</span>',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-4 shadow-lg',
                    title: 'fw-bold text-dark fs-4'
                },
                preConfirm: () => {
                    return {
                        phone: document.getElementById('swal-phone').value,
                        emerg_name: document.getElementById('swal-emerg-name').value,
                        emerg_relation: document.getElementById('swal-emerg-rel').value,
                        emerg_phone: document.getElementById('swal-emerg-phone').value
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // ตรวจสอบค่าว่างเบื้องต้น
                    if (!result.value.phone) {
                        Swal.fire('แจ้งเตือน', 'กรุณากรอกเบอร์โทรศัพท์ของคุณ', 'warning');
                        return;
                    }

                    Swal.fire({ 
                        title: 'กำลังบันทึกข้อมูล...', 
                        allowOutsideClick: false, 
                        didOpen: () => { Swal.showLoading(); } 
                    });

                    // ส่งข้อมูลไปเซฟด้วย AJAX
                    const formData = new FormData();
                    formData.append('action', 'update_profile');
                    formData.append('phone', result.value.phone);
                    formData.append('emerg_name', result.value.emerg_name);
                    formData.append('emerg_relation', result.value.emerg_relation);
                    formData.append('emerg_phone', result.value.emerg_phone);

                    fetch('profile.php', { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'สำเร็จ!',
                                text: data.message,
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload(); 
                            });
                        } else {
                            Swal.fire('ผิดพลาด', data.message, 'error');
                        }
                    })
                    .catch(error => {
                        Swal.fire('ข้อผิดพลาดระบบ', 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้', 'error');
                    });
                }
            });
        }
    </script>
</body>
</html>