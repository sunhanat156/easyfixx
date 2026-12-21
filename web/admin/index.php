<?php
session_start();
// ปิดการแสดง error ใน production (เปิดเฉพาะตอน dev)
ini_set('display_errors', 1);
error_reporting(E_ALL);

/* ===============================
   1. DATABASE & AUTHENTICATION
================================*/
$db_path = '../config/db.php'; 

if(file_exists($db_path)){
    require_once $db_path;
} else {
    // จำลองการเชื่อมต่อกรณีไม่มีไฟล์จริง (เพื่อให้เห็นหน้าตา UI)
    try {
        $conn = new PDO("mysql:host=localhost;dbname=easyfixx", "root", ""); 
    } catch(PDOException $e) {
        // die("ไม่พบไฟล์เชื่อมต่อฐานข้อมูล");
    }
}

// ตรวจสอบ Login (ถ้าต้องการเปิดใช้งานให้ uncomment)
if(!isset($_SESSION['admin_id'])){
    // header("Location: login.php");
    // exit();
}

/* ===============================
   2. DATA FETCHING
================================*/

// Helper Function
function fetchOne($conn, $sql) {
    if(!$conn) return 0;
    $stmt = $conn->query($sql);
    return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

// --- สถิติ ---
$total_revenue = 0;
$count_searching = 0;
$count_pending_tech = 0;
$count_users = 0;

if(isset($conn)) {
    // รายได้รวม
    $stmt = $conn->query("SELECT SUM(price) total FROM bookings WHERE status='completed'");
    $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // งานรอช่าง
    $stmt = $conn->query("SELECT COUNT(id) total FROM bookings WHERE status='searching'");
    $count_searching = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // ช่างรออนุมัติ
    $stmt = $conn->query("SELECT COUNT(id) total FROM technicians WHERE status='pending'");
    $count_pending_tech = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

    // ลูกค้าทั้งหมด
    $stmt = $conn->query("SELECT COUNT(id) total FROM users");
    $count_users = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
}

// --- กราฟรายได้ (7 วันล่าสุด) ---
$labels = [];
$data = [];

if(isset($conn)) {
    $sql = "SELECT DATE(created_at) d, SUM(price) amt FROM bookings WHERE status='completed' GROUP BY DATE(created_at) ORDER BY d DESC LIMIT 7";
    $res = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    foreach(array_reverse($res) as $r){
        $labels[] = date("d/m",strtotime($r['d']));
        $data[] = $r['amt'];
    }
}

// --- งานล่าสุด ---
$recent_jobs = [];
if(isset($conn)) {
    $sql = "
    SELECT b.*, c.name cat_name, u.fullname cust_name
    FROM bookings b
    LEFT JOIN categories c ON b.category_id = c.id
    LEFT JOIN users u ON b.user_id = u.id
    ORDER BY b.created_at DESC
    LIMIT 6
    ";
    $recent_jobs = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EasyFixx Admin Dashboard</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #64748b;
            --bg-color: #f3f4f6;
            
            /* Sidebar Colors Theme (จาก technicians.php) */
            --sidebar-bg: #0f172a; 
            --sidebar-hover: #1e293b;
            --accent-color: #3b82f6;

            --card-bg: #ffffff;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background-color: var(--bg-color);
            color: #334155;
            overflow-x: hidden;
        }

        /* --- Sidebar Styles (แก้ไขให้ตรงกับ technicians.php เป๊ะๆ) --- */
        .sidebar { 
            background-color: var(--sidebar-bg); 
            min-height: 100vh; 
            transition: all 0.3s; 
            z-index: 1000; 
            color: #94a3b8; 
            box-shadow: 4px 0 10px rgba(0,0,0,0.1);
            /* ลบ display: flex; flex-direction: column; ออก เพราะจะไปตีกับ d-flex ด้านใน */
        }
        
        .sidebar .logo { 
            font-size: 1.5rem; 
            font-weight: 800; 
            color: white; 
            padding: 30px 20px; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
            margin-bottom: 10px;
        }
        .sidebar .logo i { color: var(--accent-color); font-size: 1.8rem; }
        .sidebar .logo small { color: #64748b; font-size: 0.8rem; font-weight: normal; margin-left: 5px; }

        .sidebar-heading { 
            color: #475569; 
            font-size: 0.8rem; 
            font-weight: 600; 
            padding: 0 25px; 
            margin-top: 25px; 
            margin-bottom: 10px; 
        }

        .sidebar .nav-link { 
            color: #cbd5e1; 
            padding: 12px 25px; 
            margin-bottom: 2px; 
            font-weight: 500; 
            display: flex; 
            align-items: center; 
            transition: all 0.2s ease;
            position: relative;
        }

        .sidebar .nav-link i { 
            width: 25px; 
            font-size: 1.2rem; 
            margin-right: 12px; 
            color: #94a3b8; 
            transition: color 0.2s;
            text-align: center;
        }

        .sidebar .nav-link:hover { 
            background-color: transparent; 
            color: white; 
        }
        .sidebar .nav-link:hover i { color: white; }

        /* Active State Style */
        .sidebar .nav-link.active { 
            background-color: rgba(59, 130, 246, 0.1); 
            color: var(--accent-color); 
            border-right: 3px solid var(--accent-color);
        }
        .sidebar .nav-link.active i { color: var(--accent-color); }

        .notification-badge { 
            background: var(--danger-color); 
            color: white; 
            padding: 2px 8px; 
            border-radius: 50%; 
            font-size: 0.75rem; 
            font-weight: bold; 
            margin-left: auto; 
            min-width: 20px;
            text-align: center;
        }

        /* --- Main Content --- */
        .main-content {
            padding: 30px;
        }

        /* --- Stat Cards --- */
        .stat-card {
            background: var(--card-bg);
            border-radius: 16px;
            border: none;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s, box-shadow 0.2s;
            height: 100%;
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08); }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
        .stat-value { font-size: 1.8rem; font-weight: 700; color: #1e293b; margin-top: 10px; line-height: 1.2; }

        /* --- Content Cards --- */
        .content-card { background: var(--card-bg); border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03); padding: 25px; margin-bottom: 30px; }
        .card-header-custom { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #f1f5f9; padding-bottom: 15px; }

        /* --- Table Styling --- */
        .table thead th { font-weight: 600; color: #64748b; border-bottom: 2px solid #f1f5f9; background-color: #fff; text-transform: uppercase; font-size: 0.8rem; }
        .table tbody td { vertical-align: middle; color: #334155; padding: 15px 12px; border-bottom: 1px solid #f8fafc; }
        .status-badge { padding: 5px 12px; border-radius: 30px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; }
        .status-badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background-color: currentColor; }
        .badge-completed { background: #dcfce7; color: #166534; }
        .badge-searching { background: #fef3c7; color: #b45309; }
        .badge-ongoing { background: #dbeafe; color: #1e40af; }
        .badge-cancelled { background: #fee2e2; color: #991b1b; }
        .badge-secondary { background: #f1f5f9; color: #64748b; }

        /* --- Scrollbar --- */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">

        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse show p-0" id="sidebarMenu">
            <div class="d-flex flex-column h-100">
                
                <div class="logo">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                    <span>EasyFixx <small>Admin</small></span>
                </div>

                <div class="overflow-auto flex-grow-1">
                    <ul class="nav flex-column">
                        
                        <div class="sidebar-heading">เมนูหลัก</div>
                        
                        <li class="nav-item">
                            <a href="index.php" class="nav-link active">
                                <i class="fa-solid fa-chart-pie"></i>
                                <span>ภาพรวมระบบ</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="bookings.php" class="nav-link">
                                <i class="fa-solid fa-calendar-check"></i>
                                <span>จัดการงานซ่อม</span>
                                <?php if($count_searching > 0): ?>
                                    <span class="notification-badge"><?php echo $count_searching; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="technicians.php" class="nav-link">
                                <i class="fa-solid fa-helmet-safety"></i>
                                <span>ข้อมูลช่าง</span>
                                <?php if($count_pending_tech > 0): ?>
                                    <span class="notification-badge"><?php echo $count_pending_tech; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="users.php" class="nav-link">
                                <i class="fa-solid fa-users"></i>
                                <span>ข้อมูลลูกค้า</span>
                            </a>
                        </li>

                        <div class="sidebar-heading">การจัดการ</div>
                        
                        <li class="nav-item">
                            <a href="payments.php" class="nav-link">
                                <i class="fa-solid fa-file-invoice-dollar"></i>
                                <span>การเงิน & แจ้งโอน</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="categories.php" class="nav-link">
                                <i class="fa-solid fa-tags"></i>
                                <span>หมวดหมู่บริการ</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="tech_reviews.php" class="nav-link">
                                <i class="fa-solid fa-star-half-stroke"></i>
                                <span>รีวิวช่าง</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="reviews.php" class="nav-link">
                                <i class="fa-solid fa-star"></i>
                                <span>รีวิวการใช้งาน</span>
                            </a>
                        </li>

                        <div class="sidebar-heading">ระบบ</div>

                        <li class="nav-item">
                            <a href="reports.php" class="nav-link">
                                <i class="fa-solid fa-chart-line"></i>
                                <span>รายงานสรุป</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="admins.php" class="nav-link">
                                <i class="fa-solid fa-user-shield"></i>
                                <span>ผู้ดูแลระบบ</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="settings.php" class="nav-link">
                                <i class="fa-solid fa-sliders"></i>
                                <span>ตั้งค่าเว็บไซต์</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="p-3 border-top border-secondary border-opacity-25">
                    <a href="logout.php" class="nav-link text-danger justify-content-center" style="background: rgba(239, 68, 68, 0.1); border-radius: 8px;">
                        <i class="fa-solid fa-power-off me-2"></i> ออกจากระบบ
                    </a>
                </div>

            </div>
        </nav>

        <main class="col-md-9 ms-sm-auto col-lg-10 main-content">
            
            <div class="header-welcome d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="fw-bold text-dark">สวัสดี, <span class="text-primary"><?php echo $_SESSION['admin_firstname'] ?? "Admin"; ?></span> 👋</h2>
                    <p class="text-muted mb-0">ยินดีต้อนรับกลับสู่แผงควบคุมระบบ EasyFixx</p>
                </div>
                <div class="d-none d-md-flex align-items-center gap-3">
                    <button class="btn btn-light bg-white border shadow-sm rounded-circle" style="width:40px; height:40px;">
                        <i class="fa fa-bell text-secondary"></i>
                    </button>
                    <div class="bg-white px-3 py-2 rounded-pill shadow-sm d-flex align-items-center gap-2 border">
                        <div class="bg-success rounded-circle" style="width:10px; height:10px;"></div>
                        <span class="fw-bold small text-secondary"><?php echo date("d M Y"); ?></span>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-5">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <span class="text-muted small fw-bold">รายได้รวม</span>
                                <div class="stat-value text-primary">฿<?php echo number_format($total_revenue); ?></div>
                            </div>
                            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                <i class="fa fa-wallet"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <span class="text-muted small fw-bold">งานรอช่าง</span>
                                <div class="stat-value text-warning"><?php echo number_format($count_searching); ?></div>
                            </div>
                            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                                <i class="fa fa-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <span class="text-muted small fw-bold">ช่างรออนุมัติ</span>
                                <div class="stat-value text-danger"><?php echo number_format($count_pending_tech); ?></div>
                            </div>
                            <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                                <i class="fa fa-user-plus"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <span class="text-muted small fw-bold">ลูกค้าทั้งหมด</span>
                                <div class="stat-value text-success"><?php echo number_format($count_users); ?></div>
                            </div>
                            <div class="stat-icon bg-success bg-opacity-10 text-success">
                                <i class="fa fa-users"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="content-card h-100">
                        <div class="card-header-custom">
                            <h5 class="fw-bold m-0 fs-6 text-uppercase text-secondary">
                                <i class="fa fa-chart-line me-2"></i>สถิติรายได้ (7 วันล่าสุด)
                            </h5>
                            <button class="btn btn-sm btn-outline-light text-dark border">
                                <i class="fa fa-filter"></i> ตัวกรอง
                            </button>
                        </div>
                        <div style="height: 320px;">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="content-card h-100 bg-primary text-white position-relative overflow-hidden border-0" style="background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);">
                        <div class="position-relative z-2">
                            <h5 class="fw-bold mb-3">ตรวจสอบการโอนเงิน 💸</h5>
                            <p class="mb-4 opacity-75 small">มีรายการแจ้งโอนเงินจากช่างเข้ามาใหม่ 5 รายการ โปรดตรวจสอบความถูกต้องก่อนอนุมัติ</p>
                            <a href="payments.php" class="btn btn-white text-primary fw-bold bg-white rounded-pill px-4 shadow-sm">
                                ตรวจสอบทันที <i class="fa fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                        <div class="position-absolute top-0 end-0 bg-white opacity-10 rounded-circle" style="width:150px; height:150px; transform: translate(30%, -30%);"></div>
                        <div class="position-absolute bottom-0 start-0 bg-white opacity-10 rounded-circle" style="width:100px; height:100px; transform: translate(-30%, 30%);"></div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12">
                    <div class="content-card">
                        <div class="card-header-custom">
                            <h5 class="fw-bold m-0 fs-6 text-uppercase text-secondary">งานจ้างซ่อมล่าสุด</h5>
                            <a href="bookings.php" class="text-decoration-none small fw-bold text-primary">ดูทั้งหมด <i class="fa fa-chevron-right"></i></a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>ลูกค้า</th>
                                        <th>ประเภทบริการ</th>
                                        <th>ราคาประเมิน</th>
                                        <th>วันที่แจ้ง</th>
                                        <th>สถานะ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    if(empty($recent_jobs)) {
                                        echo "<tr><td colspan='6' class='text-center py-4 text-muted'>ยังไม่มีข้อมูลงานจ้าง</td></tr>";
                                    } else {
                                        foreach($recent_jobs as $row): 
                                            // Status Logic
                                            $st_class = "badge-secondary";
                                            $st_text = $row['status'];
                                            
                                            switch($row['status']){
                                                case 'completed': 
                                                    $st_class = "badge-completed"; 
                                                    $st_text = "เสร็จสิ้น"; break;
                                                case 'searching': 
                                                    $st_class = "badge-searching"; 
                                                    $st_text = "กำลังหาช่าง"; break;
                                                case 'ongoing': 
                                                    $st_class = "badge-ongoing"; 
                                                    $st_text = "กำลังดำเนินการ"; break;
                                                case 'cancelled': 
                                                    $st_class = "badge-cancelled"; 
                                                    $st_text = "ยกเลิก"; break;
                                            }
                                    ?>
                                    <tr>
                                        <td><span class="fw-bold text-dark">#<?php echo $row['job_code']; ?></span></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="bg-light rounded-circle d-flex align-items-center justify-content-center me-2 text-secondary" style="width:30px; height:30px;">
                                                    <i class="fa fa-user" style="font-size:12px;"></i>
                                                </div>
                                                <span class="small fw-bold"><?php echo htmlspecialchars($row['cust_name']); ?></span>
                                            </div>
                                        </td>
                                        <td><span class="small bg-light border px-2 py-1 rounded text-secondary"><?php echo htmlspecialchars($row['cat_name']); ?></span></td>
                                        <td class="fw-bold text-primary">฿<?php echo number_format($row['price']); ?></td>
                                        <td class="text-muted small"><?php echo date("d/m/y H:i", strtotime($row['created_at'])); ?></td>
                                        <td><span class="status-badge <?php echo $st_class; ?>"><?php echo $st_text; ?></span></td>
                                    </tr>
                                    <?php endforeach; 
                                    } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
    const ctx = document.getElementById("revenueChart");
    
    // Check if chart element exists to avoid JS error if not rendered
    if(ctx){
        const gradient = ctx.getContext('2d').createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(79, 70, 229, 0.4)');
        gradient.addColorStop(1, 'rgba(79, 70, 229, 0.0)');

        if (typeof Chart !== 'undefined') {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($labels); ?>,
                    datasets: [{
                        label: 'รายได้ (บาท)',
                        data: <?php echo json_encode($data); ?>,
                        borderColor: '#4f46e5',
                        backgroundColor: gradient,
                        borderWidth: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#4f46e5',
                        pointBorderWidth: 2,
                        pointRadius: 5,
                        pointHoverRadius: 7,
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#1e293b',
                            padding: 12,
                            titleFont: { size: 14, family: "'Sarabun', sans-serif" },
                            bodyFont: { size: 14, family: "'Sarabun', sans-serif" },
                            displayColors: false,
                            callbacks: {
                                label: function(context) { return '฿' + context.parsed.y.toLocaleString(); }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { family: "'Sarabun', sans-serif" } } },
                        y: { border: { display: false }, grid: { color: '#f1f5f9', borderDash: [5, 5] }, ticks: { font: { family: "'Sarabun', sans-serif" } }, beginAtZero: true }
                    }
                }
            });
        }
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>