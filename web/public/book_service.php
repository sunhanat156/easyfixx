<?php
session_start();
require_once '../config/db.php';

// 1. ตรวจสอบการล็อกอิน
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    $_SESSION['error'] = "กรุณาเข้าสู่ระบบก่อนเรียกใช้บริการ";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['fullname'] ?? "ผู้ใช้งาน";
$user_role = $_SESSION['role'] ?? 'user';
$dashboard_link = "index.php";

// สร้าง Token ป้องกันการกดส่งซ้ำ (Double Submit / Form Resubmission)
if (empty($_SESSION['booking_token'])) {
    $_SESSION['booking_token'] = bin2hex(random_bytes(32));
}

// จัดการข้อความแจ้งเตือนด้วย Session (ป้องกัน Form Resubmission)
$msg = "";
$msg_type = "";
if (isset($_SESSION['booking_success'])) {
    $msg = $_SESSION['booking_success'];
    $msg_type = "success";
    unset($_SESSION['booking_success']);
} elseif (isset($_SESSION['booking_error'])) {
    $msg = $_SESSION['booking_error'];
    $msg_type = "error";
    unset($_SESSION['booking_error']);
}

// 2. รับค่าประเภทงานและช่างจาก URL
$pre_type = isset($_GET['type']) ? $_GET['type'] : 'fast';
$tech_id = isset($_GET['tech_id']) ? $_GET['tech_id'] : null;
$tech_info = null;

// ถ้ามีการระบุช่าง ให้ดึงข้อมูลช่างมาแสดง
if ($tech_id) {
    try {
        $stmt_tech = $conn->prepare("SELECT firstname, lastname, shop_name FROM technicians WHERE id = ?");
        $stmt_tech->execute([$tech_id]);
        $tech_info = $stmt_tech->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) { /* Ignore */ }
}

// เช็คสถานะว่ามีการระบุช่างที่ถูกต้องหรือไม่
$has_tech = !empty($tech_info);

// 3. ดึงข้อมูลหมวดหมู่และจังหวัด
try {
    $cats = $conn->query("SELECT * FROM categories ORDER BY id ASC");
    $provinces = $conn->query("SELECT DISTINCT province_name FROM service_areas ORDER BY province_name ASC");
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}

// 4. บันทึกข้อมูลเมื่อกด Submit
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_booking'])) {
    
    try {
        // ตรวจสอบ Token (กันการส่งข้อมูลซ้ำจากการกดย้อนกลับ หรือกดย้ำๆ)
        $post_token = $_POST['booking_token'] ?? '';
        if (empty($post_token) || !isset($_SESSION['booking_token']) || $post_token !== $_SESSION['booking_token']) {
            // ถ้าตั๋วไม่ตรง แปลว่าเป็นการส่งซ้ำ ให้เด้งกลับไปหน้าแผงควบคุมเงียบๆ เลย
            header("Location: index.php");
            exit();
        }
        
        // เมื่อข้อมูลมาถูกต้อง ให้ล้าง Token ทิ้งทันที (ใช้ได้แค่ครั้งเดียว)
        unset($_SESSION['booking_token']);

        // รับค่าจากฟอร์ม
        $category_id = $_POST['category_id'] ?? null;
        $service_type = $_POST['service_type'] ?? 'fast';
        $description = htmlspecialchars($_POST['description'] ?? '');
        $address = htmlspecialchars($_POST['address'] ?? '');
        $province = $_POST['province'] ?? '';
        
        // รับค่าพิกัดจากแผนที่ (ถ้าไม่ได้ปักหมุดจะเป็นค่าว่าง)
        $lat = !empty($_POST['latitude']) ? $_POST['latitude'] : null;
        $lng = !empty($_POST['longitude']) ? $_POST['longitude'] : null;

        // รับค่า tech_id จาก Form 
        $post_tech_id = !empty($_POST['tech_id']) ? $_POST['tech_id'] : null;

        // แปลงรูปแบบวันที่จาก Form เป็น MySQL Format (Y-m-d H:i:s)
        $raw_date = $_POST['booking_date'] ?? '';
        $booking_date = !empty($raw_date) ? date('Y-m-d H:i:s', strtotime($raw_date)) : null;

        // สร้างรหัสงานอัตโนมัติ (เช่น JOB20260316XXXX)
        $job_code = 'JOB' . date('YmdHi') . rand(100, 999);

        // ตรวจสอบข้อมูลบังคับกรอก
        if (!$post_tech_id) throw new Exception("กรุณาเลือกช่างก่อนทำการแจ้งซ่อม");
        if (!$category_id) throw new Exception("กรุณาเลือกหมวดหมู่บริการ");
        if (!$booking_date) throw new Exception("กรุณาระบุวันที่และเวลาให้ถูกต้อง");
        if (!$province) throw new Exception("กรุณาเลือกจังหวัด");

        // เริ่ม Transaction
        $conn->beginTransaction();

        // Insert ลงตาราง bookings
        $sql = "INSERT INTO bookings (job_code, user_id, technician_id, category_id, service_type, description, booking_date, address, province, latitude, longitude, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'searching')";
        $stmt = $conn->prepare($sql);
        $result = $stmt->execute([
            $job_code, 
            $user_id, 
            $post_tech_id, 
            $category_id, 
            $service_type, 
            $description, 
            $booking_date, 
            $address, 
            $province, 
            $lat, 
            $lng
        ]);
        
        if (!$result) {
            $err = $stmt->errorInfo();
            throw new Exception("บันทึกข้อมูลไม่สำเร็จ: " . ($err[2] ?? 'Unknown Error'));
        }
        
        $booking_id = $conn->lastInsertId();

        // จัดการอัปโหลดรูปภาพหน้างาน (ถ้ามี)
        if (!empty($_FILES['images']['name'][0])) {
            $upload_dir = '../uploads/bookings/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                    $file_name = $_FILES['images']['name'][$key];
                    $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    
                    // อนุญาตเฉพาะไฟล์รูปภาพ
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                        $new_name = "job_" . $booking_id . "_" . uniqid() . "." . $ext;
                        if (move_uploaded_file($tmp_name, $upload_dir . $new_name)) {
                            $sql_img = "INSERT INTO booking_images (booking_id, image_path) VALUES (?, ?)";
                            $conn->prepare($sql_img)->execute([$booking_id, $new_name]);
                        }
                    }
                }
            }
        }

        $conn->commit();
        
        // บันทึกสำเร็จ: เซ็ตข้อความลง Session แล้ว Redirect ไปตัวเอง (ล้าง POST)
        $_SESSION['booking_success'] = "ส่งคำขอเรียกช่างสำเร็จ! ระบบกำลังดำเนินการ";
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit();

    } catch (Exception $e) {
        $conn->rollBack();
        
        // เกิด Error: เซ็ตข้อความลง Session แล้ว Redirect ไปตัวเอง (ล้าง POST)
        $_SESSION['booking_error'] = "เกิดข้อผิดพลาด: " . $e->getMessage();
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เรียกใช้บริการ | EasyFixx</title>
    <link rel="icon" type="image/png" href="icon/easylogo.png">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Kanit', 'sans-serif'] },
                    colors: {
                        primary: '#003366',
                        secondary: '#FF8C00',
                        bglight: '#f8faff'
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f8faff; background-image: radial-gradient(#e5e7eb 1px, transparent 1px); background-size: 20px 20px; }
        .glass-nav { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(255, 255, 255, 0.5); }
        .radio-card:checked + div { border-color: #FF8C00; background: linear-gradient(145deg, #fff7ed, #fff); box-shadow: 0 10px 15px -3px rgba(255, 140, 0, 0.1); transform: translateY(-2px); }
        .radio-card:checked + div .check-icon { opacity: 1; transform: scale(1); }
        .radio-card:checked + div .icon-box { background-color: #FF8C00; color: white; }
        .input-field:focus { box-shadow: 0 0 0 4px rgba(0, 51, 102, 0.1); border-color: #003366; }
        @keyframes dropIn { from { opacity: 0; transform: translateY(10px) scale(0.95); } to { opacity: 1; transform: translateY(0) scale(1); } }
        .dropdown-enter { animation: dropIn 0.2s cubic-bezier(0.165, 0.84, 0.44, 1) forwards; }
        #map { z-index: 10; }
    </style>
</head>
<body class="antialiased text-slate-700 flex flex-col min-h-screen">

    <nav class="glass-nav fixed w-full z-50 h-20 flex items-center shadow-sm">
        <div class="max-w-7xl mx-auto px-4 w-full flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="../index.php" class="flex items-center justify-center w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 transition-all" title="กลับหน้าหลัก">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <a href="../index.php" class="flex items-center group">
                    <img src="icon/easylogo.png" alt="EasyFixx" class="h-10 w-auto mr-2 group-hover:scale-105 transition-transform">
                    <div class="flex flex-col">
                        <span class="text-2xl font-black text-primary leading-none tracking-tight">Easy<span class="text-secondary">Fixx</span></span>
                        <span class="text-[0.65rem] text-slate-500 font-bold uppercase tracking-widest">Booking Service</span>
                    </div>
                </a>
            </div>

            <div class="relative">
                <button id="user-menu-button" class="flex items-center gap-3 focus:outline-none group p-1.5 pr-3 rounded-full hover:bg-slate-100 transition-colors border border-transparent hover:border-slate-200">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary to-blue-500 text-white flex items-center justify-center font-bold shadow-md ring-2 ring-white">
                        <?= mb_substr($user_name, 0, 1) ?>
                    </div>
                    <div class="text-left hidden md:block leading-tight">
                        <span class="block text-sm font-bold text-slate-700 group-hover:text-primary transition"><?= htmlspecialchars($user_name) ?></span>
                        <span class="block text-[10px] text-slate-500 uppercase tracking-wide"><?= ucfirst($user_role) ?></span>
                    </div>
                    <i class="fa-solid fa-chevron-down text-xs text-slate-400 group-hover:text-primary transition-transform duration-300" id="user-menu-icon"></i>
                </button>
                
                <div id="user-menu-dropdown" class="absolute right-0 mt-3 w-60 bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden hidden dropdown-enter origin-top-right z-50 ring-1 ring-black/5">
                    <div class="p-4 bg-slate-50 border-b border-slate-100 md:hidden">
                        <p class="text-sm font-bold text-slate-800 truncate"><?= htmlspecialchars($user_name) ?></p>
                        <p class="text-xs text-slate-500"><?= ucfirst($user_role) ?></p>
                    </div>
                    <div class="p-2">
                        <a href="<?= $dashboard_link ?>" class="flex items-center px-4 py-3 text-sm text-slate-600 hover:bg-blue-50 hover:text-primary rounded-xl transition group">
                            <span class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-400 flex items-center justify-center mr-3 group-hover:border-blue-200 group-hover:text-primary transition">
                                <i class="fa-solid fa-gauge"></i>
                            </span>
                            แผงควบคุม
                        </a>
                        <a href="profile.php" class="flex items-center px-4 py-3 text-sm text-slate-600 hover:bg-blue-50 hover:text-primary rounded-xl transition group">
                            <span class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-400 flex items-center justify-center mr-3 group-hover:border-blue-200 group-hover:text-primary transition">
                                <i class="fa-solid fa-user-gear"></i>
                            </span>
                            ตั้งค่าบัญชี
                        </a>
                    </div>
                    <div class="border-t border-slate-100 p-2">
                        <a href="logout.php" class="flex items-center px-4 py-3 text-sm text-red-500 hover:bg-red-50 rounded-xl transition group">
                            <i class="fa-solid fa-right-from-bracket mr-3 ml-1"></i> ออกจากระบบ
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow pt-32 pb-20 max-w-5xl mx-auto px-4 w-full">
        
        <div class="flex flex-col md:flex-row justify-between items-end mb-8 gap-4">
            <div>
                <a href="../index.php" class="inline-flex items-center text-sm text-slate-500 hover:text-secondary mb-2 transition-colors">
                    <i class="fa-solid fa-house mr-2"></i> หน้าหลัก
                    <i class="fa-solid fa-chevron-right text-xs mx-2"></i>
                    <span class="text-slate-800 font-medium">แจ้งงานซ่อม</span>
                </a>
                <h1 class="text-3xl md:text-4xl font-extrabold text-slate-800">
                    แจ้งงานซ่อม <span class="text-secondary">/ เรียกช่าง</span>
                </h1>
                <p class="text-slate-500 mt-2 text-lg">กรอกรายละเอียดงานเพื่อให้เราจัดหาช่างมืออาชีพให้คุณ</p>
            </div>
            
            <a href="search_tech.php" class="hidden md:flex items-center gap-2 bg-white px-5 py-2.5 rounded-xl text-slate-600 font-bold shadow-sm border border-slate-200 hover:border-primary hover:text-primary transition-all">
                <i class="fa-solid fa-arrow-left-long"></i> ย้อนกลับไปหาช่าง
            </a>
        </div>

        <?php if (!$has_tech): ?>
            <div class="bg-white p-12 rounded-3xl shadow-xl border border-slate-200 text-center max-w-2xl mx-auto mt-10">
                <div class="w-24 h-24 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center text-4xl mx-auto mb-6 shadow-inner">
                    <i class="fa-solid fa-user-magnifying-glass"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800 mb-4">ต้องเลือกช่างก่อนทำรายการ</h2>
                <p class="text-slate-500 mb-8 leading-relaxed">
                    คุณจำเป็นต้องระบุช่างที่ต้องการเรียกใช้บริการก่อน จึงจะสามารถกรอกแบบฟอร์มแจ้งงานซ่อมได้ กรุณาค้นหาและเลือกช่างที่คุณถูกใจจากระบบของเรา
                </p>
                <a href="search_tech.php" class="inline-flex items-center justify-center bg-primary text-white px-8 py-4 rounded-xl font-bold text-lg hover:bg-blue-800 transition-all shadow-lg shadow-blue-200 hover:-translate-y-1">
                    <i class="fa-solid fa-search mr-3"></i> ไปหน้าค้นหาช่าง
                </a>
            </div>
        <?php else: ?>
            <form method="POST" enctype="multipart/form-data" class="space-y-8" onsubmit="return disableSubmitBtn(this);">
                
                <input type="hidden" name="booking_token" value="<?= htmlspecialchars($_SESSION['booking_token'] ?? '') ?>">

                <div class="bg-blue-50 border border-blue-200 rounded-3xl p-6 flex items-center gap-5 shadow-sm">
                    <div class="w-14 h-14 bg-primary text-white rounded-full flex items-center justify-center text-2xl shadow-md shrink-0">
                        <i class="fa-solid fa-user-check"></i>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500 font-bold mb-1">คุณกำลังเรียกใช้บริการช่างท่านนี้:</p>
                        <p class="font-bold text-primary text-xl">
                            <?= htmlspecialchars($tech_info['firstname'] . ' ' . $tech_info['lastname']) ?> 
                            <?= !empty($tech_info['shop_name']) ? '<span class="text-base font-medium text-slate-500 ml-1">(' . htmlspecialchars($tech_info['shop_name']) . ')</span>' : '' ?>
                        </p>
                    </div>
                    <input type="hidden" name="tech_id" value="<?= htmlspecialchars($tech_id) ?>">
                </div>

                <section class="bg-white p-8 rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-100 relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-4 opacity-5 pointer-events-none">
                        <i class="fa-solid fa-layer-group text-9xl text-slate-50"></i>
                    </div>
                    
                    <h2 class="text-xl font-bold mb-6 flex items-center text-slate-800 relative z-10">
                        <div class="w-10 h-10 rounded-lg bg-orange-100 text-secondary flex items-center justify-center mr-3 shadow-sm">
                            <i class="fa-solid fa-bolt"></i>
                        </div>
                        1. เลือกประเภทงาน
                    </h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 relative z-10">
                        <label class="cursor-pointer group">
                            <input type="radio" name="service_type" value="fast" class="radio-card sr-only" <?= $pre_type == 'fast' ? 'checked' : '' ?>>
                            <div class="border-2 border-slate-200 rounded-2xl p-6 transition-all duration-300 h-full flex items-start gap-4 relative bg-white hover:border-orange-200">
                                <div class="icon-box w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-2xl transition-colors duration-300 flex-shrink-0">
                                    <i class="fa-solid fa-motorcycle"></i>
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-bold text-lg text-slate-800 group-hover:text-secondary transition-colors">EasyFast (งานด่วน)</h3>
                                    <p class="text-sm text-slate-500 mt-1 leading-relaxed">งานซ่อมเล็กๆ น้อยๆ ทั่วไป เช่น น้ำรั่ว ไฟดับ แอร์ไม่เย็น ช่างเข้าถึงไว จบงานภายในวันเดียว</p>
                                </div>
                                <div class="check-icon absolute top-4 right-4 w-6 h-6 bg-secondary text-white rounded-full flex items-center justify-center opacity-0 transition-all duration-300 transform scale-50 shadow-md">
                                    <i class="fa-solid fa-check text-xs"></i>
                                </div>
                            </div>
                        </label>

                        <label class="cursor-pointer group">
                            <input type="radio" name="service_type" value="project" class="radio-card sr-only" <?= $pre_type == 'project' ? 'checked' : '' ?>>
                            <div class="border-2 border-slate-200 rounded-2xl p-6 transition-all duration-300 h-full flex items-start gap-4 relative bg-white hover:border-blue-200">
                                <div class="icon-box w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-2xl transition-colors duration-300 flex-shrink-0">
                                    <i class="fa-solid fa-building-shield"></i>
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-bold text-lg text-slate-800 group-hover:text-primary transition-colors">EasyProject (งานใหญ่)</h3>
                                    <p class="text-sm text-slate-500 mt-1 leading-relaxed">งานรีโนเวท ต่อเติม วางระบบไฟ/น้ำใหม่ทั้งหลัง ต้องการการวางแผนและใช้เวลาดำเนินงาน</p>
                                </div>
                                <div class="check-icon absolute top-4 right-4 w-6 h-6 bg-secondary text-white rounded-full flex items-center justify-center opacity-0 transition-all duration-300 transform scale-50 shadow-md">
                                    <i class="fa-solid fa-check text-xs"></i>
                                </div>
                            </div>
                        </label>
                    </div>
                </section>

                <section class="bg-white p-8 rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-100">
                    <h2 class="text-xl font-bold mb-6 flex items-center text-slate-800">
                        <div class="w-10 h-10 rounded-lg bg-blue-100 text-primary flex items-center justify-center mr-3 shadow-sm">
                            <i class="fa-solid fa-list-check"></i>
                        </div>
                        2. รายละเอียดงาน
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">หมวดหมู่บริการ <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <select name="category_id" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl px-4 py-3.5 outline-none appearance-none transition-all cursor-pointer" required>
                                    <option value="" disabled selected>-- เลือกหมวดหมู่ --</option>
                                    <?php foreach($cats as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= (isset($_GET['cat_id']) && $_GET['cat_id'] == $c['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">วันที่และเวลาที่ต้องการช่าง <span class="text-red-500">*</span></label>
                            <input type="datetime-local" name="booking_date" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl px-4 py-3 outline-none transition-all" required min="<?= date('Y-m-d\TH:i') ?>">
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">อธิบายอาการ / สิ่งที่ต้องการให้ทำ <span class="text-red-500">*</span></label>
                        <textarea name="description" rows="4" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl px-4 py-3 outline-none transition-all" placeholder="เช่น แอร์ไม่เย็นมีน้ำหยด, ต้องการทาสีห้องนอนขนาด 4x4 เมตร..." required></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">รูปภาพหน้างาน (ถ้ามี)</label>
                        <div class="border-2 border-dashed border-slate-300 bg-slate-50 rounded-2xl p-8 text-center hover:bg-white hover:border-primary transition-all cursor-pointer group" onclick="document.getElementById('fileInput').click()">
                            <input type="file" name="images[]" id="fileInput" multiple accept="image/*" class="hidden" onchange="previewImages(this)">
                            <div class="w-16 h-16 bg-white rounded-full shadow-sm flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition-transform text-primary text-2xl border border-slate-100">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                            </div>
                            <p class="text-slate-600 font-medium group-hover:text-primary transition-colors">คลิกเพื่ออัปโหลดรูปภาพ</p>
                            <p class="text-xs text-slate-400 mt-1">รองรับไฟล์ .jpg, .png (สูงสุด 5 รูป)</p>
                        </div>
                        <div id="imagePreview" class="grid grid-cols-2 md:grid-cols-5 gap-3 mt-4"></div>
                    </div>
                </section>

                <section class="bg-white p-8 rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-100">
                    <h2 class="text-xl font-bold mb-6 flex items-center text-slate-800">
                        <div class="w-10 h-10 rounded-lg bg-green-100 text-green-600 flex items-center justify-center mr-3 shadow-sm">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        3. สถานที่หน้างาน
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">ที่อยู่ / จุดสังเกต <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <i class="fa-solid fa-location-dot absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input type="text" name="address" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl pl-11 pr-4 py-3 outline-none transition-all" placeholder="บ้านเลขที่, หมู่บ้าน, ซอย, ถนน" required>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">จังหวัด <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <select name="province" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl px-4 py-3.5 outline-none appearance-none transition-all cursor-pointer" required>
                                    <option value="" disabled selected>เลือกจังหวัด</option>
                                    <?php foreach($provinces as $p): ?>
                                        <option value="<?= htmlspecialchars($p['province_name']) ?>"><?= htmlspecialchars($p['province_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
                            </div>
                        </div>
                        
                        <div class="md:col-span-3 mt-2">
                            <div class="flex justify-between items-center mb-2">
                                <label class="block text-sm font-bold text-slate-700 ml-1">ปักหมุดตำแหน่งที่ตั้ง <span class="text-slate-400 font-normal text-xs">(ช่วยให้ช่างเดินทางได้ถูกต้องยิ่งขึ้น)</span></label>
                                <button type="button" onclick="getCurrentLocation()" class="text-xs font-bold text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition-colors border border-blue-100">
                                    <i class="fa-solid fa-location-crosshairs mr-1"></i> ใช้ตำแหน่งปัจจุบัน
                                </button>
                            </div>
                            
                            <div class="w-full h-72 bg-slate-100 rounded-2xl relative overflow-hidden border border-slate-200 z-10">
                                <div id="map" class="w-full h-full"></div>
                            </div>
                            
                            <input type="hidden" name="latitude" id="lat">
                            <input type="hidden" name="longitude" id="lng">
                        </div>
                    </div>
                </section>

                <div class="flex flex-col-reverse md:flex-row items-center justify-between gap-4 pt-4 border-t border-slate-200 mt-8">
                    <a href="index.php" class="text-slate-500 font-bold hover:text-slate-800 transition py-3 px-6 rounded-xl hover:bg-slate-100 w-full md:w-auto text-center">
                        <i class="fa-solid fa-xmark mr-2"></i> ยกเลิก
                    </a>
                    <button type="submit" name="submit_booking" class="bg-gradient-to-r from-secondary to-orange-600 text-white px-10 py-4 rounded-xl font-bold text-lg shadow-lg shadow-orange-200 hover:shadow-orange-300 hover:-translate-y-1 transition-all w-full md:w-auto flex items-center justify-center">
                        <span>ยืนยันเรียกช่าง</span> 
                        <i class="fa-solid fa-paper-plane ml-3"></i>
                    </button>
                </div>

            </form>
        <?php endif; ?>
    </main>

    <footer class="bg-white pt-16 pb-8 border-t border-slate-100 mt-auto">
        <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
            <div class="col-span-1 md:col-span-2 lg:col-span-1">
                <a href="../index.php" class="flex items-center gap-2 mb-4">
                    <img src="icon/easylogo.png" alt="EasyFixx Logo" class="w-8 h-8 rounded-lg">
                    <span class="text-xl font-bold text-slate-800">Easy<span class="text-primary">Fixx</span></span>
                </a>
                <p class="text-slate-500 text-sm leading-relaxed mb-6">
                    แพลตฟอร์มจับคู่ช่างฝีมือดีกับผู้ใช้งาน มาตรฐานใหม่ของการซ่อมแซมบ้าน สะดวก รวดเร็ว ปลอดภัย
                </p>
            </div>
            
            <div>
                <h5 class="text-slate-900 font-bold mb-4">บริการ</h5>
                <ul class="space-y-2 text-sm text-slate-500">
                    <li><a href="book_service.php?type=fast" class="hover:text-primary transition">บริการซ่อมด่วน</a></li>
                    <li><a href="book_service.php?type=project" class="hover:text-primary transition">บริการงานโครงการ</a></li>
                    <li><a href="search_tech.php" class="hover:text-primary transition">ค้นหาช่างใกล้ตัว</a></li>
                </ul>
            </div>

            <div>
                <h5 class="text-slate-900 font-bold mb-4">พาร์ทเนอร์</h5>
                <ul class="space-y-2 text-sm text-slate-500">
                    <?php if (!isset($_SESSION['user_id'])): ?>
                    <li><a href="register/tech_register.php" class="hover:text-primary transition">สมัครเป็นช่าง</a></li>
                    <li><a href="tech_login.php" class="hover:text-primary transition">เข้าสู่ระบบช่าง</a></li>
                    <?php endif; ?>
                    <li><a href="help_center.php" class="hover:text-primary transition">ศูนย์ช่วยเหลือ</a></li>
                </ul>
            </div>

            <div>
                <h5 class="text-slate-900 font-bold mb-4">ติดต่อเรา</h5>
                <ul class="space-y-3 text-sm text-slate-500">
                    <li class="flex items-start"><i class="fa-solid fa-location-dot mt-1 mr-2 text-primary"></i> กรุงเทพมหานคร, ไทย</li>
                    <li class="flex items-center"><i class="fa-solid fa-envelope mr-2 text-primary"></i> contact@easyfixx.com</li>
                </ul>
            </div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 pt-8 border-t border-slate-100 flex flex-col md:flex-row justify-between items-center text-xs text-slate-400">
            <p>&copy; 2026 EasyFixx. All rights reserved.</p>
            <div class="flex space-x-6 mt-4 md:mt-0">
                <a href="privacy.php" class="hover:text-slate-600 transition">Privacy</a>
                <a href="terms.php" class="hover:text-slate-600 transition">Terms</a>
            </div>
        </div>
    </footer>

    <script>
        // === 0. ป้องกันการกด Submit รัวๆ และเปลี่ยนปุ่มสถานะกำลังโหลด ===
        function disableSubmitBtn(form) {
            const btn = form.querySelector('button[name="submit_booking"]');
            if(btn) {
                // ป้องกันการกดย้ำโดยเอา Pointer Event ออก 
                btn.style.pointerEvents = 'none';
                btn.classList.add('opacity-70');
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-2"></i> กำลังประมวลผล...';
            }
            return true;
        }

        // === 1. User Menu Logic ===
        const userBtn = document.getElementById('user-menu-button');
        const userDropdown = document.getElementById('user-menu-dropdown');
        const userIcon = document.getElementById('user-menu-icon');

        if(userBtn && userDropdown) {
            userBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                userDropdown.classList.toggle('hidden');
                if(userIcon) userIcon.classList.toggle('rotate-180');
            });

            document.addEventListener('click', (e) => {
                if (!userBtn.contains(e.target) && !userDropdown.contains(e.target)) {
                    userDropdown.classList.add('hidden');
                    if(userIcon) userIcon.classList.remove('rotate-180');
                }
            });
        }

        <?php if ($has_tech): ?>
        // === 2. Image Preview Logic ===
        function previewImages(input) {
            const preview = document.getElementById('imagePreview');
            preview.innerHTML = ''; 
            
            if (input.files) {
                if(input.files.length > 5) {
                    Swal.fire({ icon: 'warning', title: 'แจ้งเตือน', text: 'อัปโหลดได้สูงสุด 5 รูปครับ' });
                    input.value = "";
                    return;
                }

                Array.from(input.files).forEach(file => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const div = document.createElement('div');
                        div.className = "relative h-24 w-full rounded-xl overflow-hidden border border-slate-200 shadow-sm group";
                        div.innerHTML = `
                            <img src="${e.target.result}" class="w-full h-full object-cover transition-transform group-hover:scale-110">
                            <div class="absolute inset-0 bg-black/20 group-hover:bg-transparent transition-colors"></div>
                        `;
                        preview.appendChild(div);
                    }
                    reader.readAsDataURL(file);
                });
            }
        }

        // === 3. OpenStreetMap (Leaflet.js) Logic ===
        var defaultLat = 13.7563;
        var defaultLng = 100.5018;

        var map = L.map('map').setView([defaultLat, defaultLng], 10);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        var marker = L.marker([defaultLat, defaultLng], {draggable: true}).addTo(map);

        marker.on('dragend', function(e) {
            var position = marker.getLatLng();
            document.getElementById('lat').value = position.lat;
            document.getElementById('lng').value = position.lng;
        });

        map.on('click', function(e) {
            marker.setLatLng(e.latlng);
            document.getElementById('lat').value = e.latlng.lat;
            document.getElementById('lng').value = e.latlng.lng;
        });

        function getCurrentLocation() {
            if (navigator.geolocation) {
                Swal.fire({
                    title: 'กำลังค้นหาตำแหน่ง...',
                    allowOutsideClick: false,
                    didOpen: () => { Swal.showLoading(); }
                });

                navigator.geolocation.getCurrentPosition(function(position) {
                    var lat = position.coords.latitude;
                    var lng = position.coords.longitude;
                    var newLatLng = new L.LatLng(lat, lng);
                    
                    marker.setLatLng(newLatLng);
                    map.setView(newLatLng, 16); 
                    
                    document.getElementById('lat').value = lat;
                    document.getElementById('lng').value = lng;
                    
                    Swal.close();
                }, function(error) {
                    Swal.fire({ 
                        icon: 'error', 
                        title: 'ดึงตำแหน่งไม่สำเร็จ', 
                        text: 'กรุณาเปิดการระบุตำแหน่ง (Location Services) บนอุปกรณ์ของคุณ' 
                    });
                });
            } else {
                Swal.fire({ icon: 'error', title: 'ไม่รองรับ', text: 'เบราว์เซอร์ของคุณไม่รองรับการดึงตำแหน่งครับ' });
            }
        }
        <?php endif; ?>
    </script>

    <?php if($msg): ?>
    <script>
        Swal.fire({
            icon: '<?=$msg_type?>',
            title: '<?= $msg_type == "success" ? "สำเร็จ!" : "รายละเอียดข้อผิดพลาด" ?>',
            text: '<?=$msg?>',
            confirmButtonColor: '#003366',
            confirmButtonText: 'ตกลง',
            padding: '2em',
            customClass: { popup: 'rounded-3xl' },
            allowOutsideClick: false // บังคับให้ผู้ใช้กดปุ่ม 'ตกลง' เท่านั้น
        }).then((result) => {
            // เมื่อกดตกลงแล้ว ให้เด้งกลับไปหน้า index (หรือหน้าแผงควบคุม) ทันที
            if ('<?=$msg_type?>' === 'success') {
                window.location.href = 'index.php'; 
            }
        });
    </script>
    <?php endif; ?>

</body>
</html>