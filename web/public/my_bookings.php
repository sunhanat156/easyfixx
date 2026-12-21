<?php
session_start();
require_once '../config/db.php';

// ตรวจสอบการล็อกอิน
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    $_SESSION['error'] = "กรุณาเข้าสู่ระบบก่อนใช้งาน";
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['fullname'] ?? "ผู้ใช้งาน";
$user_role = $_SESSION['role'] ?? 'user';
$msg = "";
$msg_type = "";

// ==========================================
// จัดการ Actions (ยกเลิกงาน / ชำระเงิน)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // แก้ไข: ส่วนการยกเลิกงาน
    if (isset($_POST['cancel_booking'])) {
        $b_id = $_POST['booking_id'];
        try {
            // แก้ไขเงื่อนไข: ให้ยกเลิกได้ทั้ง 'pending' (รอช่าง) และ 'accepted' (ช่างรับแล้วแต่ยังไม่เริ่มงาน)
            $stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ? AND (status = 'pending' OR status = 'accepted')");
            if ($stmt->execute([$b_id, $user_id])) {
                if ($stmt->rowCount() > 0) {
                    $msg = "ยกเลิกรายการแจ้งซ่อมสำเร็จ";
                    $msg_type = "success";
                } else {
                    $msg = "ไม่สามารถยกเลิกได้ เนื่องจากสถานะงานเปลี่ยนไปแล้ว";
                    $msg_type = "error";
                }
            }
        } catch(PDOException $e) {
            $msg = "เกิดข้อผิดพลาด: " . $e->getMessage();
            $msg_type = "error";
        }
    }
    
    if (isset($_POST['pay_booking'])) {
        $b_id = $_POST['booking_id'];
        try {
            $stmt = $conn->prepare("UPDATE bookings SET status = 'completed' WHERE id = ? AND user_id = ? AND status = 'pending_payment'");
            if ($stmt->execute([$b_id, $user_id])) {
                $msg = "ชำระเงินสำเร็จ ขอบคุณที่ใช้บริการ EasyFixx!";
                $msg_type = "success";
            }
        } catch(PDOException $e) {
            $msg = "เกิดข้อผิดพลาด: " . $e->getMessage();
            $msg_type = "error";
        }
    }
}

// ==========================================
// ดึงข้อมูลประวัติการแจ้งซ่อมทั้งหมด
// ==========================================
try {
    $sql = "SELECT b.*, c.name as category_name, c.icon as cat_icon, 
            t.firstname as tech_fname, t.lastname as tech_lname, t.phone as tech_phone, t.shop_name 
            FROM bookings b 
            LEFT JOIN categories c ON b.category_id = c.id 
            LEFT JOIN technicians t ON b.technician_id = t.id 
            WHERE b.user_id = ? 
            ORDER BY b.created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $bookings = [];
    $msg = "ไม่สามารถดึงข้อมูลได้: " . $e->getMessage();
    $msg_type = "error";
}

function getStatusDisplay($status) {
    switch($status) {
        case 'pending': return ['text' => 'รอช่างรับงาน', 'bg' => 'bg-yellow-100', 'text_color' => 'text-yellow-700', 'border' => 'border-yellow-200', 'icon' => 'fa-clock'];
        case 'accepted': return ['text' => 'ช่างรับงานแล้ว', 'bg' => 'bg-blue-100', 'text_color' => 'text-blue-700', 'border' => 'border-blue-200', 'icon' => 'fa-user-check'];
        case 'working': return ['text' => 'กำลังดำเนินการ', 'bg' => 'bg-indigo-100', 'text_color' => 'text-indigo-700', 'border' => 'border-indigo-200', 'icon' => 'fa-tools'];
        case 'pending_payment': return ['text' => 'รอชำระเงิน', 'bg' => 'bg-purple-100', 'text_color' => 'text-purple-700', 'border' => 'border-purple-200', 'icon' => 'fa-file-invoice-dollar'];
        case 'completed': return ['text' => 'เสร็จสิ้น', 'bg' => 'bg-green-100', 'text_color' => 'text-green-700', 'border' => 'border-green-200', 'icon' => 'fa-check-circle'];
        case 'cancelled': return ['text' => 'ยกเลิก', 'bg' => 'bg-red-100', 'text_color' => 'text-red-700', 'border' => 'border-red-200', 'icon' => 'fa-xmark-circle'];
        default: return ['text' => 'ไม่ทราบสถานะ', 'bg' => 'bg-slate-100', 'text_color' => 'text-slate-700', 'border' => 'border-slate-200', 'icon' => 'fa-circle-question'];
    }
}
?>

<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติและสถานะงาน | EasyFixx</title>
    <link rel="icon" type="image/png" href="icon/easylogo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@200;300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Kanit', 'sans-serif'] },
                    colors: { primary: '#003366', secondary: '#FF8C00' }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f8faff; background-image: radial-gradient(#e5e7eb 1px, transparent 1px); background-size: 20px 20px; }
        .glass-nav { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(255, 255, 255, 0.5); }
    </style>
</head>
<body class="antialiased text-slate-700 flex flex-col min-h-screen">

    <nav class="glass-nav fixed w-full z-50 h-20 flex items-center shadow-sm">
        <div class="max-w-7xl mx-auto px-4 w-full flex justify-between items-center">
            <div class="flex items-center gap-4">
                <a href="index.php" class="flex items-center justify-center w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 transition-all">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <a href="../index.php" class="flex items-center group">
                    <img src="icon/easylogo.png" alt="EasyFixx" class="h-10 w-auto mr-2 group-hover:scale-105 transition-transform">
                    <div class="flex flex-col">
                        <span class="text-2xl font-black text-primary leading-none tracking-tight">Easy<span class="text-secondary">Fixx</span></span>
                        <span class="text-[0.65rem] text-slate-500 font-bold uppercase tracking-widest">My Bookings</span>
                    </div>
                </a>
            </div>
            <div class="relative">
                <button id="user-menu-button" class="flex items-center gap-3 p-1.5 pr-3 rounded-full hover:bg-slate-100 transition-colors border border-transparent hover:border-slate-200">
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary to-blue-500 text-white flex items-center justify-center font-bold shadow-md ring-2 ring-white">
                        <?= mb_substr($user_name, 0, 1) ?>
                    </div>
                    <div class="text-left hidden md:block leading-tight">
                        <span class="block text-sm font-bold text-slate-700"><?= htmlspecialchars($user_name) ?></span>
                        <span class="block text-[10px] text-slate-500 uppercase"><?= ucfirst($user_role) ?></span>
                    </div>
                    <i class="fa-solid fa-chevron-down text-xs text-slate-400" id="user-menu-icon"></i>
                </button>
                <div id="user-menu-dropdown" class="absolute right-0 mt-3 w-60 bg-white rounded-2xl shadow-xl border border-slate-100 hidden z-50">
                    <div class="p-2">
                        <a href="index.php" class="flex items-center px-4 py-3 text-sm hover:bg-blue-50 rounded-xl"><i class="fa-solid fa-gauge mr-3"></i> แผงควบคุม</a>
                        <a href="profile.php" class="flex items-center px-4 py-3 text-sm hover:bg-blue-50 rounded-xl"><i class="fa-solid fa-user-gear mr-3"></i> ตั้งค่าบัญชี</a>
                    </div>
                    <div class="border-t border-slate-100 p-2">
                        <a href="logout.php" class="flex items-center px-4 py-3 text-sm text-red-500 hover:bg-red-50 rounded-xl"><i class="fa-solid fa-right-from-bracket mr-3"></i> ออกจากระบบ</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow pt-28 pb-20 max-w-5xl mx-auto px-4 w-full">
        <div class="flex flex-col md:flex-row justify-between items-end mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-800">ประวัติและสถานะงาน <span class="text-secondary">ทั้งหมด</span></h1>
                <p class="text-slate-500 mt-2 text-lg">ติดตามและจัดการรายการแจ้งซ่อมของคุณ</p>
            </div>
            <a href="book_service.php" class="flex items-center gap-2 bg-primary text-white px-5 py-2.5 rounded-xl font-bold shadow-md hover:bg-blue-800 transition-all">
                <i class="fa-solid fa-plus"></i> แจ้งงานซ่อมใหม่
            </a>
        </div>

        <?php if (count($bookings) > 0): ?>
            <div class="space-y-6">
                <?php foreach ($bookings as $booking): 
                    $statusData = getStatusDisplay($booking['status']);
                    $date = date('d/m/Y', strtotime($booking['booking_date']));
                    $time = date('H:i', strtotime($booking['booking_date']));
                    $cat_icon = $booking['cat_icon'] ?? 'fa-solid fa-screwdriver-wrench';
                    $tech_fullname = !empty($booking['tech_fname']) ? htmlspecialchars($booking['tech_fname'] . ' ' . $booking['tech_lname']) : 'รอการจัดสรรช่าง';
                ?>
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-md transition-shadow">
                    <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex flex-wrap justify-between items-center gap-3">
                        <div class="flex items-center gap-3">
                            <span class="text-slate-500 font-bold text-sm">#JOB-<?= sprintf("%05d", $booking['id']) ?></span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border <?= $statusData['bg'] ?> <?= $statusData['text_color'] ?> <?= $statusData['border'] ?>">
                                <i class="fa-solid <?= $statusData['icon'] ?> mr-1.5"></i> <?= $statusData['text'] ?>
                            </span>
                        </div>
                        <div class="text-sm font-medium text-slate-500"><i class="fa-regular fa-calendar-check mr-2 text-primary"></i> <?= $date ?> เวลา <?= $time ?> น.</div>
                    </div>

                    <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="md:col-span-2 flex gap-5">
                            <div class="w-16 h-16 rounded-2xl bg-slate-100 border border-slate-200 text-slate-500 flex items-center justify-center text-3xl shrink-0">
                                <i class="<?= $cat_icon ?>"></i>
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-800 text-xl mb-1"><?= htmlspecialchars($booking['category_name'] ?? 'งานซ่อมทั่วไป') ?></h3>
                                <p class="text-slate-600 mb-3 text-sm whitespace-pre-line"><?= htmlspecialchars($booking['description']) ?></p>
                                <div class="text-sm text-slate-500 flex items-start gap-2 bg-slate-50 p-3 rounded-xl border border-slate-100 inline-block">
                                    <i class="fa-solid fa-location-dot mt-1 text-red-500"></i>
                                    <span><?= htmlspecialchars($booking['address']) ?> (จ. <?= htmlspecialchars($booking['province']) ?>)</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col justify-between border-t md:border-t-0 md:border-l border-slate-100 pt-4 md:pt-0 md:pl-6">
                            <div>
                                <p class="text-xs text-slate-400 font-bold uppercase mb-2">ข้อมูลช่าง</p>
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-lg"><i class="fa-solid fa-helmet-safety"></i></div>
                                    <div>
                                        <p class="font-bold text-slate-700 text-sm"><?= $tech_fullname ?></p>
                                        <?php if (!empty($booking['tech_phone'])): ?>
                                            <a href="tel:<?= htmlspecialchars($booking['tech_phone']) ?>" class="text-xs font-bold text-primary flex items-center mt-0.5"><i class="fa-solid fa-phone mr-1"></i> <?= htmlspecialchars($booking['tech_phone']) ?></a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-col gap-2">
                                <?php if ($booking['status'] === 'pending' || $booking['status'] === 'accepted'): ?>
                                    <button type="button" onclick="confirmCancel(<?= $booking['id'] ?>)" class="w-full py-2 bg-white border border-red-200 text-red-500 rounded-lg text-sm font-bold hover:bg-red-50 transition-colors">
                                        ยกเลิกงานนี้
                                    </button>
                                <?php elseif ($booking['status'] === 'pending_payment'): ?>
                                    <button type="button" onclick="confirmPayment(<?= $booking['id'] ?>)" class="w-full py-2.5 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-lg text-sm font-bold shadow-md hover:-translate-y-0.5 transition-all">
                                        <i class="fa-solid fa-credit-card mr-1"></i> ชำระเงินค่าบริการ
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="flex flex-col items-center justify-center py-20 bg-white rounded-3xl border border-slate-200 text-center px-4">
                <div class="w-24 h-24 bg-slate-100 rounded-full flex items-center justify-center text-slate-300 text-4xl mb-6"><i class="fa-solid fa-box-open"></i></div>
                <h2 class="text-2xl font-bold text-slate-700 mb-2">ยังไม่มีประวัติการเรียกช่าง</h2>
                <a href="book_service.php" class="bg-primary text-white px-8 py-3 rounded-xl font-bold hover:bg-blue-800 transition">แจ้งงานซ่อมใบแรก</a>
            </div>
        <?php endif; ?>
    </main>

    <form id="actionForm" method="POST" class="hidden">
        <input type="hidden" name="booking_id" id="form_booking_id" value="">
        <input type="hidden" name="" id="form_action_type" value="1">
    </form>

    <script>
        // Dropdown Logic
        const userBtn = document.getElementById('user-menu-button');
        const userDropdown = document.getElementById('user-menu-dropdown');
        if(userBtn) {
            userBtn.addEventListener('click', (e) => { e.stopPropagation(); userDropdown.classList.toggle('hidden'); });
            document.addEventListener('click', () => userDropdown.classList.add('hidden'));
        }

        // Confirm Cancel Logic
        function confirmCancel(bookingId) {
            Swal.fire({
                title: 'ยืนยันการยกเลิก?',
                text: "หากช่างรับงานแล้ว การยกเลิกอาจมีผลต่อคะแนนผู้ใช้ของคุณ คุณแน่ใจหรือไม่?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, ยกเลิกเลย',
                cancelButtonText: 'ปิด',
                customClass: { popup: 'rounded-3xl' }
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.getElementById('actionForm');
                    document.getElementById('form_booking_id').value = bookingId;
                    document.getElementById('form_action_type').name = 'cancel_booking';
                    form.submit();
                }
            });
        }

        function confirmPayment(bookingId) {
            Swal.fire({
                title: 'ชำระเงินค่าบริการ',
                text: "ยืนยันการชำระเงินเพื่อเสร็จสิ้นขั้นตอน",
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#8b5cf6',
                confirmButtonText: 'ยืนยันชำระเงิน',
                cancelButtonText: 'ยกเลิก',
                customClass: { popup: 'rounded-3xl' }
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.getElementById('actionForm');
                    document.getElementById('form_booking_id').value = bookingId;
                    document.getElementById('form_action_type').name = 'pay_booking';
                    form.submit();
                }
            });
        }
    </script>

    <?php if($msg): ?>
    <script>
        Swal.fire({
            icon: '<?=$msg_type?>',
            title: '<?= $msg_type == "success" ? "สำเร็จ" : "แจ้งเตือน" ?>',
            text: '<?=$msg?>',
            confirmButtonColor: '#003366',
            customClass: { popup: 'rounded-3xl' }
        });
    </script>
    <?php endif; ?>
</body>
</html>