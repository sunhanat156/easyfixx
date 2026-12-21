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
// 2. จัดการ AJAX Request (API Section)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    try {
        $booking_id = $_POST['booking_id'] ?? null;
        
        if ($_POST['action'] === 'accept') {
            $stmt = $conn->prepare("UPDATE bookings SET status = 'ongoing', updated_at = NOW() WHERE id = ? AND technician_id = ? AND status = 'searching'");
            $success = $stmt->execute([$booking_id, $tech_id]);
            echo json_encode(['status' => $success ? 'success' : 'error']);
        } 
        elseif ($_POST['action'] === 'cancel') {
            // กรณีปฏิเสธงาน: เปลี่ยนสถานะกลับไปรอช่างคนอื่น (ขึ้นอยู่กับ Logic ธุรกิจของคุณ)
            $stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND technician_id = ?");
            $success = $stmt->execute([$booking_id, $tech_id]);
            echo json_encode(['status' => $success ? 'success' : 'error']);
        } 
        elseif ($_POST['action'] === 'check_new') {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE technician_id = ? AND status = 'searching'");
            $stmt->execute([$tech_id]);
            echo json_encode(['status' => 'success', 'count' => (int)$stmt->fetchColumn()]);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// ==========================================
// 3. ดึงสถิติงาน (Dashboard Data)
// ==========================================
$stats = ['pending' => 0, 'working' => 0, 'completed' => 0];
$stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM bookings WHERE technician_id = ? GROUP BY status");
$stmt->execute([$tech_id]);
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if ($row['status'] == 'searching') $stats['pending'] = $row['count'];
    elseif ($row['status'] == 'ongoing') $stats['working'] = $row['count'];
    elseif ($row['status'] == 'completed') $stats['completed'] = $row['count'];
}

// ==========================================
// 4. ดึงรายการงานใหม่ (Jobs Feed)
// ==========================================
$pending_jobs = [];
try {
    $stmt_jobs = $conn->prepare("
        SELECT b.*, u.fullname as customer_name, u.phone as customer_phone, c.name as category_name,
        (SELECT image_path FROM booking_images WHERE booking_id = b.id LIMIT 1) as job_image
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN categories c ON b.category_id = c.id
        WHERE b.technician_id = ? AND b.status = 'searching'
        ORDER BY b.created_at DESC
    ");
    $stmt_jobs->execute([$tech_id]);
    $pending_jobs = $stmt_jobs->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Error handling
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return "เมื่อสักครู่";
    if ($diff < 3600) return floor($diff / 60) . " นาทีที่แล้ว";
    if ($diff < 86400) return floor($diff / 3600) . " ชั่วโมงที่แล้ว";
    return date('d/m/Y', $time);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Chang Tech Pro | ระบบรับงานช่าง</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { 
            --primary: #4f46e5; 
            --primary-dark: #3730a3;
            --secondary: #64748b;
            --bg: #f1f5f9; 
            --card-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
        
        body { background-color: var(--bg); font-family: 'Kanit', sans-serif; padding-top: 70px; padding-bottom: 100px; color: #1e293b; }
        
        /* Header Customization */
        .app-header { 
            position: fixed; top: 0; left: 0; right: 0; height: 65px; 
            background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(10px);
            display: flex; align-items: center; justify-content: space-between; 
            padding: 0 20px; z-index: 1000; border-bottom: 1px solid #e2e8f0;
        }

        /* Stats Section */
        .stat-card { 
            background: white; border-radius: 16px; padding: 12px; text-align: center; 
            border: none; box-shadow: var(--card-shadow); transition: transform 0.2s;
        }
        .stat-card:active { transform: scale(0.95); }
        .stat-value { font-size: 1.4rem; font-weight: 700; line-height: 1.2; }

        /* Job Card Customization */
        .job-card { 
            background: white; border-radius: 20px; padding: 18px; margin-bottom: 16px; 
            box-shadow: var(--card-shadow); border: 1px solid rgba(255,255,255,0.3);
            position: relative; overflow: hidden;
        }
        .job-card::before {
            content: ''; position: absolute; top: 0; left: 0; width: 6px; height: 100%;
        }
        .job-card.urgent::before { background: #ef4444; }
        .job-card.normal::before { background: #f59e0b; }

        .btn-action { border-radius: 12px; padding: 10px; font-weight: 500; transition: all 0.2s; }
        .btn-accept { background: linear-gradient(135deg, #4f46e5, #3730a3); border: none; color: white; }
        .btn-accept:hover { background: linear-gradient(135deg, #3730a3, #4f46e5); }

        /* Bottom Navigation */
        .bottom-nav { 
            position: fixed; bottom: 0; left: 0; right: 0; background: white; 
            height: 75px; display: flex; justify-content: space-around; align-items: center; 
            box-shadow: 0 -5px 20px rgba(0,0,0,0.05); border-radius: 25px 25px 0 0; padding-bottom: 10px;
        }
        .nav-link { color: #94a3b8; text-decoration: none; font-size: 0.75rem; text-align: center; flex: 1; }
        .nav-link.active { color: var(--primary); }
        .nav-link i { font-size: 1.3rem; margin-bottom: 4px; }

        /* Pulse Animation for New Jobs */
        .pulse-red {
            display: inline-block; width: 8px; height: 8px; background: #ef4444;
            border-radius: 50%; margin-right: 5px; animation: pulse 1.5s infinite;
        }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.3; } 100% { opacity: 1; } }
    </style>
</head>
<body>

    <header class="app-header">
        <div class="fw-bold text-primary fs-5"><i class="fas fa-screwdriver-wrench"></i> CHANG TECH</div>
        <div class="d-flex align-items-center">
            <div class="text-end me-2">
                <div class="small text-muted" style="font-size: 0.7rem;">ยินดีต้อนรับ</div>
                <div class="small fw-bold">ช่าง<?= htmlspecialchars($tech_name) ?></div>
            </div>
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($tech_name) ?>&background=4f46e5&color=fff" class="rounded-circle" width="35">
        </div>
    </header>

    <main class="container mt-3 px-3">
        <div class="row g-3 mb-4">
            <div class="col-4">
                <div class="stat-card">
                    <div class="text-warning stat-value"><?= $stats['pending'] ?></div>
                    <div class="small text-muted">งานใหม่</div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-card">
                    <div class="text-primary stat-value"><?= $stats['working'] ?></div>
                    <div class="small text-muted">ที่รับแล้ว</div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-card">
                    <div class="text-success stat-value"><?= $stats['completed'] ?></div>
                    <div class="small text-muted">สำเร็จ</div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">
                <?php if(count($pending_jobs) > 0): ?><span class="pulse-red"></span><?php endif; ?>
                รายการงานใหม่ (<?= count($pending_jobs) ?>)
            </h6>
            <button class="btn btn-sm btn-light rounded-pill px-3" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> รีเฟรช
            </button>
        </div>

        <div id="job-list">
            <?php if(count($pending_jobs) > 0): ?>
                <?php foreach($pending_jobs as $job): 
                    $is_urgent = ($job['service_type'] == 'fast');
                ?>
                <div class="job-card <?= $is_urgent ? 'urgent' : 'normal' ?>">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge <?= $is_urgent ? 'bg-danger' : 'bg-warning' ?> rounded-pill mb-2">
                                <?= $is_urgent ? '<i class="fas fa-bolt"></i> ด่วนพิเศษ' : 'งานปกติ' ?>
                            </span>
                            <h6 class="fw-bold text-dark mb-1"><?= htmlspecialchars($job['category_name']) ?></h6>
                        </div>
                        <span class="text-muted" style="font-size: 0.7rem;">#<?= $job['job_code'] ?></span>
                    </div>

                    <p class="small text-secondary mb-3 text-truncate-2" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                        <?= htmlspecialchars($job['description']) ?>
                    </p>

                    <div class="p-2 bg-light rounded-3 mb-3">
                        <div class="small mb-1"><i class="fas fa-map-marker-alt text-danger me-2"></i><?= htmlspecialchars($job['address']) ?></div>
                        <div class="small text-muted"><i class="fas fa-clock me-2"></i>ส่งเมื่อ <?= timeAgo($job['created_at']) ?></div>
                    </div>

                    <div class="row gx-2">
                        <div class="col-4">
                            <button class="btn btn-outline-light text-dark border btn-action w-100 btn-sm" onclick="viewJobDetails(<?= htmlspecialchars(json_encode($job)) ?>)">
                                ข้อมูล
                            </button>
                        </div>
                        <div class="col-8">
                            <button class="btn btn-accept btn-action w-100 btn-sm" onclick="acceptJob(<?= $job['id'] ?>)">
                                <i class="fas fa-check-circle me-1"></i> กดรับงานนี้
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <img src="https://cdn-icons-png.flaticon.com/512/4076/4076549.png" width="80" class="opacity-25 mb-3">
                    <p class="text-muted">ยังไม่มีงานใหม่เข้ามาในตอนนี้<br><small>ระบบจะตรวจสอบงานใหม่ให้อัตโนมัติ</small></p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <nav class="bottom-nav">
        <a href="index.php" class="nav-link active"><i class="fas fa-home d-block"></i>หน้าแรก</a>
        <a href="my_jobs.php" class="nav-link"><i class="fas fa-tasks d-block"></i>งานของฉัน</a>
        <a href="history.php" class="nav-link"><i class="fas fa-history d-block"></i>ประวัติ</a>
        <a href="profile.php" class="nav-link"><i class="fas fa-user-circle d-block"></i>โปรไฟล์</a>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // 1. ดูรายละเอียดงาน
        function viewJobDetails(job) {
            const imgPath = job.job_image ? `../uploads/bookings/${job.job_image}` : 'https://placehold.co/600x400?text=No+Image';
            // สร้าง Google Maps Link จาก Lat/Long
            const mapUrl = `https://www.google.com/maps?q=${job.latitude},${job.longitude}`;

            Swal.fire({
                title: 'รายละเอียดงาน',
                html: `
                    <div class="text-start">
                        <img src="${imgPath}" class="w-100 rounded-3 mb-3" style="max-height:200px; object-fit:cover;">
                        <div style="font-size: 0.9rem;">
                            <p class="mb-2"><b>ประเภท:</b> ${job.category_name}</p>
                            <p class="mb-2"><b>ชื่อลูกค้า:</b> ${job.customer_name}</p>
                            <p class="mb-2 text-primary"><b>เบอร์โทร:</b> ${job.customer_phone} (ซ่อนไว้จนกว่าจะรับงาน)</p>
                            <p class="mb-2"><b>อาการ:</b> ${job.description}</p>
                            <p class="mb-3"><b>ที่อยู่:</b> ${job.address}</p>
                            <a href="${mapUrl}" target="_blank" class="btn btn-success btn-sm w-100 py-2 mb-2">
                                <i class="fas fa-directions me-1"></i> ดูแผนที่พิกัด
                            </a>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'รับงานนี้เลย',
                cancelButtonText: 'ปิดหน้าต่าง',
                confirmButtonColor: '#4f46e5',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) acceptJob(job.id);
            });
        }

        // 2. กดยืนยันรับงาน
        function acceptJob(id) {
            Swal.fire({
                title: 'ยืนยันการรับงาน?',
                text: "เมื่อรับแล้วคุณต้องติดต่อลูกค้าโดยเร็วที่สุด",
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'ยืนยันรับงาน',
                cancelButtonText: 'ยังไม่พร้อม',
                confirmButtonColor: '#4f46e5'
            }).then((result) => {
                if (result.isConfirmed) processAction(id, 'accept');
            });
        }

        // 3. ฟังก์ชันสื่อสารกับ Server
        function processAction(id, action) {
            const fd = new FormData();
            fd.append('action', action);
            fd.append('booking_id', id);

            fetch('index.php', { method: 'POST', body: fd })
            .then(res => res.json())
            .then(data => {
                if(data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ!',
                        text: 'รับงานเรียบร้อยแล้ว กำลังพาท่านไปยังหน้ารายละเอียดงาน',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = 'my_jobs.php'; // ย้ายไปหน้างานที่กำลังทำ
                    });
                } else {
                    Swal.fire('ขออภัย', 'งานนี้ถูกรับไปแล้วหรือเกิดข้อผิดพลาด', 'error');
                }
            });
        }

        // 4. ระบบ Auto Check งานใหม่ (Polling ทุก 15 วินาที)
        setInterval(() => {
            const fd = new FormData();
            fd.append('action', 'check_new');
            fetch('index.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if(data.count > <?= (int)$stats['pending'] ?>) {
                    // หากมีงานใหม่ให้รีโหลด หรือแจ้งเตือน (ในที่นี้เลือกรีโหลดเพื่อให้เห็นงานใหม่)
                    location.reload();
                }
            });
        }, 15000);
    </script>
</body>
</html>