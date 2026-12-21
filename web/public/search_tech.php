<?php
session_start();
require_once '../config/db.php';

// 1. รับค่าจาก URL (GET)
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$province_filter = isset($_GET['province']) ? $_GET['province'] : '';
$cat_filter = isset($_GET['cat_id']) ? $_GET['cat_id'] : '';

// 2. ดึงข้อมูลจังหวัดและหมวดหมู่สำหรับตัวกรอง
try {
    $provinces = $conn->query("SELECT DISTINCT province_name FROM service_areas ORDER BY province_name ASC");
    $categories = $conn->query("SELECT * FROM categories ORDER BY id ASC");
} catch(PDOException $e) { /* Ignore */ }

// 3. สร้าง SQL Query สำหรับค้นหาช่าง (ปรับให้ตรงกับโครงสร้าง Database จริง)
$sql = "SELECT t.*, c.name as category_name, c.icon 
        FROM technicians t 
        LEFT JOIN categories c ON t.category_id = c.id 
        WHERE t.status = 'approved'";

$params = [];

// เติมเงื่อนไขตาม Input
if (!empty($keyword)) {
    // ค้นหาจาก ชื่อ-นามสกุล, ชื่อร้าน หรือ หมวดหมู่
    $sql .= " AND (CONCAT(t.firstname, ' ', t.lastname) LIKE ? OR t.shop_name LIKE ? OR c.name LIKE ?)";
    $search_term = "%$keyword%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($province_filter)) {
    // กรองจากจังหวัด
    $sql .= " AND t.province = ?";
    $params[] = $province_filter;
}

if (!empty($cat_filter)) {
    // กรองจากหมวดหมู่
    $sql .= " AND t.category_id = ?";
    $params[] = $cat_filter;
}

// เรียงลำดับจากวันที่สมัครล่าสุด (เนื่องจากยังไม่มีคอลัมน์ rating ใน DB)
$sql .= " ORDER BY t.created_at DESC"; 

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $technicians = [];
}

// Helper Function: รูปโปรไฟล์ (เนื่องจาก DB มีแค่ id_card_image จึงจำลองรูปโปรไฟล์ไปก่อน)
function getProfileImage($tech_id) {
    $img_path = "../uploads/profiles/tech_" . $tech_id . ".jpg";
    return file_exists($img_path) ? $img_path : "https://ui-avatars.com/api/?background=0D8ABC&color=fff&name=Tech+".$tech_id;
}

// ตรวจสอบสถานะล็อกอิน
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? ($_SESSION['name'] ?? $_SESSION['fullname'] ?? "ผู้ใช้งาน") : ""; 
$user_role = $is_logged_in ? ($_SESSION['role'] ?? 'user') : "";
$dashboard_link = "index.php"; 
?>

<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ค้นหาช่าง | EasyFixx</title>
    <link rel="icon" type="image/png" href="icon/easylogo.png">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Kanit', 'sans-serif'] },
                    colors: {
                        primary: '#003366', // Blue
                        secondary: '#FF8C00', // Orange
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f8faff; background-image: radial-gradient(#e5e7eb 1px, transparent 1px); background-size: 20px 20px; }
        .glass-nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.5);
        }
        .tech-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }
        .dropdown-enter { animation: dropIn 0.2s cubic-bezier(0.165, 0.84, 0.44, 1) forwards; }
        @keyframes dropIn {
            from { opacity: 0; transform: translateY(10px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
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
                    <img src="icon/easylogo.png" alt="EasyFixx" class="h-10 w-auto mr-2">
                    <div class="flex flex-col">
                        <span class="text-2xl font-black text-primary leading-none tracking-tight">Easy<span class="text-secondary">Fixx</span></span>
                        <span class="text-[0.65rem] text-slate-500 font-bold uppercase tracking-widest">Find Technicians</span>
                    </div>
                </a>
            </div>
            
            <?php if($is_logged_in): ?>
                <div class="relative">
                    <button id="user-menu-button" class="flex items-center gap-3 focus:outline-none group p-1.5 pr-3 rounded-full hover:bg-slate-100 transition-colors border border-transparent hover:border-slate-200">
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary to-blue-500 text-white flex items-center justify-center font-bold shadow-md">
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
            <?php else: ?>
                <a href="login.php" class="text-primary font-bold hover:underline px-4 py-2 bg-blue-50 rounded-lg hover:bg-blue-100 transition">เข้าสู่ระบบ</a>
            <?php endif; ?>
        </div>
    </nav>

    <main class="flex-grow">
        <div class="pt-28 pb-10 bg-white border-b border-slate-200 shadow-sm px-4">
            <div class="max-w-7xl mx-auto">
                <h1 class="text-3xl font-extrabold text-slate-800 mb-6">ค้นหาช่างฝีมือดี <span class="text-secondary">ใกล้บ้านคุณ</span></h1>
                
                <form action="" method="GET" class="bg-slate-50 p-4 rounded-2xl border border-slate-200 shadow-inner grid grid-cols-1 md:grid-cols-4 gap-3">
                    
                    <div class="relative md:col-span-2">
                        <i class="fa-solid fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-primary focus:ring-2 focus:ring-blue-100 outline-none transition" placeholder="ค้นหาชื่อช่าง, ชื่อร้าน, งานซ่อม...">
                    </div>

                    <div class="relative">
                        <i class="fa-solid fa-filter absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <select name="cat_id" class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-primary focus:ring-2 focus:ring-blue-100 outline-none transition appearance-none cursor-pointer bg-white">
                            <option value="">ทุกหมวดหมู่</option>
                            <?php foreach($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $cat_filter == $c['id'] ? 'selected' : '' ?>><?= $c['name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="relative">
                        <i class="fa-solid fa-map-marker-alt absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <select name="province" class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-primary focus:ring-2 focus:ring-blue-100 outline-none transition appearance-none cursor-pointer bg-white">
                            <option value="">ทุกพื้นที่</option>
                            <?php foreach($provinces as $p): ?>
                                <option value="<?= $p['province_name'] ?>" <?= $province_filter == $p['province_name'] ? 'selected' : '' ?>><?= $p['province_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="md:col-span-4 bg-primary text-white py-3 rounded-xl font-bold hover:bg-blue-800 transition shadow-lg shadow-blue-200 mt-2">
                        <i class="fa-solid fa-magnifying-glass mr-2"></i> ค้นหาทันที
                    </button>
                </form>

                <?php if($keyword || $province_filter || $cat_filter): ?>
                <div class="flex flex-wrap gap-2 mt-4">
                    <span class="text-sm text-slate-500 mr-2 self-center">ผลการค้นหาสำหรับ:</span>
                    <?php if($keyword): ?>
                        <span class="px-3 py-1 bg-blue-50 text-primary rounded-full text-xs font-bold border border-blue-100">"<?= htmlspecialchars($keyword) ?>"</span>
                    <?php endif; ?>
                    <?php if($cat_filter): ?>
                        <span class="px-3 py-1 bg-orange-50 text-secondary rounded-full text-xs font-bold border border-orange-100">หมวดหมู่ที่เลือก</span>
                    <?php endif; ?>
                    <?php if($province_filter): ?>
                        <span class="px-3 py-1 bg-green-50 text-green-600 rounded-full text-xs font-bold border border-green-100"><i class="fa-solid fa-location-dot mr-1"></i><?= htmlspecialchars($province_filter) ?></span>
                    <?php endif; ?>
                    <a href="search_tech.php" class="text-xs text-red-500 hover:underline self-center ml-2">ล้างค่าค้นหา</a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 py-10">
            <?php if (count($technicians) > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    <?php foreach($technicians as $tech): 
                        // จำลองข้อมูล Rating และรีวิว
                        $stars = 5.0; 
                        $review_count = rand(10, 150); 
                        $fullname = htmlspecialchars($tech['firstname'] . ' ' . $tech['lastname']);
                        $display_name = !empty($tech['shop_name']) ? htmlspecialchars($tech['shop_name']) : $fullname;
                        $location = htmlspecialchars($tech['amphure'] . ', ' . $tech['province']);
                    ?>
                    <div class="tech-card bg-white rounded-2xl border border-slate-100 overflow-hidden transition-all duration-300 relative group flex flex-col">
                        <div class="absolute top-4 left-4 bg-white/90 backdrop-blur-sm px-3 py-1 rounded-full text-xs font-bold text-primary shadow-sm z-10 border border-slate-100">
                            <i class="<?= $tech['icon'] ?? 'fa-solid fa-screwdriver-wrench' ?> mr-1"></i> <?= $tech['category_name'] ?>
                        </div>
                        
                        <div class="h-32 bg-gradient-to-r from-slate-200 to-slate-100 relative">
                             <div class="absolute top-4 right-4 bg-green-500 text-white w-6 h-6 rounded-full flex items-center justify-center text-xs shadow-md" title="ยืนยันตัวตนแล้ว">
                                <i class="fa-solid fa-check"></i>
                            </div>
                        </div>
                        
                        <div class="px-6 pb-6 -mt-12 relative flex-grow flex flex-col">
                            <div class="w-24 h-24 rounded-2xl bg-white p-1 shadow-md mx-auto mb-3 shrink-0">
                                <img src="<?= getProfileImage($tech['id']) ?>" class="w-full h-full object-cover rounded-xl bg-slate-50" alt="Tech Profile">
                            </div>
                            
                            <div class="text-center flex-grow flex flex-col">
                                <h3 class="font-bold text-lg text-slate-800"><?= $display_name ?></h3>
                                <?php if(!empty($tech['shop_name'])): ?>
                                    <p class="text-xs text-slate-500 mb-1">โดย <?= $fullname ?></p>
                                <?php endif; ?>
                                
                                <div class="flex items-center justify-center gap-1 text-yellow-400 text-sm my-2">
                                    <i class="fa-solid fa-star"></i>
                                    <span class="font-bold text-slate-700"><?= $stars ?></span>
                                    <span class="text-slate-400 text-xs">(<?= $review_count ?> รีวิว)</span>
                                </div>

                                <p class="text-sm text-slate-500 line-clamp-2 h-10 mb-4 px-2 flex-grow">
                                    ช่างมืออาชีพ ยินดีให้บริการงานซ่อมทุกประเภทด้วยความใส่ใจและปลอดภัย
                                </p>

                                <div class="flex items-center justify-center gap-2 text-xs font-medium text-slate-500 bg-slate-50 py-2 rounded-lg mb-4 border border-slate-100 mt-auto">
                                    <span><i class="fa-solid fa-map-pin text-red-400"></i> <?= $location ?></span>
                                    <span class="w-px h-3 bg-slate-300"></span>
                                    <span><i class="fa-solid fa-tag text-secondary"></i> ราคาประเมินหน้างาน</span>
                                </div>

                                <a href="book_service.php?cat_id=<?= $tech['category_id'] ?>&tech_id=<?= $tech['id'] ?>" class="block w-full py-2.5 rounded-xl bg-white border-2 border-primary text-primary font-bold hover:bg-primary hover:text-white transition-all shadow-sm mt-auto">
                                    จ้างงาน
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="flex flex-col items-center justify-center py-20 text-center">
                    <div class="w-32 h-32 bg-slate-100 rounded-full flex items-center justify-center mb-6 text-slate-300 text-5xl">
                        <i class="fa-solid fa-search"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-slate-700 mb-2">ไม่พบช่างที่คุณค้นหา</h2>
                    <p class="text-slate-500 max-w-md mx-auto">ลองเปลี่ยนคำค้นหา หรือเลือกหมวดหมู่และพื้นที่ให้กว้างขึ้น</p>
                    <a href="search_tech.php" class="mt-6 px-6 py-2 rounded-lg bg-secondary text-white font-bold hover:bg-orange-600 transition">
                        ล้างตัวกรองทั้งหมด
                    </a>
                </div>
            <?php endif; ?>
        </div>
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
                    <?php if (!$is_logged_in): ?>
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
    </script>
</body>
</html>