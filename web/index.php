<?php
// 1. เริ่มต้น Session และเชื่อมต่อฐานข้อมูล
session_start();
require_once 'config/db.php';

// 2. เตรียมตัวแปร Default
$provinces = [];
$categories = [];
$tech_count = "500+";
$job_count = "10k+";

// 3. ดึงข้อมูลจริงจาก Database
try {
    // 3.1 ดึงรายชื่อจังหวัดสำหรับ Dropdown
    $stmt_prov = $conn->query("SELECT DISTINCT province_name FROM service_areas ORDER BY province_name ASC");
    $provinces = $stmt_prov->fetchAll(PDO::FETCH_ASSOC);

    // 3.2 ดึงหมวดหมู่บริการ (จำกัด 6 รายการแรก)
    $stmt_cat = $conn->query("SELECT id, name, icon FROM categories ORDER BY id ASC LIMIT 6");
    $categories = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);

    // 3.3 ดึงสถิติจำนวนช่างและงาน
    try {
        $stmt_tech = $conn->query("SELECT COUNT(*) FROM technicians WHERE status = 'approved'");
        $real_tech = $stmt_tech->fetchColumn();
        if($real_tech > 0) $tech_count = $real_tech;

        $stmt_job = $conn->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'");
        $real_job = $stmt_job->fetchColumn();
        if($real_job > 0) $job_count = $real_job . "+";
    } catch (Exception $e) {}

} catch(PDOException $e) {
    // กรณีต่อ DB ไม่ติด ให้เว็บแสดงผลโครงสร้างเดิมได้
}

// 4. ฟังก์ชันจัดการไอคอน (Icon Helper)
function getIconClass($db_icon) {
    if (empty($db_icon)) return 'fa-solid fa-screwdriver-wrench';
    if (strpos($db_icon, 'fa-solid') === false && 
        strpos($db_icon, 'fa-brands') === false && 
        strpos($db_icon, 'fa-regular') === false) {
        return 'fa-solid ' . $db_icon;
    }
    return $db_icon;
}

// 5. ตรวจสอบสถานะล็อกอิน
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? ($_SESSION['name'] ?? $_SESSION['fullname'] ?? "ผู้ใช้งาน") : ""; 
$user_role = $is_logged_in ? ($_SESSION['role'] ?? 'user') : "";

// =========================================================================
// แจ้งเตือนเข้าสู่ระบบ (Show Notification Only Once After Login)
// =========================================================================
$show_login_success = false;
if ($is_logged_in && !isset($_SESSION['has_seen_login_alert'])) {
    $show_login_success = true;
    $_SESSION['has_seen_login_alert'] = true; // ตั้งค่าว่าเคยเห็นแล้ว จะได้ไม่เด้งซ้ำตอนรีเฟรชหน้า
}

// =========================================================================
// 6. ตรวจสอบและจำกัดสิทธิ์ (ถ้าไม่ใช่ User ให้เด้งกลับไปหน้าของตัวเอง)
// =========================================================================
if ($is_logged_in) {
    if ($user_role === 'tech') {
        header("Location: chang/index.php");
        exit(); // จบการทำงานทันที ป้องกันการโหลดหน้าเว็บต่อ
    } elseif ($user_role === 'admin') {
        header("Location: admin/adminpanel.php");
        exit();
    }
}

// กำหนดลิงก์ Dashboard
$dashboard_link = "public/index.php"; 
?>
<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EasyFixx - แพลตฟอร์มรวมช่างมืออาชีพ งานซ่อมจบไว ไว้ใจเรา</title>
    
    <link rel="icon" type="image/png" href="public/icon/easylogo.png">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Kanit', 'sans-serif'] },
                    colors: {
                        primary: '#0f172a', // Slate 900
                        accent: '#3b82f6',  // Blue 500
                        secondary: '#f97316', // Orange 500
                    },
                    boxShadow: {
                        'soft': '0 4px 20px -2px rgba(0, 0, 0, 0.05)',
                        'glow': '0 0 15px rgba(59, 130, 246, 0.5)',
                    }
                }
            }
        }
    </script>

    <style>
        /* Modern Utilities */
        .glass-nav {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.6);
        }
        
        .hero-gradient {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            position: relative;
            overflow: hidden;
        }

        .blob-anim {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.4;
            animation: moveBlob 10s infinite alternate;
        }
        @keyframes moveBlob {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(30px, -30px) scale(1.1); }
        }

        /* Card Hover Effects */
        .hover-lift {
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s ease;
        }
        .hover-lift:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px -5px rgba(0, 0, 0, 0.1);
        }

        /* Dropdown Animation */
        .dropdown-enter { animation: dropIn 0.2s cubic-bezier(0.165, 0.84, 0.44, 1) forwards; }
        @keyframes dropIn {
            from { opacity: 0; transform: translateY(10px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-700 antialiased flex flex-col min-h-screen">

    <nav class="glass-nav fixed w-full z-50 transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                
                <a href="index.php" class="flex items-center gap-3 group">
                    <img src="public/icon/easylogo.png" alt="EasyFixx Logo" class="w-10 h-10 rounded-xl shadow-lg group-hover:scale-110 transition-transform">
                    <div class="flex flex-col">
                        <span class="text-2xl font-bold text-slate-800 leading-none tracking-tight">Easy<span class="text-blue-600">Fixx</span></span>
                        <span class="text-[0.65rem] text-slate-500 font-medium tracking-widest uppercase mt-0.5">Professional Service</span>
                    </div>
                </a>

                <div class="hidden lg:flex items-center space-x-8">
                    <div class="flex space-x-6 text-sm font-medium text-slate-600">
                        <a href="#services" class="hover:text-blue-600 transition py-2">บริการของเรา</a>
                        <a href="#scales" class="hover:text-blue-600 transition py-2">ประเภทงาน</a>
                        
                        <?php if (!$is_logged_in): ?>
                        <a href="public/tech_login.php" onclick="return checkTechAccess(event)" class="hover:text-blue-600 transition py-2">สำหรับช่าง</a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="h-6 w-px bg-slate-200"></div>

                    <?php if ($is_logged_in): ?>
                        <div class="relative">
                            <button id="user-menu-button" class="flex items-center gap-3 focus:outline-none group p-1.5 pr-3 rounded-full hover:bg-slate-100 transition-colors border border-transparent hover:border-slate-200">
                                <div class="text-slate-400 group-hover:text-blue-600 transition-colors">
                                    <i class="fa-solid fa-circle-user text-4xl shadow-sm rounded-full bg-white"></i>
                                </div>
                                
                                <div class="text-left hidden xl:block leading-tight">
                                    <span class="block text-sm font-bold text-slate-700 group-hover:text-blue-700 transition"><?= htmlspecialchars($user_name) ?></span>
                                    <span class="block text-[10px] text-slate-500 uppercase tracking-wide"><?= ucfirst($user_role) ?></span>
                                </div>
                                <i class="fa-solid fa-chevron-down text-xs text-slate-400 group-hover:text-blue-500 transition-transform duration-300" id="user-menu-icon"></i>
                            </button>
                            
                            <div id="user-menu-dropdown" class="absolute right-0 mt-3 w-64 bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden hidden dropdown-enter origin-top-right z-50 ring-1 ring-black/5">
                                <div class="p-4 bg-slate-50 border-b border-slate-100 xl:hidden">
                                    <p class="text-sm font-bold text-slate-800 truncate"><?= htmlspecialchars($user_name) ?></p>
                                    <p class="text-xs text-slate-500"><?= ucfirst($user_role) ?></p>
                                </div>
                                <div class="p-2">
                                    <a href="<?= $dashboard_link ?>" class="flex items-center px-4 py-3 text-sm text-slate-600 hover:bg-blue-50 hover:text-blue-700 rounded-xl transition group">
                                        <span class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-400 flex items-center justify-center mr-3 group-hover:border-blue-200 group-hover:text-blue-600 transition">
                                            <i class="fa-solid fa-gauge"></i>
                                        </span>
                                        แผงควบคุม
                                    </a>
                                    <a href="public/my_bookings.php" class="flex items-center px-4 py-3 text-sm text-slate-600 hover:bg-orange-50 hover:text-orange-600 rounded-xl transition group">
                                        <span class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-400 flex items-center justify-center mr-3 group-hover:border-orange-200 group-hover:text-orange-500 transition">
                                            <i class="fa-solid fa-clipboard-list"></i>
                                        </span>
                                        ประวัติและสถานะงาน
                                    </a>
                                    <a href="public/profile.php" class="flex items-center px-4 py-3 text-sm text-slate-600 hover:bg-blue-50 hover:text-blue-700 rounded-xl transition group">
                                        <span class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-400 flex items-center justify-center mr-3 group-hover:border-blue-200 group-hover:text-blue-600 transition">
                                            <i class="fa-solid fa-user-gear"></i>
                                        </span>
                                        ตั้งค่าบัญชี
                                    </a>
                                </div>
                                <div class="border-t border-slate-100 p-2">
                                    <a href="public/logout.php" class="flex items-center px-4 py-3 text-sm text-red-500 hover:bg-red-50 rounded-xl transition group">
                                        <i class="fa-solid fa-right-from-bracket mr-3 ml-1"></i> ออกจากระบบ
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="flex items-center gap-3">
                            <a href="public/login.php" class="text-sm font-bold text-slate-600 hover:text-blue-600 transition px-3 py-2">เข้าสู่ระบบ</a>
                            <a href="public/register/tech_register.php" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-5 py-2.5 rounded-full shadow-lg shadow-blue-200 transition-all hover:-translate-y-0.5">
                                <i class="fa-solid fa-helmet-safety mr-2"></i> สมัครเป็นช่าง
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="lg:hidden">
                    <button id="mobile-menu-btn" class="text-slate-600 p-2 hover:bg-slate-100 rounded-lg transition">
                        <i class="fa-solid fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>

        <div id="mobile-menu" class="lg:hidden bg-white border-b border-slate-100 hidden absolute w-full z-40 shadow-lg">
            <div class="px-4 py-4 space-y-3">
                <a href="#services" class="block px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-50 font-medium">บริการของเรา</a>
                <a href="#scales" class="block px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-50 font-medium">ประเภทงาน</a>
                
                <?php if (!$is_logged_in): ?>
                <a href="public/tech_login.php" onclick="return checkTechAccess(event)" class="block px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-50 font-medium">สำหรับช่าง</a>
                <?php endif; ?>
                
                <div class="h-px bg-slate-100 my-2"></div>
                
                <?php if ($is_logged_in): ?>
                    <div class="flex items-center gap-3 px-4 py-2 mb-2">
                        <i class="fa-solid fa-circle-user text-4xl text-slate-300"></i>
                        <div>
                            <p class="font-bold text-slate-800"><?= htmlspecialchars($user_name) ?></p>
                            <p class="text-xs text-slate-500 uppercase"><?= $user_role ?></p>
                        </div>
                    </div>
                    <a href="<?= $dashboard_link ?>" class="block px-4 py-3 rounded-xl text-center bg-blue-50 text-blue-700 font-bold">Dashboard</a>
                    <a href="public/my_bookings.php" class="block px-4 py-3 rounded-xl text-center text-slate-600 bg-orange-50 hover:bg-orange-100 text-orange-600 font-bold mt-2">ประวัติและสถานะงาน</a>
                    <a href="public/profile.php" class="block px-4 py-3 rounded-xl text-center text-slate-600 hover:bg-slate-50 font-medium mt-2">ตั้งค่าบัญชี</a>
                    <a href="public/logout.php" class="block px-4 py-3 rounded-xl text-center text-red-500 border border-red-100 mt-2 font-bold">ออกจากระบบ</a>
                <?php else: ?>
                    <a href="public/login.php" class="block w-full px-4 py-3 rounded-xl border border-slate-200 text-center text-slate-700 font-bold">เข้าสู่ระบบ</a>
                    <a href="public/register/tech_register.php" class="block w-full px-4 py-3 rounded-xl bg-blue-600 text-white text-center font-bold">สมัครเป็นช่าง</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <header class="hero-gradient pt-36 pb-32 md:pt-48 md:pb-40 relative">
        <div class="blob-anim bg-blue-500 w-96 h-96 top-0 left-0 -translate-x-1/2 -translate-y-1/2"></div>
        <div class="blob-anim bg-orange-500 w-80 h-80 bottom-0 right-0 translate-x-1/3 translate-y-1/3 animation-delay-2000"></div>

        <div class="max-w-7xl mx-auto px-4 relative z-10 text-center">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-blue-200 text-xs font-bold uppercase tracking-wider mb-6 hover:bg-white/20 transition cursor-default">
                <span class="w-2 h-2 rounded-full bg-green-400 animate-pulse"></span>
                พร้อมให้บริการ 24 ชม.
            </div>
            
            <h1 class="text-4xl md:text-6xl lg:text-7xl font-extrabold text-white mb-6 leading-tight tracking-tight">
                หาช่างมืออาชีพ <br class="md:hidden"> 
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-300 to-white">ง่ายแค่ปลายนิ้ว</span>
            </h1>
            
            <p class="text-slate-300 text-lg md:text-xl max-w-2xl mx-auto mb-12 font-light leading-relaxed">
                ไม่ว่าจะเป็นงานซ่อมเล็ก หรือโปรเจกต์ใหญ่ EasyFixx คัดสรรช่างคุณภาพ <br class="hidden md:inline">ที่ผ่านการตรวจสอบประวัติ เพื่อความอุ่นใจของคุณ
            </p>

            <form action="public/search_tech.php" method="GET" class="max-w-4xl mx-auto relative group">
                <div class="absolute -inset-1 bg-gradient-to-r from-blue-500 to-orange-500 rounded-2xl blur opacity-30 group-hover:opacity-50 transition duration-500"></div>
                <div class="relative bg-white p-2.5 rounded-2xl shadow-2xl flex flex-col md:flex-row items-center gap-2">
                    <div class="flex-1 flex items-center w-full px-5 h-14 bg-slate-50 rounded-xl border border-transparent focus-within:bg-white focus-within:border-blue-200 focus-within:ring-4 focus-within:ring-blue-50 transition-all">
                        <i class="fas fa-search text-slate-400 mr-4 text-lg"></i>
                        <input type="text" name="q" placeholder="ซ่อมอะไรดี? (เช่น ล้างแอร์, ไฟดับ, ท่อตัน)" class="w-full bg-transparent outline-none text-slate-800 placeholder-slate-400 font-medium">
                    </div>
                    
                    <div class="flex gap-2 w-full md:w-auto">
                        <div class="relative w-full md:w-48">
                            <i class="fa-solid fa-location-dot absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <select name="province" class="h-14 pl-10 pr-8 w-full bg-slate-50 rounded-xl border border-transparent focus:bg-white focus:border-blue-200 focus:ring-4 focus:ring-blue-50 text-slate-600 font-medium outline-none cursor-pointer appearance-none">
                                <option value="">ทุกพื้นที่</option>
                                <?php foreach($provinces as $p): ?>
                                    <option value="<?= htmlspecialchars($p['province_name']) ?>"><?= htmlspecialchars($p['province_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <i class="fa-solid fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-xs text-slate-400 pointer-events-none"></i>
                        </div>
                        
                        <button type="submit" class="bg-blue-600 text-white h-14 px-8 rounded-xl font-bold text-lg hover:bg-blue-700 transition-all shadow-lg shadow-blue-600/30 whitespace-nowrap w-full md:w-auto flex items-center justify-center gap-2">
                            <span>ค้นหา</span>
                        </button>
                    </div>
                </div>
            </form>

            <div class="flex flex-wrap justify-center gap-6 md:gap-12 mt-12 text-white/60 text-sm font-medium">
                <div class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-green-400"></i> ช่างผ่านการยืนยันตัวตน</div>
                <div class="flex items-center gap-2"><i class="fa-solid fa-star text-yellow-400"></i> คะแนนรีวิว 4.8/5</div>
                <div class="flex items-center gap-2"><i class="fa-solid fa-shield-heart text-blue-400"></i> รับประกันงานซ่อม</div>
            </div>
        </div>
    </header>

    <section id="scales" class="relative z-20 -mt-20 px-4 pb-20">
        <div class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
                
                <div class="bg-white rounded-[2rem] p-8 shadow-xl border border-slate-100 relative overflow-hidden group hover-lift">
                    <div class="absolute top-0 right-0 w-40 h-40 bg-orange-50 rounded-bl-[100%] -mr-12 -mt-12 transition-transform group-hover:scale-110 duration-500"></div>
                    <div class="relative z-10">
                        <div class="flex justify-between items-start mb-6">
                            <div class="w-14 h-14 bg-orange-100 text-orange-600 rounded-2xl flex items-center justify-center text-2xl shadow-sm">
                                <i class="fa-solid fa-bolt"></i>
                            </div>
                            <span class="bg-orange-500 text-white px-3 py-1 rounded-full text-xs font-bold tracking-wide shadow-lg shadow-orange-200">งานด่วน 4-6 ชม.</span>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-800 mb-2">Easy<span class="text-orange-500">Fast</span></h3>
                        <p class="text-slate-500 mb-6 text-sm h-10">งานซ่อมแซมทั่วไป ฉุกเฉิน จบไว ไม่ยืดเยื้อ</p>
                        
                        <ul class="space-y-3 mb-8">
                            <li class="flex items-center text-sm text-slate-600"><i class="fa-solid fa-check-circle text-orange-400 mr-3"></i>ล้างแอร์ / ซ่อมแอร์</li>
                            <li class="flex items-center text-sm text-slate-600"><i class="fa-solid fa-check-circle text-orange-400 mr-3"></i>ท่อน้ำประปารั่ว / ท่อน้ำตัน</li>
                            <li class="flex items-center text-sm text-slate-600"><i class="fa-solid fa-check-circle text-orange-400 mr-3"></i>ติดตั้งระบบไฟฟ้า / ตรวจเช็กและซ่อมบำรุง</li>
                        </ul>

                        <a href="<?= $is_logged_in ? 'public/book_service.php?type=fast' : 'public/login.php' ?>" class="block w-full text-center py-3.5 rounded-xl font-bold border-2 border-orange-500 text-orange-600 hover:bg-orange-500 hover:text-white transition-all duration-300">
                            เรียกช่างด่วน
                        </a>
                    </div>
                </div>

                <div class="bg-white rounded-[2rem] p-8 shadow-xl border border-slate-100 relative overflow-hidden group hover-lift">
                    <div class="absolute top-0 right-0 w-40 h-40 bg-blue-50 rounded-bl-[100%] -mr-12 -mt-12 transition-transform group-hover:scale-110 duration-500"></div>
                    <div class="relative z-10">
                        <div class="flex justify-between items-start mb-6">
                            <div class="w-14 h-14 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center text-2xl shadow-sm">
                                <i class="fa-solid fa-building-user"></i>
                            </div>
                            <span class="bg-blue-600 text-white px-3 py-1 rounded-full text-xs font-bold tracking-wide shadow-lg shadow-blue-200">งานที่ระยะเวลา 2-7+ วัน</span>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-800 mb-2">Easy<span class="text-blue-600">Project</span></h3>
                        <p class="text-slate-500 mb-6 text-sm h-10">งานรีโนเวท ต่อเติม วางระบบใหม่ เน้นความละเอียด</p>
                        
                        <ul class="space-y-3 mb-8">
                            <li class="flex items-center text-sm text-slate-600"><i class="fa-solid fa-check-circle text-blue-400 mr-3"></i>รีโนเวทบ้าน / งานต่อเติมครัว</li>
                            <li class="flex items-center text-sm text-slate-600"><i class="fa-solid fa-check-circle text-blue-400 mr-3"></i>งานติดตั้งระบบไฟฟ้า / งานติดตั้งระบบประปา</li>
                            <li class="flex items-center text-sm text-slate-600"><i class="fa-solid fa-check-circle text-blue-400 mr-3"></i>ทาสีอาคาร / ปูกระเบื้อง</li>
                        </ul>

                        <a href="<?= $is_logged_in ? 'public/book_service.php?type=project' : 'public/login.php' ?>" class="block w-full text-center py-3.5 rounded-xl font-bold bg-blue-600 text-white hover:bg-blue-700 transition-all duration-300 shadow-lg shadow-blue-200">
                            เริ่มโปรเจกต์
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <section id="services" class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-12">
                <span class="text-blue-600 font-bold tracking-wider uppercase text-xs mb-2 block">Our Services</span>
                <h2 class="text-3xl font-extrabold text-slate-800">หมวดหมู่บริการยอดนิยม</h2>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <?php foreach($categories as $cat): 
                    $iconClass = getIconClass($cat['icon']);
                ?>
                <a href="public/search_tech.php?cat_id=<?= $cat['id'] ?>" class="group block p-6 bg-slate-50 rounded-2xl hover:bg-white hover:shadow-xl hover:-translate-y-1 border border-slate-100 transition-all duration-300 text-center">
                    <div class="w-12 h-12 mx-auto rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-500 text-xl mb-4 group-hover:bg-blue-600 group-hover:text-white group-hover:border-transparent transition-all">
                        <i class="<?= $iconClass ?>"></i>
                    </div>
                    <span class="font-bold text-slate-600 text-sm group-hover:text-slate-900"><?= htmlspecialchars($cat['name']) ?></span>
                </a>
                <?php endforeach; ?>
                
                <?php if (count($categories) == 0): ?>
                    <div class="col-span-full text-center py-12 bg-slate-50 rounded-2xl border-dashed border-2 border-slate-200">
                        <i class="fa-solid fa-box-open text-slate-300 text-4xl mb-3"></i>
                        <p class="text-slate-400">ยังไม่มีข้อมูลหมวดหมู่</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="py-20 px-4 bg-slate-50">
        <div class="max-w-5xl mx-auto bg-slate-900 rounded-[2.5rem] p-10 md:p-16 text-center text-white relative overflow-hidden shadow-2xl">
            <div class="absolute top-0 right-0 -mr-20 -mt-20 w-80 h-80 bg-blue-600 rounded-full blur-[80px] opacity-20"></div>
            <div class="absolute bottom-0 left-0 -ml-20 -mb-20 w-80 h-80 bg-orange-600 rounded-full blur-[80px] opacity-20"></div>

            <div class="relative z-10">
                <h2 class="text-3xl md:text-5xl font-extrabold mb-6">พร้อมซ่อมแซมบ้านของคุณรึยัง?</h2>
                <p class="text-slate-400 text-lg mb-10 max-w-2xl mx-auto">ให้ EasyFixx ช่วยดูแล เพื่อให้คุณมีเวลาไปโฟกัสกับสิ่งที่สำคัญกว่า</p>
                <div class="flex flex-col md:flex-row justify-center gap-4">
                    <a href="<?= $is_logged_in ? 'public/book_service.php' : 'public/login.php' ?>" class="bg-blue-600 text-white px-8 py-4 rounded-xl font-bold text-lg hover:bg-blue-500 hover:-translate-y-1 transition-all shadow-lg shadow-blue-900/50">
                        เรียกช่างเดี๋ยวนี้
                    </a>
                    
                    <?php if ($is_logged_in): ?>
                    <a href="public/my_bookings.php" class="bg-slate-800 border border-slate-700 text-white px-8 py-4 rounded-xl font-bold text-lg hover:bg-slate-700 hover:-translate-y-1 transition-all shadow-lg shadow-slate-900/50">
                        <i class="fa-solid fa-clipboard-check mr-2"></i> ติดตามสถานะงาน
                    </a>
                    <?php else: ?>
                    <a href="public/register/tech_register.php" onclick="return checkTechAccess(event)" class="bg-slate-800 border border-slate-700 text-white px-8 py-4 rounded-xl font-bold text-lg hover:bg-slate-700 hover:-translate-y-1 transition-all shadow-lg shadow-slate-900/50">
                        <i class="fa-solid fa-helmet-safety mr-2"></i> สมัครเป็นช่าง
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-white pt-16 pb-8 border-t border-slate-100">
        <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 md:grid-cols-4 gap-12 mb-12">
            <div class="col-span-1 md:col-span-2 lg:col-span-1">
                <a href="#" class="flex items-center gap-2 mb-4">
                    <img src="public/icon/easylogo.png" alt="EasyFixx Logo" class="w-8 h-8 rounded-lg">
                    <span class="text-xl font-bold text-slate-800">Easy<span class="text-blue-600">Fixx</span></span>
                </a>
                <p class="text-slate-500 text-sm leading-relaxed mb-6">
                    แพลตฟอร์มจับคู่ช่างฝีมือดีกับผู้ใช้งาน มาตรฐานใหม่ของการซ่อมแซมบ้าน สะดวก รวดเร็ว ปลอดภัย
                </p>
            </div>
            
            <div>
                <h5 class="text-slate-900 font-bold mb-4">บริการ</h5>
                <ul class="space-y-2 text-sm text-slate-500">
                    <li><a href="public/book_service.php?type=fast" class="hover:text-blue-600 transition">บริการซ่อมด่วน</a></li>
                    <li><a href="public/book_service.php?type=project" class="hover:text-blue-600 transition">บริการงานโครงการ</a></li>
                    <li><a href="public/search_tech.php" class="hover:text-blue-600 transition">ค้นหาช่างใกล้ตัว</a></li>
                </ul>
            </div>

            <div>
                <h5 class="text-slate-900 font-bold mb-4">พาร์ทเนอร์</h5>
                <ul class="space-y-2 text-sm text-slate-500">
                    <li><a href="public/register/tech_register.php" onclick="return checkTechAccess(event)" class="hover:text-blue-600 transition">สมัครเป็นช่าง</a></li>
                    <li><a href="public/tech_login.php" onclick="return checkTechAccess(event)" class="hover:text-blue-600 transition">เข้าสู่ระบบช่าง</a></li>
                    <li><a href="public/help_center.php" class="hover:text-blue-600 transition">ศูนย์ช่วยเหลือ</a></li>
                </ul>
            </div>

            <div>
                <h5 class="text-slate-900 font-bold mb-4">ติดต่อเรา</h5>
                <ul class="space-y-3 text-sm text-slate-500">
                    <li class="flex items-start"><i class="fa-solid fa-location-dot mt-1 mr-2 text-blue-600"></i> ประจวบคีรีขันธ์ อ.หัวหิน 77110 , ไทย</li>
                    <li class="flex items-center"><i class="fa-solid fa-envelope mr-2 text-blue-600"></i> nextgendevelopment2026@gmail.com</li>
                </ul>
            </div>
        </div>
        
        <div class="max-w-7xl mx-auto px-4 pt-8 border-t border-slate-100 flex flex-col md:flex-row justify-between items-center text-xs text-slate-400">
            <p>&copy; 2026 EasyFixx. All rights reserved.</p>
            <div class="flex space-x-6 mt-4 md:mt-0">
                <a href="public/privacy.php" class="hover:text-slate-600 transition">Privacy</a>
                <a href="public/terms.php" class="hover:text-slate-600 transition">Terms</a>
            </div>
        </div>
    </footer>

    <script>
        // ==========================================
        // อนิเมชันแจ้งเตือนเมื่อเข้าสู่ระบบสำเร็จ
        // ==========================================
        <?php if ($show_login_success): ?>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });

        Toast.fire({
            icon: 'success',
            title: 'เข้าสู่ระบบสำเร็จ',
            text: 'ยินดีต้อนรับคุณ <?= htmlspecialchars($user_name) ?>'
        });
        <?php endif; ?>

        // --- 1. ตรวจสอบสิทธิ์สำหรับปุ่มช่าง (Tech Check) ---
        const currentUserRole = "<?= $user_role ?>"; 

        function checkTechAccess(event) {
            if (currentUserRole === 'user') {
                event.preventDefault();
                
                Swal.fire({
                    icon: 'warning',
                    title: 'ไม่สามารถเข้าใช้งานได้',
                    text: 'คุณเข้าสู่ระบบในฐานะ "ลูกค้า" กรุณาออกจากระบบก่อนเพื่อสมัครหรือเข้าใช้งานในส่วนของช่าง',
                    confirmButtonText: 'รับทราบ',
                    confirmButtonColor: '#3b82f6', 
                    showCancelButton: true,
                    cancelButtonText: 'ออกจากระบบทันที',
                    cancelButtonColor: '#ef4444'
                }).then((result) => {
                    if (result.dismiss === Swal.DismissReason.cancel) {
                        window.location.href = 'public/logout.php';
                    }
                });
                return false;
            }
            return true;
        }

        // --- 2. Navbar Scroll Logic ---
        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', () => {
            if (window.scrollY > 20) {
                navbar.classList.add('shadow-soft');
                navbar.classList.add('bg-white/95'); 
                navbar.classList.remove('h-20');
                navbar.classList.add('h-16');
            } else {
                navbar.classList.remove('shadow-soft');
                navbar.classList.remove('bg-white/95');
                navbar.classList.add('h-20');
                navbar.classList.remove('h-16');
            }
        });

        // --- 3. Mobile Menu Toggle ---
        const mobileBtn = document.getElementById('mobile-menu-btn');
        const mobileMenu = document.getElementById('mobile-menu');
        
        if(mobileBtn) {
            mobileBtn.addEventListener('click', (e) => {
                e.stopPropagation(); 
                mobileMenu.classList.toggle('hidden');
            });
        }

        document.addEventListener('click', (e) => {
            if (mobileMenu && !mobileMenu.contains(e.target) && !mobileBtn.contains(e.target)) {
                mobileMenu.classList.add('hidden');
            }
        });

        // --- 4. User Dropdown Logic ---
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