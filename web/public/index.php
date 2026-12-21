<?php
session_start();
require_once '../config/db.php';

// ตรวจสอบการล็อกอินและสิทธิ์
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    $_SESSION['error'] = "กรุณาเข้าสู่ระบบก่อนใช้งาน";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['fullname'] ?? "ผู้ใช้งาน";
$user_role = $_SESSION['role'] ?? 'user';

// ดึงสถิติการเรียกช่างของ User คนนี้
$stats = [
    'total' => 0,
    'active' => 0,
    'completed' => 0
];

try {
    // จำนวนงานทั้งหมด
    $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $stats['total'] = $stmt->fetchColumn();

    // จำนวนงานที่กำลังดำเนินการ (สถานะไม่ใช่ completed และ cancelled)
    $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status NOT IN ('completed', 'cancelled')");
    $stmt->execute([$user_id]);
    $stats['active'] = $stmt->fetchColumn();

    // จำนวนงานที่เสร็จสิ้น
    $stmt = $conn->prepare("SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status = 'completed'");
    $stmt->execute([$user_id]);
    $stats['completed'] = $stmt->fetchColumn();

    // ดึงข้อมูลงานล่าสุด 5 รายการ
    $stmt_recent = $conn->prepare("
        SELECT b.*, c.name as category_name, c.icon as cat_icon 
        FROM bookings b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE b.user_id = ? 
        ORDER BY b.created_at DESC LIMIT 5
    ");
    $stmt_recent->execute([$user_id]);
    $recent_bookings = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    // จัดการ Error เงียบๆ
    $recent_bookings = [];
}

// ฟังก์ชันแปลงสถานะเป็นข้อความและสี
function getStatusDisplay($status) {
    switch($status) {
        case 'pending': return ['text' => 'รอช่างรับงาน', 'color' => 'bg-yellow-100 text-yellow-700 border-yellow-200', 'icon' => 'fa-clock'];
        case 'accepted': return ['text' => 'ช่างรับงานแล้ว', 'color' => 'bg-blue-100 text-blue-700 border-blue-200', 'icon' => 'fa-user-check'];
        case 'working': return ['text' => 'กำลังซ่อม', 'color' => 'bg-indigo-100 text-indigo-700 border-indigo-200', 'icon' => 'fa-tools'];
        case 'pending_payment': return ['text' => 'รอชำระเงิน', 'color' => 'bg-purple-100 text-purple-700 border-purple-200', 'icon' => 'fa-file-invoice-dollar'];
        case 'completed': return ['text' => 'เสร็จสิ้น', 'color' => 'bg-green-100 text-green-700 border-green-200', 'icon' => 'fa-check-circle'];
        case 'cancelled': return ['text' => 'ยกเลิก', 'color' => 'bg-red-100 text-red-700 border-red-200', 'icon' => 'fa-xmark-circle'];
        default: return ['text' => 'ไม่ทราบสถานะ', 'color' => 'bg-slate-100 text-slate-700 border-slate-200', 'icon' => 'fa-circle-question'];
    }
}
?>

<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แผงควบคุม | EasyFixx</title>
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
                        primary: '#003366',
                        secondary: '#FF8C00',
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
        .dropdown-enter { animation: dropIn 0.2s cubic-bezier(0.165, 0.84, 0.44, 1) forwards; }
        @keyframes dropIn {
            from { opacity: 0; transform: translateY(10px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .hover-lift { transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .hover-lift:hover { transform: translateY(-3px); box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1); }
    </style>
</head>
<body class="antialiased text-slate-700 flex flex-col min-h-screen">

    <nav class="glass-nav fixed w-full z-50 h-20 flex items-center shadow-sm">
        <div class="max-w-7xl mx-auto px-4 w-full flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="../index.php" class="flex items-center group">
                    <img src="icon/easylogo.png" alt="EasyFixx" class="h-10 w-auto mr-2 group-hover:scale-105 transition-transform">
                    <div class="flex flex-col">
                        <span class="text-2xl font-black text-primary leading-none tracking-tight">Easy<span class="text-secondary">Fixx</span></span>
                        <span class="text-[0.65rem] text-slate-500 font-bold uppercase tracking-widest">Dashboard</span>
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
                        <a href="index.php" class="flex items-center px-4 py-3 text-sm text-blue-700 bg-blue-50 rounded-xl transition group font-bold">
                            <span class="w-8 h-8 rounded-lg bg-white border border-blue-200 text-blue-600 flex items-center justify-center mr-3 transition">
                                <i class="fa-solid fa-gauge"></i>
                            </span>
                            แผงควบคุม
                        </a>
                        <a href="my_bookings.php" class="flex items-center px-4 py-3 text-sm text-slate-600 hover:bg-orange-50 hover:text-orange-600 rounded-xl transition group">
                            <span class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-400 flex items-center justify-center mr-3 group-hover:border-orange-200 group-hover:text-orange-500 transition">
                                <i class="fa-solid fa-clipboard-list"></i>
                            </span>
                            ประวัติและสถานะงาน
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

    <main class="flex-grow pt-28 pb-20 max-w-7xl mx-auto px-4 w-full">
        
        <div class="mb-8">
            <h1 class="text-3xl font-extrabold text-slate-800">ยินดีต้อนรับ, <span class="text-primary"><?= htmlspecialchars($user_name) ?></span> 👋</h1>
            <p class="text-slate-500 mt-2 text-lg">จัดการงานซ่อมและติดตามสถานะช่างของคุณได้ที่นี่</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center hover-lift">
                <div class="w-14 h-14 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-2xl mr-4">
                    <i class="fa-solid fa-clipboard-list"></i>
                </div>
                <div>
                    <p class="text-slate-500 text-sm font-medium">รายการแจ้งซ่อมทั้งหมด</p>
                    <p class="text-2xl font-bold text-slate-800"><?= $stats['total'] ?> <span class="text-sm font-normal text-slate-400">งาน</span></p>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center hover-lift">
                <div class="w-14 h-14 rounded-full bg-orange-50 text-secondary flex items-center justify-center text-2xl mr-4">
                    <i class="fa-solid fa-person-digging"></i>
                </div>
                <div>
                    <p class="text-slate-500 text-sm font-medium">กำลังดำเนินการ</p>
                    <p class="text-2xl font-bold text-slate-800"><?= $stats['active'] ?> <span class="text-sm font-normal text-slate-400">งาน</span></p>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center hover-lift">
                <div class="w-14 h-14 rounded-full bg-green-50 text-green-500 flex items-center justify-center text-2xl mr-4">
                    <i class="fa-solid fa-check-double"></i>
                </div>
                <div>
                    <p class="text-slate-500 text-sm font-medium">เสร็จสิ้นแล้ว</p>
                    <p class="text-2xl font-bold text-slate-800"><?= $stats['completed'] ?> <span class="text-sm font-normal text-slate-400">งาน</span></p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-5 border-b border-slate-100 bg-slate-50/50">
                        <h2 class="font-bold text-slate-800 text-lg"><i class="fa-solid fa-bolt text-secondary mr-2"></i> เมนูลัด (Quick Actions)</h2>
                    </div>
                    <div class="p-3 space-y-2">
                        <a href="book_service.php" class="flex items-center p-3 rounded-xl hover:bg-blue-50 transition group">
                            <div class="w-10 h-10 rounded-lg bg-blue-100 text-primary flex items-center justify-center mr-4 group-hover:scale-110 transition-transform">
                                <i class="fa-solid fa-plus"></i>
                            </div>
                            <div>
                                <p class="font-bold text-slate-700 group-hover:text-primary transition">แจ้งงานซ่อมใหม่</p>
                                <p class="text-xs text-slate-500">เรียกช่างด่วน หรือ โปรเจกต์ใหญ่</p>
                            </div>
                        </a>
                        <a href="search_tech.php" class="flex items-center p-3 rounded-xl hover:bg-orange-50 transition group">
                            <div class="w-10 h-10 rounded-lg bg-orange-100 text-secondary flex items-center justify-center mr-4 group-hover:scale-110 transition-transform">
                                <i class="fa-solid fa-search"></i>
                            </div>
                            <div>
                                <p class="font-bold text-slate-700 group-hover:text-secondary transition">ค้นหาช่างใกล้บ้าน</p>
                                <p class="text-xs text-slate-500">เลือกดูโปรไฟล์และรีวิวของช่าง</p>
                            </div>
                        </a>
                        <a href="my_bookings.php" class="flex items-center p-3 rounded-xl hover:bg-slate-100 transition group">
                            <div class="w-10 h-10 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 flex items-center justify-center mr-4 group-hover:scale-110 transition-transform">
                                <i class="fa-solid fa-clipboard-list"></i>
                            </div>
                            <div>
                                <p class="font-bold text-slate-700">ดูประวัติทั้งหมด</p>
                                <p class="text-xs text-slate-500">ติดตามสถานะงานย้อนหลัง</p>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-primary to-blue-800 rounded-2xl shadow-lg p-6 text-white relative overflow-hidden">
                    <i class="fa-solid fa-headset absolute -bottom-4 -right-4 text-8xl text-white/10"></i>
                    <h3 class="font-bold text-xl mb-2 relative z-10">ต้องการความช่วยเหลือ?</h3>
                    <p class="text-blue-100 text-sm mb-4 relative z-10">หากมีข้อสงสัย หรือพบปัญหาการใช้งาน ติดต่อทีมงานได้ตลอด 24 ชม.</p>
                    <a href="help_center.php" class="inline-block bg-white text-primary font-bold px-4 py-2 rounded-lg text-sm hover:bg-blue-50 transition relative z-10 shadow-md">
                        ศูนย์ช่วยเหลือ
                    </a>
                </div>
            </div>

            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 h-full flex flex-col">
                    <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                        <h2 class="font-bold text-slate-800 text-lg"><i class="fa-solid fa-clock-rotate-left text-primary mr-2"></i> รายการแจ้งซ่อมล่าสุด</h2>
                        <a href="my_bookings.php" class="text-sm font-bold text-blue-600 hover:text-blue-800 hover:underline">ดูทั้งหมด</a>
                    </div>
                    
                    <div class="p-0 flex-grow">
                        <?php if (count($recent_bookings) > 0): ?>
                            <ul class="divide-y divide-slate-100">
                                <?php foreach ($recent_bookings as $booking): 
                                    $statusData = getStatusDisplay($booking['status']);
                                    $date = date('d/m/Y H:i', strtotime($booking['booking_date']));
                                    $cat_icon = $booking['cat_icon'] ?? 'fa-solid fa-screwdriver-wrench';
                                ?>
                                <li class="p-6 hover:bg-slate-50 transition-colors">
                                    <div class="flex flex-col sm:flex-row justify-between gap-4">
                                        <div class="flex gap-4">
                                            <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-200 text-slate-500 flex items-center justify-center text-xl shrink-0 shadow-sm">
                                                <i class="<?= $cat_icon ?>"></i>
                                            </div>
                                            <div>
                                                <h3 class="font-bold text-slate-800 text-lg leading-tight mb-1">
                                                    <?= htmlspecialchars($booking['category_name'] ?? 'งานซ่อมทั่วไป') ?>
                                                    <span class="text-xs font-normal text-slate-400 ml-2">#JOB-<?= sprintf("%05d", $booking['id']) ?></span>
                                                </h3>
                                                <p class="text-sm text-slate-500 line-clamp-1 mb-2"><?= htmlspecialchars($booking['description']) ?></p>
                                                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 font-medium">
                                                    <span class="flex items-center"><i class="fa-regular fa-calendar mr-1.5 text-slate-400"></i> <?= $date ?> น.</span>
                                                    <span class="flex items-center"><i class="fa-solid fa-map-pin mr-1.5 text-slate-400"></i> <?= htmlspecialchars($booking['province']) ?></span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex flex-col items-start sm:items-end justify-between shrink-0">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border <?= $statusData['color'] ?>">
                                                <i class="fa-solid <?= $statusData['icon'] ?> mr-1.5"></i> <?= $statusData['text'] ?>
                                            </span>
                                            <a href="my_bookings.php?id=<?= $booking['id'] ?>" class="text-sm font-bold text-primary hover:text-blue-600 hover:underline mt-3 sm:mt-0">
                                                ดูรายละเอียด <i class="fa-solid fa-chevron-right text-xs ml-1"></i>
                                            </a>
                                        </div>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="flex flex-col items-center justify-center h-64 text-center px-4">
                                <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center text-slate-300 text-3xl mb-4">
                                    <i class="fa-solid fa-clipboard"></i>
                                </div>
                                <h3 class="text-lg font-bold text-slate-700 mb-1">ยังไม่มีประวัติการแจ้งซ่อม</h3>
                                <p class="text-slate-500 text-sm mb-6">คุณสามารถเรียกช่างเพื่อเริ่มต้นใช้งานระบบได้ทันที</p>
                                <a href="book_service.php" class="bg-primary text-white px-6 py-2.5 rounded-xl font-bold hover:bg-blue-800 transition shadow-md shadow-blue-200/50">
                                    <i class="fa-solid fa-plus mr-2"></i> สร้างรายการแจ้งซ่อม
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <footer class="bg-white py-6 border-t border-slate-200 mt-auto">
        <div class="max-w-7xl mx-auto px-4 text-center text-sm text-slate-500 flex flex-col md:flex-row justify-between items-center">
            <p>&copy; 2026 EasyFixx. All rights reserved.</p>
            <div class="flex space-x-4 mt-2 md:mt-0">
                <a href="privacy.php" class="hover:text-slate-800 transition">Privacy</a>
                <a href="terms.php" class="hover:text-slate-800 transition">Terms</a>
            </div>
        </div>
    </footer>

    <script>
        // Script สำหรับเปิดปิด Dropdown ของ User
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