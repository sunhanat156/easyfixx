<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once '../config/db.php';

// --- จัดการ Action (เพิ่ม/แก้ไข/ลบ) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $success = false;

    try {
        if ($action === 'add') {
            $name = trim($_POST['name']);
            $icon = trim($_POST['icon']) ?: 'fa-tools';
            if(!empty($name)) {
                $stmt = $conn->prepare("INSERT INTO categories (name, icon) VALUES (?, ?)");
                $success = $stmt->execute([$name, $icon]);
            }
        } elseif ($action === 'edit') {
            $id = $_POST['cat_id'];
            $name = trim($_POST['name']);
            $icon = trim($_POST['icon']);
            $stmt = $conn->prepare("UPDATE categories SET name = ?, icon = ? WHERE id = ?");
            $success = $stmt->execute([$name, $icon, $id]);
        } elseif ($action === 'delete') {
            $id = $_POST['cat_id'];
            $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
            $success = $stmt->execute([$id]);
        }
        
        if($success) { header("Location: categories.php?msg=success"); exit(); }
    } catch (PDOException $e) {
        header("Location: categories.php?msg=db_error"); exit();
    }
}

// --- ดึงข้อมูลหมวดหมู่ ---
// หมายเหตุ: ตาม SQL ของคุณ ตาราง technicians ไม่มี category_id 
// หากในอนาคตคุณเพิ่มฟิลด์ category_id ในตาราง technicians สามารถเปลี่ยน SQL เป็นการ COUNT ได้
$sql = "SELECT * FROM categories ORDER BY id DESC";
$stmt = $conn->query($sql);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// นับจำนวนช่างรออนุมัติ (status='pending') สำหรับ Sidebar
$stmt_count = $conn->query("SELECT COUNT(id) as total FROM technicians WHERE status='pending'");
$count_pending_tech = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>จัดการหมวดหมู่บริการ | EasyFixx Admin</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary-color: #4f46e5;
            --bg-color: #f3f4f6;
            --sidebar-bg: #0f172a; 
            --accent-color: #3b82f6; 
            --card-bg: #ffffff;
            --danger-color: #ef4444;
        }

        body { font-family: 'Sarabun', sans-serif; background-color: var(--bg-color); color: #334155; }

        /* Sidebar Styling */
        .sidebar { background-color: var(--sidebar-bg); min-height: 100vh; color: #94a3b8; }
        .sidebar .logo { font-size: 1.5rem; font-weight: 800; color: white; padding: 30px 20px; display: flex; align-items: center; gap: 10px; }
        .sidebar .logo i { color: var(--accent-color); font-size: 1.8rem; }
        .sidebar-heading { color: #475569; font-size: 0.8rem; font-weight: 600; padding: 0 25px; margin-top: 25px; margin-bottom: 10px; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 25px; display: flex; align-items: center; transition: all 0.2s ease; font-weight: 500; }
        .sidebar .nav-link i { width: 25px; font-size: 1.2rem; margin-right: 12px; color: #94a3b8; }
        .sidebar .nav-link:hover { color: white; background-color: rgba(255,255,255,0.05); }
        .sidebar .nav-link.active { background-color: rgba(59, 130, 246, 0.1); color: var(--accent-color); border-right: 3px solid var(--accent-color); }
        
        .notification-badge { background: var(--danger-color); color: white; padding: 2px 8px; border-radius: 50%; font-size: 0.75rem; font-weight: bold; margin-left: auto; }

        /* Content Area */
        .main-content { padding: 30px; }
        .content-card { background: var(--card-bg); border-radius: 16px; box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03); overflow: hidden; }
        
        /* Table Styles */
        .icon-box { width: 45px; height: 45px; background: #f1f5f9; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; color: var(--primary-color); }
        .btn-action { width: 35px; height: 35px; border-radius: 10px; border: none; transition: .2s; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }
        .btn-edit { background: #e0e7ff; color: #4338ca; }
        .btn-delete { background: #fee2e2; color: #991b1b; }
        .btn-action:hover { transform: translateY(-2px); }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse show p-0 shadow">
            <div class="d-flex flex-column h-100">
                <div class="logo">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                    <span>EasyFixx <small style="font-size: 10px; color: #64748b;">Admin</small></span>
                </div>
                
                <div class="overflow-auto flex-grow-1">
                    <ul class="nav flex-column">
                        <div class="sidebar-heading">เมนูหลัก</div>
                        <li class="nav-item"><a href="index.php" class="nav-link"><i class="fa-solid fa-chart-pie"></i><span>ภาพรวมระบบ</span></a></li>
                        <li class="nav-item"><a href="bookings.php" class="nav-link"><i class="fa-solid fa-calendar-check"></i><span>จัดการงานซ่อม</span></a></li>
                        <li class="nav-item">
                            <a href="technicians.php" class="nav-link">
                                <i class="fa-solid fa-helmet-safety"></i><span>ข้อมูลช่าง</span>
                                <?php if($count_pending_tech > 0): ?>
                                    <span class="notification-badge"><?php echo $count_pending_tech; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item"><a href="users.php" class="nav-link"><i class="fa-solid fa-users"></i><span>ข้อมูลลูกค้า</span></a></li>

                        <div class="sidebar-heading">การจัดการ</div>
                        <li class="nav-item"><a href="payments.php" class="nav-link"><i class="fa-solid fa-file-invoice-dollar"></i><span>การเงิน & แจ้งโอน</span></a></li>
                        <li class="nav-item"><a href="categories.php" class="nav-link active"><i class="fa-solid fa-tags"></i><span>หมวดหมู่บริการ</span></a></li>
                        <li class="nav-item"><a href="reviews.php" class="nav-link"><i class="fa-solid fa-star"></i><span>รีวิวระบบ</span></a></li>

                        <div class="sidebar-heading">ระบบ</div>
                        <li class="nav-item"><a href="admins.php" class="nav-link"><i class="fa-solid fa-user-shield"></i><span>ผู้ดูแลระบบ</span></a></li>
                        <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fa-solid fa-sliders"></i><span>ตั้งค่าเว็บไซต์</span></a></li>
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
                <div>
                    <h3 class="fw-bold m-0">หมวดหมู่บริการ</h3>
                    <p class="text-muted small">จัดการประเภทงานซ่อมที่แสดงในหน้าแอปพลิเคชัน</p>
                </div>
                <button class="btn btn-primary shadow-sm px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalAdd">
                    <i class="fa fa-plus-circle me-2"></i> เพิ่มหมวดหมู่
                </button>
            </div>

            <div class="content-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" width="80">ID</th>
                                <th width="100">ไอคอน</th>
                                <th>ชื่อหมวดหมู่บริการ</th>
                                <th>Class Icon</th>
                                <th class="text-end pe-4">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($categories as $row): ?>
                            <tr>
                                <td class="ps-4 text-muted">#<?php echo $row['id']; ?></td>
                                <td>
                                    <div class="icon-box">
                                        <i class="fa-solid <?php echo htmlspecialchars($row['icon']); ?>"></i>
                                    </div>
                                </td>
                                <td><span class="fw-bold text-dark"><?php echo htmlspecialchars($row['name']); ?></span></td>
                                <td><code class="small text-primary"><?php echo htmlspecialchars($row['icon']); ?></code></td>
                                <td class="text-end pe-4">
                                    <div class="d-flex justify-content-end gap-2">
                                        <button class="btn-action btn-edit" 
                                                onclick="openEditModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['name']); ?>', '<?php echo htmlspecialchars($row['icon']); ?>')">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <form method="POST" class="delete-form" data-name="<?php echo htmlspecialchars($row['name']); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="cat_id" value="<?php echo $row['id']; ?>">
                                            <button type="submit" class="btn-action btn-delete"><i class="fa fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="modalAdd" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="POST" class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">เพิ่มหมวดหมู่ใหม่</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <div class="mb-3">
                    <label class="form-label small fw-bold">ชื่อหมวดหมู่</label>
                    <input type="text" name="name" class="form-control" placeholder="เช่น ช่างซ่อมรถ" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Class Icon (FontAwesome 6)</label>
                    <input type="text" name="icon" class="form-control" value="fa-tools" required>
                    <div class="form-text">ตัวอย่าง: <code>fa-bolt</code>, <code>fa-car</code>, <code>fa-house</code></div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
                <button type="submit" class="btn btn-primary px-4">บันทึกข้อมูล</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="POST" class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">แก้ไขหมวดหมู่</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="cat_id" id="edit_id">
                <div class="mb-3">
                    <label class="form-label small fw-bold">ชื่อหมวดหมู่</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Class Icon</label>
                    <input type="text" name="icon" id="edit_icon" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-primary px-4">อัปเดตข้อมูล</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // ฟังก์ชันเปิด Modal แก้ไข
    function openEditModal(id, name, icon) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_name').value = name;
        document.getElementById('edit_icon').value = icon;
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
    }

    // ยืนยันการลบ
    document.querySelectorAll('.delete-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const name = this.getAttribute('data-name');
            Swal.fire({
                title: 'ยืนยันการลบ?',
                text: `คุณต้องการลบหมวดหมู่ "${name}" ใช่หรือไม่?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'ลบทันที',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) this.submit();
            });
        });
    });

    // แจ้งเตือนความสำเร็จ
    const params = new URLSearchParams(window.location.search);
    if(params.get('msg') === 'success') {
        Swal.fire({ icon: 'success', title: 'สำเร็จ!', text: 'ดำเนินการเรียบร้อยแล้ว', timer: 2000, showConfirmButton: false });
        window.history.replaceState({}, document.title, window.location.pathname);
    }
</script>
</body>
</html>