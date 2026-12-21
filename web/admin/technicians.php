<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../config/db.php'; // เชื่อมต่อฐานข้อมูล

// --- ตรวจสอบ Login ---
if(!isset($_SESSION['admin_id'])){
    // header("Location: login.php"); // เปิดเมื่อใช้งานจริง
}

// --- จัดการ Action (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $tech_id = $_POST['tech_id'];
    $action = $_POST['action'];
    $success = false;

    if ($action === 'approve') {
        $stmt = $conn->prepare("UPDATE technicians SET status = 'approved' WHERE id = ?");
        $success = $stmt->execute([$tech_id]);
    } elseif ($action === 'block') { 
        $stmt = $conn->prepare("UPDATE technicians SET status = 'blocked' WHERE id = ?");
        $success = $stmt->execute([$tech_id]);
    } elseif ($action === 'unblock') {
        $stmt = $conn->prepare("UPDATE technicians SET status = 'approved' WHERE id = ?");
        $success = $stmt->execute([$tech_id]);
    } elseif ($action === 'delete') {
        // ดึงชื่อไฟล์รูปภาพก่อน (บัตรประชาชน และ ใบรับรอง)
        $stmt_img = $conn->prepare("SELECT id_card_image, cert_image FROM technicians WHERE id = ?");
        $stmt_img->execute([$tech_id]);
        $img = $stmt_img->fetch(PDO::FETCH_ASSOC);
        
        // ลบไฟล์บัตรประชาชน
        if($img && !empty($img['id_card_image'])){
            $file_path = "../uploads/id_cards/" . $img['id_card_image'];
            if(file_exists($file_path)){ @unlink($file_path); }
        }
        // ลบไฟล์ใบรับรอง
        if($img && !empty($img['cert_image'])){
            $cert_path = "../uploads/certificates/" . $img['cert_image'];
            if(file_exists($cert_path)){ @unlink($cert_path); }
        }

        // ลบข้อมูล
        $stmt = $conn->prepare("DELETE FROM technicians WHERE id = ?");
        $success = $stmt->execute([$tech_id]);
    }
    
    // Redirect พร้อมส่งค่า status เพื่อแสดงแจ้งเตือน
    if($success) {
        header("Location: technicians.php?msg=success");
    } else {
        header("Location: technicians.php?msg=error");
    }
    exit();
}

// --- การดึงข้อมูล (Search & Filter) ---
$where = "WHERE 1=1";
$params = [];

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $where .= " AND (firstname LIKE ? OR lastname LIKE ? OR id_card_number LIKE ? OR phone LIKE ? OR shop_name LIKE ?)";
    $search_term = "%" . $_GET['search'] . "%";
    // params มี 5 ตัว (เพราะ search shop_name ด้วย)
    $params = array_merge($params, array_fill(0, 5, $search_term));
}

if (isset($_GET['status']) && $_GET['status'] != 'all') {
    $where .= " AND status = ?";
    $params[] = $_GET['status'];
}

// Query ข้อมูล (JOIN กับ categories เพื่อเอาชื่อสายงาน)
$sql = "SELECT technicians.*, categories.name AS category_name 
        FROM technicians 
        LEFT JOIN categories ON technicians.category_id = categories.id 
        $where 
        ORDER BY created_at DESC";

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $technicians = [];
}

// นับจำนวนสำหรับ Badge
$stmt_count = $conn->query("SELECT COUNT(id) as total FROM technicians WHERE status='pending'");
$count_pending_tech = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>จัดการข้อมูลช่าง | EasyFixx Admin</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #64748b;
            --bg-color: #f3f4f6;
            --sidebar-bg: #0f172a; 
            --sidebar-hover: #1e293b;
            --card-bg: #ffffff;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --accent-color: #3b82f6; 
        }

        body { font-family: 'Sarabun', sans-serif; background-color: var(--bg-color); color: #334155; }

        /* Sidebar Styling */
        .sidebar { background-color: var(--sidebar-bg); min-height: 100vh; transition: all 0.3s; z-index: 1000; color: #94a3b8; }
        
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
        }

        .sidebar .nav-link:hover { background-color: transparent; color: white; }
        .sidebar .nav-link:hover i { color: white; }

        /* Active State Style */
        .sidebar .nav-link.active { 
            background-color: rgba(59, 130, 246, 0.1); 
            color: var(--accent-color); 
            border-right: 3px solid var(--accent-color);
        }
        .sidebar .nav-link.active i { color: var(--accent-color); }

        /* Badge Style */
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

        /* Main Content */
        .main-content { padding: 30px; }
        .content-card { background: var(--card-bg); border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03); padding: 25px; margin-bottom: 30px; }

        /* Table */
        .tech-avatar { width: 45px; height: 45px; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0; }
        .table thead th { font-weight: 600; color: #64748b; background-color: #f8fafc; border-bottom: 2px solid #e2e8f0; text-transform: uppercase; font-size: 0.8rem; }
        .table tbody td { vertical-align: middle; color: #334155; padding: 15px 12px; border-bottom: 1px solid #f1f5f9; }

        /* Status Badges */
        .status-badge { padding: 5px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; }
        .status-badge.pending { background: #fef3c7; color: #b45309; }
        .status-badge.approved { background: #dcfce7; color: #166534; }
        .status-badge.blocked { background: #fee2e2; color: #991b1b; }

        .type-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; display: inline-block; margin-top: 4px; }
        .type-badge.shop { background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; }
        .type-badge.personal { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

        /* Buttons */
        .btn-action { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; border: none; transition: .2s; cursor: pointer;}
        .btn-view { background: #e0e7ff; color: #4338ca; }
        .btn-approve { background: #dcfce7; color: #166534; }
        .btn-block { background: #fee2e2; color: #991b1b; }
        .btn-unblock { background: #ffedd5; color: #c2410c; }
        .btn-delete { background: #f1f5f9; color: #64748b; }
        .btn-action:hover { transform: scale(1.1); filter: brightness(0.95); }

        /* Modal Custom Info Box */
        .info-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 15px; }
        .info-label { font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: 600; margin-bottom: 4px; display: block; }
        .info-val { font-size: 0.95rem; font-weight: 500; color: #0f172a; word-wrap: break-word;}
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
                            <a href="index.php" class="nav-link"><i class="fa-solid fa-chart-pie"></i><span>ภาพรวมระบบ</span></a>
                        </li>
                        <li class="nav-item">
                            <a href="bookings.php" class="nav-link"><i class="fa-solid fa-calendar-check"></i><span>จัดการงานซ่อม</span></a>
                        </li>
                        <li class="nav-item">
                            <a href="technicians.php" class="nav-link active">
                                <i class="fa-solid fa-helmet-safety"></i><span>ข้อมูลช่าง</span>
                                <?php if($count_pending_tech > 0): ?>
                                    <span class="notification-badge"><?php echo $count_pending_tech; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="users.php" class="nav-link"><i class="fa-solid fa-users"></i><span>ข้อมูลลูกค้า</span></a>
                        </li>

                        <div class="sidebar-heading">การจัดการ</div>
                        <li class="nav-item">
                            <a href="payments.php" class="nav-link"><i class="fa-solid fa-file-invoice-dollar"></i><span>การเงิน & แจ้งโอน</span></a>
                        </li>
                        <li class="nav-item">
                            <a href="categories.php" class="nav-link"><i class="fa-solid fa-tags"></i><span>หมวดหมู่บริการ</span></a>
                        </li>
                        <li class="nav-item">
                            <a href="tech_reviews.php" class="nav-link"><i class="fa-solid fa-star-half-stroke"></i><span>รีวิวช่าง</span></a>
                        </li>
                        <li class="nav-item">
                            <a href="reviews.php" class="nav-link"><i class="fa-solid fa-star"></i><span>รีวิวการใช้งาน</span></a>
                        </li>

                        <div class="sidebar-heading">ระบบ</div>
                        <li class="nav-item">
                            <a href="reports.php" class="nav-link"><i class="fa-solid fa-chart-line"></i><span>รายงานสรุป</span></a>
                        </li>
                        <li class="nav-item">
                            <a href="admins.php" class="nav-link"><i class="fa-solid fa-user-shield"></i><span>ผู้ดูแลระบบ</span></a>
                        </li>
                        <li class="nav-item">
                            <a href="settings.php" class="nav-link"><i class="fa-solid fa-sliders"></i><span>ตั้งค่าเว็บไซต์</span></a>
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold m-0 text-dark">ข้อมูลช่างในระบบ</h3>
            </div>

            <div class="content-card py-3">
                <form method="GET" action="">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fa fa-search text-muted"></i></span>
                                <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="ชื่อ, ชื่อร้าน, เลขบัตรประชาชน..." value="<?php echo $_GET['search'] ?? ''; ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select" onchange="this.form.submit()">
                                <option value="all" <?php echo (!isset($_GET['status']) || $_GET['status']=='all')?'selected':''; ?>>สถานะทั้งหมด</option>
                                <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status']=='pending')?'selected':''; ?>>รออนุมัติ</option>
                                <option value="approved" <?php echo (isset($_GET['status']) && $_GET['status']=='approved')?'selected':''; ?>>อนุมัติแล้ว</option>
                                <option value="blocked" <?php echo (isset($_GET['status']) && $_GET['status']=='blocked')?'selected':''; ?>>ถูกระงับ</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                             <a href="technicians.php" class="btn btn-light border w-100">ล้างค่า</a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="content-card p-0 overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">ชื่อ - นามสกุล / ชื่อร้าน</th>
                                <th>สายงาน/หมวดหมู่</th>
                                <th>เลขบัตรประชาชน</th>
                                <th>ที่อยู่</th>
                                <th>เบอร์โทร</th>
                                <th>สถานะ</th>
                                <th class="text-end pe-4">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($technicians)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fa fa-folder-open fs-1 mb-3 opacity-25"></i><br>ไม่พบข้อมูลช่างในระบบ
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($technicians as $row): 
                                    $avatar_url = "https://ui-avatars.com/api/?name=".$row['firstname']."+".$row['lastname']."&background=random";
                                    $st_class = "pending"; $st_text = "รออนุมัติ";
                                    if($row['status'] == 'approved') { $st_class = "approved"; $st_text = "ปกติ"; }
                                    if($row['status'] == 'blocked') { $st_class = "blocked"; $st_text = "ถูกระงับ"; }
                                    
                                    $full_name = htmlspecialchars($row['firstname'] . ' ' . $row['lastname']);
                                    
                                    // กำหนดการแสดงผล Badge ประเภท
                                    $type_html = "";
                                    if($row['tech_type'] == 'shop') {
                                        $type_html = "<span class='type-badge shop'><i class='fa-solid fa-store me-1'></i> ร้านค้า/บริษัท</span>";
                                    } else {
                                        $type_html = "<span class='type-badge personal'><i class='fa-solid fa-user me-1'></i> บุคคลธรรมดา</span>";
                                    }
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <img src="<?php echo $avatar_url; ?>" class="tech-avatar me-3">
                                            <div>
                                                <div class="fw-bold text-dark">
                                                    <?php echo $full_name; ?>
                                                </div>
                                                <?php if($row['tech_type'] == 'shop' && !empty($row['shop_name'])): ?>
                                                    <div class="small text-primary fw-bold mt-1">ร้าน: <?php echo htmlspecialchars($row['shop_name']); ?></div>
                                                <?php endif; ?>
                                                <?php echo $type_html; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info text-dark bg-opacity-25 border border-info">
                                            <?php echo !empty($row['category_name']) ? htmlspecialchars($row['category_name']) : 'ไม่ระบุ'; ?>
                                        </span>
                                    </td>
                                    <td><span class="text-dark fw-bold"><?php echo $row['id_card_number']; ?></span></td>
                                    <td>
                                        <div class="small text-muted"><?php echo $row['tambon'] . ' > ' . $row['amphure']; ?></div>
                                        <div class="fw-bold text-primary small"><i class="fa fa-map-marker-alt me-1"></i> <?php echo $row['province']; ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border d-block text-start mb-1">
                                            <i class="fa fa-user me-1 text-muted"></i> <?php echo $row['phone']; ?>
                                        </span>
                                        <?php if($row['tech_type'] == 'shop' && !empty($row['shop_phone'])): ?>
                                            <span class="badge bg-light text-dark border d-block text-start">
                                                <i class="fa fa-phone me-1 text-primary"></i> <?php echo $row['shop_phone']; ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="status-badge <?php echo $st_class; ?>"><?php echo $st_text; ?></span></td>
                                    <td class="text-end pe-4">
                                        <div class="d-flex justify-content-end gap-2">
                                            <button class="btn-action btn-view" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#viewModal"
                                                    data-info='<?php echo json_encode($row); ?>'
                                                    onclick="loadTechData(this)"
                                                    title="ดูรายละเอียด">
                                                <i class="fa fa-eye"></i>
                                            </button>

                                            <?php if($row['status'] != 'approved'): ?>
                                            <form method="POST" class="action-form" data-action="approve" data-name="<?php echo $full_name; ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="tech_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn-action btn-approve" title="อนุมัติ"><i class="fa fa-check"></i></button>
                                            </form>
                                            <?php endif; ?>

                                            <?php if($row['status'] == 'approved'): ?>
                                            <form method="POST" class="action-form" data-action="block" data-name="<?php echo $full_name; ?>">
                                                <input type="hidden" name="action" value="block">
                                                <input type="hidden" name="tech_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn-action btn-block" title="ระงับการใช้งาน"><i class="fa fa-ban"></i></button>
                                            </form>
                                            <?php endif; ?>

                                            <?php if($row['status'] == 'blocked'): ?>
                                            <form method="POST" class="action-form" data-action="unblock" data-name="<?php echo $full_name; ?>">
                                                <input type="hidden" name="action" value="unblock">
                                                <input type="hidden" name="tech_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn-action btn-unblock" title="ปลดระงับ"><i class="fa fa-unlock"></i></button>
                                            </form>
                                            <?php endif; ?>

                                            <form method="POST" class="action-form" data-action="delete" data-name="<?php echo $full_name; ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="tech_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" class="btn-action btn-delete" title="ลบข้อมูล"><i class="fa fa-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom bg-light">
                <h5 class="modal-title fw-bold"><i class="fa fa-id-card me-2 text-primary"></i>รายละเอียดผู้สมัคร (ช่างพาร์ทเนอร์)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body bg-white p-4">
                <div class="row g-4">
                    
                    <div class="col-lg-5 border-end pe-lg-4">
                        <div class="text-center mb-4 pb-3 border-bottom">
                            <img id="m_avatar" src="" class="rounded-circle shadow-sm border mb-2" style="width:100px; height:100px;">
                            <h4 id="m_fullname" class="fw-bold mb-1 text-dark"></h4>
                            <div id="m_type_badge" class="mb-2"></div>
                            <span id="m_status_badge" class="badge rounded-pill fs-6 px-3 py-2"></span>
                        </div>

                        <div class="info-box bg-light border-primary border-opacity-25">
                            <span class="info-label text-primary"><i class="fa-solid fa-wrench me-1"></i> สายงานที่สมัคร</span>
                            <div id="m_category" class="info-val fs-5 text-primary fw-bold"></div>
                        </div>

                        <div id="m_shop_section" style="display:none;">
                            <h6 class="fw-bold text-dark mt-4 mb-3 border-bottom pb-2"><i class="fa-solid fa-store me-2 text-primary"></i>ข้อมูลร้านค้า / บริษัท</h6>
                            <div class="row g-2 mb-3">
                                <div class="col-12">
                                    <div class="info-box">
                                        <span class="info-label">ชื่อร้าน / บริษัท</span>
                                        <div id="m_shop_name" class="info-val text-primary fw-bold"></div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="info-box">
                                        <span class="info-label">เบอร์ติดต่อร้าน</span>
                                        <div id="m_shop_phone" class="info-val"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <h6 class="fw-bold text-dark mt-4 mb-3 border-bottom pb-2"><i class="fa-solid fa-user me-2 text-primary"></i>ข้อมูลส่วนตัว</h6>
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="info-box">
                                    <span class="info-label">เลขบัตรประชาชน</span>
                                    <div id="m_id_card" class="info-val text-danger"></div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-box">
                                    <span class="info-label">วันเกิด</span>
                                    <div id="m_birthdate" class="info-val"></div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="info-box">
                                    <span class="info-label">เบอร์โทรศัพท์ส่วนตัว</span>
                                    <div id="m_phone" class="info-val fw-bold"></div>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="info-box">
                                    <span class="info-label">ที่อยู่ (พื้นที่รับงาน)</span>
                                    <div id="m_address" class="info-val"></div>
                                </div>
                            </div>
                        </div>

                        <h6 class="fw-bold text-danger mt-4 mb-3 border-bottom pb-2 border-danger opacity-75"><i class="fa-solid fa-phone-volume me-2"></i>ผู้ติดต่อฉุกเฉิน</h6>
                        <div class="row g-2">
                            <div class="col-12">
                                <div class="info-box border-danger border-opacity-25 bg-danger bg-opacity-10">
                                    <span class="info-label text-danger">ชื่อ-สกุล</span>
                                    <div id="m_emerg_name" class="info-val"></div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-box border-danger border-opacity-25 bg-danger bg-opacity-10">
                                    <span class="info-label text-danger">เบอร์โทรศัพท์</span>
                                    <div id="m_emerg_phone" class="info-val fw-bold"></div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-box border-danger border-opacity-25 bg-danger bg-opacity-10">
                                    <span class="info-label text-danger">ความเกี่ยวข้อง</span>
                                    <div id="m_emerg_relation" class="info-val"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7 ps-lg-4">
                        <h6 class="fw-bold text-secondary mb-3"><i class="fa-regular fa-id-card me-2"></i>1. รูปถ่ายหน้าบัตรประชาชน</h6>
                        <div class="border rounded bg-light d-flex align-items-center justify-content-center mb-2 overflow-hidden" style="height: 300px; border-style: dashed !important; border-width: 2px !important;">
                            <img id="m_id_card_img" src="" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                        </div>
                        <div class="text-end mb-4" id="btn_view_id_container">
                            <a id="m_id_link" href="#" target="_blank" class="btn btn-sm btn-outline-primary shadow-sm rounded-pill px-3">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> ดูไฟล์ขนาดเต็ม
                            </a>
                        </div>

                        <h6 class="fw-bold text-secondary mb-3 mt-4"><i class="fa-solid fa-file-certificate me-2"></i>2. ใบรับรองวิชาชีพ / ผลงาน</h6>
                        <div class="border rounded bg-light d-flex align-items-center justify-content-center mb-2 overflow-hidden position-relative" style="height: 350px; border-style: dashed !important; border-width: 2px !important;" id="cert_container">
                            </div>
                        <div class="text-end" id="btn_view_cert_container">
                            <a id="m_cert_link" href="#" target="_blank" class="btn btn-sm btn-outline-primary shadow-sm rounded-pill px-3">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> เปิดดูเอกสารอ้างอิง
                            </a>
                        </div>
                    </div>

                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <span class="text-muted small me-auto" id="m_created_at"></span>
                <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // --- 1. Logic for View Modal ---
    function loadTechData(btn) {
        const data = JSON.parse(btn.getAttribute('data-info'));
        
        // Basic Info
        const avatarUrl = "https://ui-avatars.com/api/?name=" + data.firstname + "+" + data.lastname + "&background=random";
        document.getElementById('m_avatar').src = avatarUrl;
        document.getElementById('m_fullname').innerText = data.firstname + ' ' + data.lastname;
        document.getElementById('m_id_card').innerText = data.id_card_number;
        document.getElementById('m_birthdate').innerText = data.birthdate;
        document.getElementById('m_phone').innerText = data.phone;
        document.getElementById('m_address').innerText = "ต." + data.tambon + " อ." + data.amphure + " จ." + data.province;
        document.getElementById('m_created_at').innerHTML = "<i class='fa-regular fa-clock me-1'></i> วันที่สมัคร: " + data.created_at;

        // Category
        document.getElementById('m_category').innerText = data.category_name ? data.category_name : 'ไม่ระบุ';

        // ประเภทการสมัคร (Type)
        const typeEl = document.getElementById('m_type_badge');
        const shopSec = document.getElementById('m_shop_section');
        if(data.tech_type === 'shop') {
            typeEl.innerHTML = '<span class="badge bg-indigo text-white px-3 py-2" style="background:#3730a3;"><i class="fa-solid fa-store me-1"></i> ร้านค้า / บริษัท</span>';
            shopSec.style.display = 'block';
            document.getElementById('m_shop_name').innerText = data.shop_name || '-';
            document.getElementById('m_shop_phone').innerText = data.shop_phone || '-';
        } else {
            typeEl.innerHTML = '<span class="badge bg-secondary text-white px-3 py-2"><i class="fa-solid fa-user me-1"></i> บุคคลธรรมดา (ช่างอิสระ)</span>';
            shopSec.style.display = 'none';
        }

        // สถานะ (Status)
        const statusEl = document.getElementById('m_status_badge');
        statusEl.className = 'badge rounded-pill fs-6 px-4 py-2 mt-1 shadow-sm ';
        if(data.status === 'approved') {
            statusEl.innerText = 'ปกติ (Approved)';
            statusEl.classList.add('bg-success');
        } else if(data.status === 'blocked') {
            statusEl.innerText = 'ถูกระงับ (Blocked)';
            statusEl.classList.add('bg-danger');
        } else {
            statusEl.innerText = 'รออนุมัติ (Pending)';
            statusEl.classList.add('bg-warning', 'text-dark');
        }

        // ข้อมูลติดต่อฉุกเฉิน
        document.getElementById('m_emerg_name').innerText = data.emerg_name || '-';
        document.getElementById('m_emerg_phone').innerText = data.emerg_phone || '-';
        document.getElementById('m_emerg_relation').innerText = data.emerg_relation || '-';

        // -------------------------
        // จัดการรูปภาพ บัตรประชาชน
        // -------------------------
        const idCardImg = document.getElementById('m_id_card_img');
        const idLink = document.getElementById('m_id_link');
        const idContainer = document.getElementById('btn_view_id_container');
        
        if (data.id_card_image) {
            const imgPath = "../uploads/id_cards/" + data.id_card_image;
            idCardImg.src = imgPath;
            idCardImg.style.display = 'block';
            idLink.href = imgPath;
            idContainer.style.display = 'block';
        } else {
            idCardImg.src = "https://placehold.co/400x300?text=No+ID+Card+Image";
            idContainer.style.display = 'none';
        }

        // -------------------------
        // จัดการรูปภาพ ใบรับรอง (รองรับรูปภาพ และ PDF)
        // -------------------------
        const certContainer = document.getElementById('cert_container');
        const certLink = document.getElementById('m_cert_link');
        const btnCertContainer = document.getElementById('btn_view_cert_container');

        if(data.cert_image) {
            const certPath = "../uploads/certificates/" + data.cert_image;
            const ext = data.cert_image.split('.').pop().toLowerCase();
            
            if(ext === 'pdf') {
                // ถ้าเป็น PDF แสดงไอคอน
                certContainer.innerHTML = `
                    <div class="text-center text-danger">
                        <i class="fa-solid fa-file-pdf" style="font-size: 80px;"></i>
                        <h5 class="mt-3 text-dark">ไฟล์เอกสาร PDF</h5>
                        <p class="text-muted small">กรุณากดปุ่มด้านล่างเพื่อเปิดอ่านเอกสาร</p>
                    </div>`;
            } else {
                // ถ้าเป็นรูปภาพ แสดงรูปภาพ
                certContainer.innerHTML = `<img src="${certPath}" style="max-width: 100%; max-height: 100%; object-fit: contain;">`;
            }
            certLink.href = certPath;
            btnCertContainer.style.display = 'block';
        } else {
            certContainer.innerHTML = `
                <div class="text-center text-muted opacity-50">
                    <i class="fa-solid fa-image-slash mb-2" style="font-size: 50px;"></i>
                    <p class="mb-0">ไม่มีไฟล์แนบ</p>
                </div>`;
            btnCertContainer.style.display = 'none';
        }
    }

    // --- 2. Logic for SweetAlert2 Confirmation ---
    document.addEventListener('DOMContentLoaded', function() {
        const actionForms = document.querySelectorAll('.action-form');
        
        actionForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                e.preventDefault(); 
                
                const action = this.getAttribute('data-action');
                const name = this.getAttribute('data-name');
                let title = '', text = '', icon = '', confirmBtnColor = '', confirmBtnText = '';

                switch(action) {
                    case 'approve':
                        title = 'ยืนยันการอนุมัติ?'; text = `คุณต้องการอนุมัติ "${name}" ให้เข้าสู่ระบบใช่หรือไม่?`; icon = 'question';
                        confirmBtnColor = '#10b981'; confirmBtnText = 'ใช่, อนุมัติเลย!'; break;
                    case 'block':
                        title = 'ระงับการใช้งาน?'; text = `คุณต้องการระงับบัญชีของ "${name}" หรือไม่?`; icon = 'warning';
                        confirmBtnColor = '#f59e0b'; confirmBtnText = 'ใช่, ระงับบัญชี'; break;
                    case 'unblock':
                        title = 'ปลดระงับบัญชี?'; text = `คุณต้องการคืนสิทธิ์การใช้งานให้ "${name}" ใช่หรือไม่?`; icon = 'info';
                        confirmBtnColor = '#3b82f6'; confirmBtnText = 'ใช่, ปลดล็อก'; break;
                    case 'delete':
                        title = 'ลบข้อมูลถาวร?'; text = `การกระทำนี้ไม่สามารถย้อนกลับได้ รวมถึงไฟล์เอกสารทั้งหมด! ต้องการลบ "${name}" ใช่หรือไม่?`; icon = 'error';
                        confirmBtnColor = '#ef4444'; confirmBtnText = 'ใช่, ลบทิ้งเลย'; break;
                }

                Swal.fire({
                    title: title, text: text, icon: icon, showCancelButton: true,
                    confirmButtonColor: confirmBtnColor, cancelButtonColor: '#64748b',
                    confirmButtonText: confirmBtnText, cancelButtonText: 'ยกเลิก'
                }).then((result) => {
                    if (result.isConfirmed) { this.submit(); }
                });
            });
        });

        // เช็ค Parameter URL เพื่อแสดง Toast Success
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.has('msg') && urlParams.get('msg') === 'success'){
            const Toast = Swal.mixin({
                toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true
            });
            Toast.fire({ icon: 'success', title: 'ดำเนินการสำเร็จเรียบร้อย' });
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    });
</script>

</body>
</html>