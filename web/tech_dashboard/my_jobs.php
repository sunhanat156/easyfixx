<?php
session_start();
require_once '../config/db.php';

// 1. ตรวจสอบสิทธิ์ (Security Gate)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tech') {
    header("Location: ../public/login.php");
    exit();
}

$tech_id = $_SESSION['user_id'];
$tech_name = $_SESSION['fullname'] ?? "ช่าง";

// ==========================================
// 2. จัดการ AJAX Request (อัปเดตสถานะงาน)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    try {
        $booking_id = $_POST['booking_id'];
        
        if ($_POST['action'] === 'start_work') {
            // อัปเดตสถานะจาก accepted -> working
            $stmt = $conn->prepare("UPDATE bookings SET status = 'working', updated_at = NOW() WHERE id = ? AND technician_id = ? AND status = 'ongoing'");
            if ($stmt->execute([$booking_id, $tech_id])) {
                echo json_encode(['status' => 'success', 'message' => 'เข้าสู่สถานะ: กำลังดำเนินการซ่อม']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถอัปเดตสถานะได้']);
            }
        } 
        elseif ($_POST['action'] === 'finish_work') {
            // อัปเดตสถานะจาก working -> pending_payment (รอลูกค้าจ่ายเงิน)
            $stmt = $conn->prepare("UPDATE bookings SET status = 'pending_payment', updated_at = NOW() WHERE id = ? AND technician_id = ? AND status = 'working'");
            if ($stmt->execute([$booking_id, $tech_id])) {
                echo json_encode(['status' => 'success', 'message' => 'ส่งงานเรียบร้อย รอลูกค้าชำระเงิน']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถอัปเดตสถานะได้']);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// ==========================================
// 3. ดึงรายการงานที่กำลังทำและรอชำระเงิน
// ==========================================
$active_jobs = [];
try {
    // ดึงเฉพาะงานที่ช่างรับแล้ว (ongoing/accepted, working, pending_payment)
    $stmt_jobs = $conn->prepare("
        SELECT b.*, u.fullname as customer_name, u.phone as customer_phone, c.name as category_name
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN categories c ON b.category_id = c.id
        WHERE b.technician_id = ? AND b.status IN ('ongoing', 'working', 'pending_payment')
        ORDER BY 
            CASE b.status 
                WHEN 'working' THEN 1
                WHEN 'ongoing' THEN 2
                WHEN 'pending_payment' THEN 3
                ELSE 4 
            END,
            b.booking_date ASC
    ");
    $stmt_jobs->execute([$tech_id]);
    $active_jobs = $stmt_jobs->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// แบ่งกลุ่มงานเพื่อนำไปแสดงในแต่ละ Tab
$jobs_in_progress = array_filter($active_jobs, function($job) {
    return in_array($job['status'], ['ongoing', 'working']);
});

$jobs_pending_payment = array_filter($active_jobs, function($job) {
    return $job['status'] === 'pending_payment';
});

// ฟังก์ชันสำหรับจัดรูปแบบวันที่
function formatThaiDate($datetime) {
    if(!$datetime) return "-";
    $time = strtotime($datetime);
    $thai_months = ["", "ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."];
    return date('d', $time) . ' ' . $thai_months[date('n', $time)] . ' ' . (date('Y', $time) + 543) . ' เวลา ' . date('H:i', $time) . ' น.';
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>งานของฉัน | Chang Tech Pro</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #4338ca;
            --primary-gradient: linear-gradient(135deg, #4338ca, #6366f1);
            --bg-body: #f1f5f9;
            --card-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.02);
            --glass: rgba(255, 255, 255, 0.95);
        }

        body { background-color: var(--bg-body); font-family: 'Kanit', sans-serif; padding-top: 75px; padding-bottom: 95px; }

        /* Header */
        .app-header {
            position: fixed; top: 0; left: 0; right: 0; height: 65px;
            background: var(--glass); backdrop-filter: blur(10px);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03); z-index: 1000;
        }

        /* Tabs */
        .custom-tabs {
            display: flex; background: #e2e8f0; border-radius: 18px; padding: 5px; margin-bottom: 25px;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.05);
        }
        .custom-tab {
            flex: 1; text-align: center; padding: 10px 0; border-radius: 14px;
            font-weight: 500; font-size: 0.9rem; color: #64748b;
            cursor: pointer; transition: 0.25s ease;
        }
        .custom-tab.active {
            background: white; color: var(--primary); box-shadow: 0 4px 10px rgba(0,0,0,0.08); font-weight: 600;
        }

        /* Job Cards */
        .job-card {
            background: white; border-radius: 24px; padding: 20px; margin-bottom: 20px;
            box-shadow: var(--card-shadow); border: 1px solid rgba(255,255,255,0.8);
            transition: transform 0.2s;
        }
        .job-card:active { transform: scale(0.98); }

        .badge-status {
            padding: 6px 14px; border-radius: 30px; font-size: 0.75rem; font-weight: 600;
            display: inline-flex; align-items: center; gap: 6px;
        }
        .status-working { background: #fff7ed; color: #c2410c; border: 1px solid #ffedd5; }
        .status-ongoing { background: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe; }
        .status-payment { background: #fdf2f8; color: #be185d; border: 1px solid #fce7f3; }

        .info-box {
            background: #f8fafc; border-radius: 18px; padding: 15px; margin: 15px 0;
            border: 1px dashed #e2e8f0;
        }
        .meta-label { font-size: 0.75rem; color: #94a3b8; display: block; margin-bottom: 2px; }
        .meta-value { font-size: 0.9rem; color: #1e293b; font-weight: 500; }

        /* Buttons */
        .btn-action {
            padding: 14px; border-radius: 16px; font-weight: 600; font-size: 0.95rem;
            display: flex; justify-content: center; align-items: center; gap: 8px;
            width: 100%; border: none; transition: 0.2s;
        }
        .btn-primary-custom { background: var(--primary-gradient); color: white; box-shadow: 0 8px 15px rgba(67, 56, 202, 0.2); }
        .btn-success-custom { background: linear-gradient(135deg, #10b981, #059669); color: white; box-shadow: 0 8px 15px rgba(16, 185, 129, 0.2); }
        .btn-outline-custom { background: #fff; color: #475569; border: 1px solid #e2e8f0; text-decoration: none; }

        /* Nav */
        .bottom-nav {
            position: fixed; bottom: 0; left: 0; right: 0; height: 75px;
            background: var(--glass); backdrop-filter: blur(10px);
            display: flex; justify-content: space-around; align-items: center;
            box-shadow: 0 -5px 20px rgba(0,0,0,0.05); border-radius: 25px 25px 0 0;
            padding-bottom: 15px; z-index: 1000;
        }
        .nav-item { text-decoration: none; color: #94a3b8; text-align: center; font-size: 0.7rem; }
        .nav-item.active { color: var(--primary); font-weight: 600; }
        .nav-item i { font-size: 1.3rem; display: block; margin-bottom: 4px; }
    </style>
</head>
<body>

    <header class="app-header">
        <div class="fw-bold fs-5">งานของฉัน</div>
    </header>

    <main class="container px-3">
        
        <div class="custom-tabs mt-2">
            <div class="custom-tab active" onclick="switchTab('tab-progress', this)">
                <i class="fas fa-tools me-1"></i> กำลังดำเนินการ (<?= count($jobs_in_progress) ?>)
            </div>
            <div class="custom-tab" onclick="switchTab('tab-payment', this)">
                <i class="fas fa-receipt me-1"></i> รอชำระเงิน (<?= count($jobs_pending_payment) ?>)
            </div>
        </div>

        <div id="tab-progress" class="tab-content active">
            <?php if(count($jobs_in_progress) > 0): ?>
                <?php foreach($jobs_in_progress as $job): 
                    $is_working = ($job['status'] == 'working');
                ?>
                <div class="job-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge-status <?= $is_working ? 'status-working' : 'status-ongoing' ?>">
                            <i class="fas <?= $is_working ? 'fa-spinner fa-spin' : 'fa-check-circle' ?>"></i>
                            <?= $is_working ? 'กำลังซ่อมแซมหน้างาน' : 'รับงานแล้ว (รอเข้าพื้นที่)' ?>
                        </span>
                        <span class="text-muted small fw-bold">#<?= $job['job_code'] ?: 'JOB-'.$job['id'] ?></span>
                    </div>
                    
                    <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($job['category_name']) ?></h6>
                    <p class="text-muted small mb-0"><?= htmlspecialchars($job['description']) ?></p>
                    
                    <div class="info-box">
                        <div class="row g-3">
                            <div class="col-6">
                                <span class="meta-label"><i class="fas fa-user me-1"></i> ลูกค้า</span>
                                <span class="meta-value"><?= htmlspecialchars($job['customer_name']) ?></span>
                            </div>
                            <div class="col-6 text-end">
                                <span class="meta-label"><i class="fas fa-clock me-1"></i> เวลานัด</span>
                                <span class="meta-value text-primary"><?= formatThaiDate($job['booking_date']) ?></span>
                            </div>
                            <div class="col-12 border-top pt-2">
                                <span class="meta-label"><i class="fas fa-map-marker-alt me-1"></i> สถานที่ซ่อม</span>
                                <span class="meta-value"><?= htmlspecialchars($job['address']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="row gx-2">
                        <div class="col-4">
                            <a href="tel:<?= $job['customer_phone'] ?>" class="btn-action btn-outline-custom">
                                <i class="fas fa-phone-alt"></i> โทร
                            </a>
                        </div>
                        <div class="col-8">
                            <?php if(!$is_working): ?>
                                <button class="btn-action btn-primary-custom" onclick="handleStatus(<?= $job['id'] ?>, 'start_work', 'เริ่มปฏิบัติงาน?', 'ยืนยันว่าท่านถึงจุดหมายและเริ่มซ่อมแล้ว')">
                                    เริ่มดำเนินการซ่อม
                                </button>
                            <?php else: ?>
                                <button class="btn-action btn-success-custom" onclick="handleStatus(<?= $job['id'] ?>, 'finish_work', 'แจ้งปิดงาน?', 'ซ่อมแซมเสร็จสิ้นและต้องการเรียกเก็บเงินใช่หรือไม่')">
                                    แจ้งงานเสร็จสิ้น
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <img src="https://cdn-icons-png.flaticon.com/512/7486/7486744.png" width="100" class="opacity-25 mb-3">
                    <p class="text-muted">ไม่มีงานที่กำลังดำเนินการ<br><small>ไปที่หน้าแรกเพื่อรับงานใหม่</small></p>
                </div>
            <?php endif; ?>
        </div>

        <div id="tab-payment" class="tab-content d-none">
            <?php if(count($jobs_pending_payment) > 0): ?>
                <?php foreach($jobs_pending_payment as $job): ?>
                <div class="job-card" style="border-left: 5px solid #db2777;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge-status status-payment">
                            <i class="fas fa-hourglass-half"></i> รอการชำระเงิน
                        </span>
                        <span class="text-muted small fw-bold">#<?= $job['job_code'] ?></span>
                    </div>

                    <h6 class="fw-bold mb-2"><?= htmlspecialchars($job['category_name']) ?></h6>
                    
                    <div class="p-3 rounded-4 mb-3 text-center" style="background: #fff5f7; color: #be185d; border: 1px solid #fce7f3;">
                        <i class="fas fa-info-circle mb-1"></i><br>
                        <small>ท่านแจ้งปิดงานแล้ว ระบบกำลังรอลูกค้าโอนเงินและแนบหลักฐานการชำระเงิน</small>
                    </div>

                    <a href="tel:<?= $job['customer_phone'] ?>" class="btn-action btn-outline-custom">
                        <i class="fas fa-phone-alt me-1"></i> ติดตามลูกค้า (<?= $job['customer_name'] ?>)
                    </a>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <img src="https://cdn-icons-png.flaticon.com/512/10046/10046555.png" width="100" class="opacity-25 mb-3">
                    <p class="text-muted">ไม่มีรายการค้างชำระ<br><small>งานทั้งหมดของคุณเคลียร์เรียบร้อยแล้ว!</small></p>
                </div>
            <?php endif; ?>
        </div>

    </main>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-search"></i>
            <span>ค้นหางาน</span>
        </a>
        <a href="my_jobs.php" class="nav-item active">
            <i class="fas fa-tools"></i>
            <span>งานของฉัน</span>
        </a>
        <a href="history.php" class="nav-item">
            <i class="fas fa-history"></i>
            <span>ประวัติ</span>
        </a>
        <a href="profile.php" class="nav-item">
            <i class="fas fa-user-circle"></i>
            <span>โปรไฟล์</span>
        </a>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // 1. Tab Switching
        function switchTab(tabId, el) {
            document.querySelectorAll('.tab-content').forEach(t => t.classList.add('d-none'));
            document.querySelectorAll('.custom-tab').forEach(t => t.classList.remove('active'));
            
            document.getElementById(tabId).classList.remove('d-none');
            el.classList.add('active');
        }

        // 2. Status Handler
        function handleStatus(id, action, title, text) {
            Swal.fire({
                title: title,
                text: text,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4338ca',
                cancelButtonText: 'ยกเลิก',
                confirmButtonText: 'ตกลง',
                borderRadius: '20px'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ title: 'กำลังบันทึก...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

                    const fd = new FormData();
                    fd.append('action', action);
                    fd.append('booking_id', id);

                    fetch('my_jobs.php', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(data => {
                        if(data.status === 'success') {
                            Swal.fire({ icon: 'success', title: 'อัปเดตแล้ว', text: data.message, timer: 1500, showConfirmButton: false })
                            .then(() => location.reload());
                        } else {
                            Swal.fire('ผิดพลาด', data.message, 'error');
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>