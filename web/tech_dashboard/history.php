<?php
session_start();
require_once '../config/db.php';

// 1. ตรวจสอบสิทธิ์ (ต้องเป็นช่างเท่านั้น)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tech') {
    header("Location: ../public/login.php");
    exit();
}

$tech_id = $_SESSION['user_id'];
$tech_name = $_SESSION['fullname'] ?? "ช่าง";

// ==========================================
// 2. ดึงรายการประวัติงาน (เสร็จสิ้น / ยกเลิก)
// ==========================================
$history_jobs = [];
try {
    // ดึงงานที่สถานะเป็น completed หรือ canceled
    $stmt_jobs = $conn->prepare("
        SELECT b.*, u.fullname as customer_name, u.phone as customer_phone, c.name as category_name
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN categories c ON b.category_id = c.id
        WHERE b.technician_id = ? AND b.status IN ('completed', 'canceled', 'cancelled')
        ORDER BY b.booking_date DESC
    ");
    $stmt_jobs->execute([$tech_id]);
    $history_jobs = $stmt_jobs->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// สรุปยอดรวม
$total_completed = 0;
foreach ($history_jobs as $job) {
    if ($job['status'] == 'completed') {
        $total_completed++;
    }
}

// ฟังก์ชันสำหรับจัดรูปแบบวันที่
function formatThaiDate($datetime) {
    if (empty($datetime)) return "-";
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
    <title>ประวัติการทำงาน | Chang Tech</title>
    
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
            --bg-body: #f8fafc;
            --card-bg: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
        }

        body { 
            background-color: var(--bg-body); 
            font-family: 'Kanit', sans-serif;
            color: var(--text-main);
            padding-top: 75px;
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

        /* --- Header --- */
        .app-header {
            position: fixed; top: 0; left: 0; right: 0; height: 65px;
            background: rgba(255, 255, 255, 0.98); backdrop-filter: blur(12px);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03); z-index: 1000;
            border-bottom: 1px solid rgba(0,0,0,0.02);
        }
        .app-title { font-weight: 700; font-size: 1.25rem; color: var(--text-main); }

        /* --- Summary Card --- */
        .summary-card {
            background: var(--primary-gradient);
            border-radius: 24px; padding: 25px 20px; margin-bottom: 25px;
            color: white; text-align: center;
            box-shadow: 0 10px 25px rgba(67, 56, 202, 0.25);
            position: relative; overflow: hidden;
        }
        .summary-card::before {
            content: '\f091'; font-family: 'Font Awesome 6 Free'; font-weight: 900;
            position: absolute; right: -20px; bottom: -30px;
            font-size: 8rem; opacity: 0.1; transform: rotate(-15deg);
        }
        .summary-num { font-size: 2.5rem; font-weight: 700; line-height: 1; margin: 5px 0; }
        .summary-label { font-size: 0.9rem; opacity: 0.9; }

        /* --- Job Cards --- */
        .job-card {
            background: var(--card-bg); border-radius: 24px; padding: 20px; margin-bottom: 18px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.04); border: 1px solid rgba(0,0,0,0.02);
            position: relative; overflow: hidden; transition: transform 0.2s;
        }
        .job-card:active { transform: scale(0.98); }

        .job-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .job-title { font-weight: 600; font-size: 1.05rem; margin-bottom: 12px; line-height: 1.4; color: var(--text-main); }

        .badge-status {
            padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;
            display: inline-flex; align-items: center; gap: 4px;
        }
        .status-completed { background: #d1fae5; color: #059669; }
        .status-canceled { background: #fee2e2; color: #dc2626; }

        .job-meta-grid {
            background: var(--bg-body); padding: 12px 15px; border-radius: 16px; margin-bottom: 15px;
        }
        .meta-item { display: flex; align-items: flex-start; gap: 10px; font-size: 0.85rem; color: var(--text-muted); margin-bottom: 6px; }
        .meta-item:last-child { margin-bottom: 0; }
        .meta-item i { margin-top: 3px; font-size: 0.9rem; width: 16px; text-align: center; }

        .btn-details {
            background: #f1f5f9; color: var(--text-main); border: none;
            padding: 12px; border-radius: 14px; font-weight: 600; font-size: 0.9rem;
            display: flex; justify-content: center; align-items: center; gap: 8px;
            transition: all 0.2s; width: 100%;
        }
        .btn-details:active { background: #e2e8f0; }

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

        /* SweetAlert Customizing */
        .swal-glass {
            background: rgba(255, 255, 255, 0.95) !important; backdrop-filter: blur(10px) !important;
            border-radius: 28px !important; padding: 2rem 1.5rem !important; box-shadow: 0 20px 40px rgba(0,0,0,0.1) !important;
        }
        .swal-title { font-family: 'Kanit', sans-serif !important; font-size: 1.3rem !important; font-weight: 700 !important; color: var(--text-main) !important; }
        .swal-confirm-btn { border-radius: 16px !important; font-weight: 600 !important; padding: 12px 24px !important; background: var(--primary) !important; }

        @media (min-width: 768px) {
            .bottom-nav { display: none; }
            body { padding-bottom: 30px; }
            .container { max-width: 600px; margin: 0 auto; }
        }
    </style>
</head>
<body>

    <header class="app-header">
        <div class="app-title">ประวัติการทำงาน</div>
    </header>

    <main class="container px-3">
        
        <div class="summary-card animate-slide-up">
            <div class="summary-label">งานซ่อมที่สำเร็จแล้วทั้งหมด</div>
            <div class="summary-num"><?= $total_completed ?></div>
            <div class="summary-label">รายการ</div>
        </div>

        <div class="mb-3 fw-bold text-dark animate-slide-up delay-1 px-1">
            รายการล่าสุด
        </div>

        <div id="history-container">
            <?php if(count($history_jobs) > 0): ?>
                <?php foreach($history_jobs as $index => $job): 
                    $is_completed = ($job['status'] == 'completed');
                    $badge_class = $is_completed ? 'status-completed' : 'status-canceled';
                    $badge_icon = $is_completed ? 'fa-check-circle' : 'fa-times-circle';
                    $badge_text = $is_completed ? 'เสร็จสิ้นสมบูรณ์' : 'ยกเลิกแล้ว';
                    $animation_delay = min($index + 2, 5); // ควบคุม delay ไม่ให้นานเกินไป
                ?>
                <div class="job-card animate-slide-up delay-<?= $animation_delay ?>" onclick="viewHistoryDetails(<?= htmlspecialchars(json_encode($job)) ?>)">
                    <div class="job-header">
                        <span class="text-muted fw-bold" style="font-size: 0.8rem;">#JOB-<?= sprintf("%05d", $job['id']) ?></span>
                        <span class="badge-status <?= $badge_class ?>">
                            <i class="fas <?= $badge_icon ?>"></i> <?= $badge_text ?>
                        </span>
                    </div>
                    
                    <div class="job-title"><?= htmlspecialchars(mb_strimwidth($job['description'], 0, 70, "...")) ?></div>
                    
                    <div class="job-meta-grid">
                        <div class="meta-item">
                            <i class="fas fa-tools text-primary"></i> 
                            <span>หมวดหมู่: <span class="text-dark fw-medium"><?= htmlspecialchars($job['category_name']) ?></span></span>
                        </div>
                        <div class="meta-item">
                            <i class="far fa-calendar-alt text-warning"></i> 
                            <span>วันที่เข้าทำ: <span class="text-dark"><?= formatThaiDate($job['booking_date']) ?></span></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-user-circle text-info"></i> 
                            <span>ลูกค้า: <?= htmlspecialchars($job['customer_name'] ?? 'ไม่ระบุ') ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <div class="text-center text-muted fw-medium mt-4 mb-2 animate-slide-up delay-5" style="font-size: 0.85rem;">
                    สิ้นสุดประวัติการทำงาน
                </div>

            <?php else: ?>
                <div class="text-center py-5 bg-white rounded-4 shadow-sm border border-light animate-slide-up delay-2">
                    <div class="mb-3 text-muted"><i class="fas fa-history" style="font-size: 3rem; opacity: 0.2;"></i></div>
                    <h6 class="fw-bold text-dark">ยังไม่มีประวัติการทำงาน</h6>
                    <p class="text-muted small">เมื่องานซ่อมเสร็จสิ้นสมบูรณ์ ประวัติจะถูกนำมาแสดงที่นี่</p>
                </div>
            <?php endif; ?>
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
        <a href="history.php" class="nav-item active">
            <i class="fas fa-history"></i>
            <span>ประวัติ</span>
        </a>
        <a href="profile.php" class="nav-item">
            <i class="fas fa-user"></i>
            <span>โปรไฟล์</span>
        </a>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // ฟังก์ชันแสดงรายละเอียดประวัติงาน (Modal)
        function viewHistoryDetails(job) {
            if (!job) return;

            const isCompleted = job.status === 'completed';
            const badgeClass = isCompleted ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger';
            const badgeIcon = isCompleted ? 'fa-check-circle' : 'fa-times-circle';
            const badgeText = isCompleted ? 'เสร็จสิ้นสมบูรณ์' : 'ยกเลิกแล้ว';
            
            const catName = job.category_name || 'งานซ่อมทั่วไป';
            
            // ใช้เวลา booking_date มาแปลง
            const dateObj = new Date(job.booking_date);
            const formattedDate = dateObj.toLocaleDateString('th-TH', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' }) + ' น.';

            Swal.fire({
                title: 'รายละเอียดงาน',
                html: `
                    <div class="text-start mt-3" style="font-size: 0.95rem;">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold text-muted">#JOB-${String(job.id).padStart(5, '0')}</span>
                            <span class="badge ${badgeClass} px-2 py-1"><i class="fas ${badgeIcon}"></i> ${badgeText}</span>
                        </div>
                        
                        <div class="p-3 bg-light rounded-4 mb-3">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width:32px; height:32px;">
                                    <i class="fas fa-tools"></i>
                                </div>
                                <div>
                                    <div class="text-muted" style="font-size: 0.75rem;">หมวดหมู่บริการ</div>
                                    <div class="fw-bold text-dark">${catName}</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-flex align-items-center justify-content-center" style="width:32px; height:32px;">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <div>
                                    <div class="text-muted" style="font-size: 0.75rem;">วันที่เข้าดำเนินการ</div>
                                    <div class="fw-medium text-dark">${formattedDate}</div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 border border-primary border-opacity-10 bg-white rounded-4 mb-3 shadow-sm">
                            <div class="fw-bold text-primary mb-2"><i class="fas fa-user-circle me-1"></i> ข้อมูลลูกค้า</div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">ชื่อ:</span> <span class="fw-medium">${job.customer_name || 'ไม่ระบุ'}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted">โทร:</span> <span class="fw-medium">${job.customer_phone || 'ไม่ระบุ'}</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="fw-bold text-danger mb-1"><i class="fas fa-map-marker-alt me-1"></i> สถานที่หน้างาน</div>
                            <div class="p-3 bg-light rounded-4 text-dark">${job.address} จ.${job.province}</div>
                        </div>
                        
                        <div class="mb-2">
                            <div class="fw-bold text-dark mb-1"><i class="fas fa-comment-dots text-warning me-1"></i> รายละเอียดอาการ</div>
                            <div class="p-3 bg-light rounded-4 text-dark" style="white-space: pre-line;">${job.description}</div>
                        </div>
                    </div>
                `,
                confirmButtonColor: 'var(--primary)',
                confirmButtonText: 'ปิดหน้าต่าง',
                customClass: {
                    popup: 'swal-glass',
                    title: 'swal-title',
                    confirmButton: 'swal-confirm-btn w-100'
                }
            });
        }
    </script>
</body>
</html>