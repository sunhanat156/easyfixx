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
$user_role = $_SESSION['role'] ?? 'user';
$msg = "";
$msg_type = "";

// ดึงข้อมูลผู้ใช้จากฐานข้อมูล
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // กรณีที่ฐานข้อมูลใช้ fullname หรือแยก firstname/lastname
    $current_fname = $user['firstname'] ?? '';
    $current_lname = $user['lastname'] ?? '';
    if (empty($current_fname) && !empty($user['fullname'])) {
        $name_parts = explode(' ', $user['fullname'], 2);
        $current_fname = $name_parts[0] ?? '';
        $current_lname = $name_parts[1] ?? '';
    }
    
    $current_email = $user['email'] ?? '';
    $current_phone = $user['phone'] ?? '';
    
} catch(PDOException $e) {
    $msg = "ไม่สามารถดึงข้อมูลได้: " . $e->getMessage();
    $msg_type = "error";
}

// ==========================================
// จัดการการบันทึกข้อมูล (อัปเดตโปรไฟล์)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // อัปเดตข้อมูลส่วนตัว
    if (isset($_POST['update_profile'])) {
        $fname = trim($_POST['firstname']);
        $lname = trim($_POST['lastname']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);

        try {
            // เช็คว่าโครงสร้าง DB มี firstname หรือ fullname (รองรับทั้ง 2 แบบ)
            if (isset($user['firstname'])) {
                $sql = "UPDATE users SET firstname = ?, lastname = ?, email = ?, phone = ? WHERE id = ?";
                $params = [$fname, $lname, $email, $phone, $user_id];
                $_SESSION['fullname'] = $fname . ' ' . $lname;
            } else {
                $fullname = $fname . ' ' . $lname;
                $sql = "UPDATE users SET fullname = ?, email = ?, phone = ? WHERE id = ?";
                $params = [$fullname, $email, $phone, $user_id];
                $_SESSION['fullname'] = $fullname;
            }

            $stmt = $conn->prepare($sql);
            if ($stmt->execute($params)) {
                $msg = "อัปเดตข้อมูลส่วนตัวสำเร็จ";
                $msg_type = "success";
                
                // อัปเดตตัวแปรสำหรับแสดงผล
                $current_fname = $fname;
                $current_lname = $lname;
                $current_email = $email;
                $current_phone = $phone;
            }
        } catch(PDOException $e) {
            $msg = "เกิดข้อผิดพลาด: " . $e->getMessage();
            $msg_type = "error";
        }
    }
    
    // เปลี่ยนรหัสผ่าน
    if (isset($_POST['change_password'])) {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if ($new_password !== $confirm_password) {
            $msg = "รหัสผ่านใหม่และการยืนยันไม่ตรงกัน";
            $msg_type = "error";
        } elseif (strlen($new_password) < 6) {
            $msg = "รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 6 ตัวอักษร";
            $msg_type = "warning";
        } else {
            // ตรวจสอบรหัสผ่านเดิม
            if (password_verify($old_password, $user['password'])) {
                try {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    if ($stmt->execute([$hashed_password, $user_id])) {
                        $msg = "เปลี่ยนรหัสผ่านสำเร็จ!";
                        $msg_type = "success";
                    }
                } catch(PDOException $e) {
                    $msg = "เกิดข้อผิดพลาด: " . $e->getMessage();
                    $msg_type = "error";
                }
            } else {
                $msg = "รหัสผ่านเดิมไม่ถูกต้อง";
                $msg_type = "error";
            }
        }
    }
}

$user_name = $_SESSION['fullname'] ?? "ผู้ใช้งาน";
?>

<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าบัญชี | EasyFixx</title>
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
        .input-field:focus { box-shadow: 0 0 0 4px rgba(0, 51, 102, 0.1); border-color: #003366; }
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
                <a href="index.php" class="flex items-center justify-center w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 transition-all" title="กลับแผงควบคุม">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <a href="../index.php" class="flex items-center group">
                    <img src="icon/easylogo.png" alt="EasyFixx" class="h-10 w-auto mr-2 group-hover:scale-105 transition-transform">
                    <div class="flex flex-col">
                        <span class="text-2xl font-black text-primary leading-none tracking-tight">Easy<span class="text-secondary">Fixx</span></span>
                        <span class="text-[0.65rem] text-slate-500 font-bold uppercase tracking-widest">Profile Settings</span>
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
                        <a href="index.php" class="flex items-center px-4 py-3 text-sm text-slate-600 hover:bg-blue-50 hover:text-blue-700 rounded-xl transition group">
                            <span class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-400 flex items-center justify-center mr-3 group-hover:border-blue-200 group-hover:text-blue-600 transition">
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
                        <a href="profile.php" class="flex items-center px-4 py-3 text-sm text-primary bg-blue-50 rounded-xl transition group font-bold">
                            <span class="w-8 h-8 rounded-lg bg-white border border-blue-200 text-primary flex items-center justify-center mr-3 transition">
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

    <main class="flex-grow pt-28 pb-20 max-w-4xl mx-auto px-4 w-full">
        
        <div class="mb-8">
            <h1 class="text-3xl font-extrabold text-slate-800">ตั้งค่าบัญชี <span class="text-secondary">ผู้ใช้</span></h1>
            <p class="text-slate-500 mt-2 text-lg">จัดการข้อมูลส่วนตัวและรหัสผ่านของคุณ</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            
            <div class="md:col-span-1">
                <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-100 text-center relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-full h-24 bg-gradient-to-r from-primary to-blue-600"></div>
                    <div class="relative mt-8 mb-4">
                        <div class="w-24 h-24 mx-auto rounded-full bg-white p-1 shadow-md">
                            <div class="w-full h-full rounded-full bg-gradient-to-br from-primary to-blue-400 text-white flex items-center justify-center text-3xl font-bold">
                                <?= mb_substr($user_name, 0, 1) ?>
                            </div>
                        </div>
                    </div>
                    <h2 class="text-xl font-bold text-slate-800 mb-1"><?= htmlspecialchars($user_name) ?></h2>
                    <p class="text-sm text-slate-500 mb-4 uppercase tracking-wider font-bold">Customer</p>
                    
                    <div class="flex items-center justify-center gap-2 text-sm text-slate-600 bg-slate-50 py-2 rounded-xl border border-slate-100">
                        <i class="fa-solid fa-envelope text-slate-400"></i>
                        <span class="truncate max-w-[150px]"><?= htmlspecialchars($current_email ?: 'ไม่มีอีเมล') ?></span>
                    </div>
                </div>
            </div>

            <div class="md:col-span-2 space-y-6">
                
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-6 border-b border-slate-100 bg-slate-50 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-100 text-primary flex items-center justify-center text-lg shadow-sm">
                            <i class="fa-solid fa-address-card"></i>
                        </div>
                        <h2 class="font-bold text-slate-800 text-lg">ข้อมูลส่วนตัว</h2>
                    </div>
                    <div class="p-6">
                        <form method="POST">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-5">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">ชื่อจริง</label>
                                    <div class="relative">
                                        <i class="fa-solid fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                        <input type="text" name="firstname" value="<?= htmlspecialchars($current_fname) ?>" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl pl-11 pr-4 py-3 outline-none transition-all" required>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">นามสกุล</label>
                                    <div class="relative">
                                        <input type="text" name="lastname" value="<?= htmlspecialchars($current_lname) ?>" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl px-4 py-3 outline-none transition-all" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-5">
                                <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">อีเมล</label>
                                <div class="relative">
                                    <i class="fa-solid fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input type="email" name="email" value="<?= htmlspecialchars($current_email) ?>" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl pl-11 pr-4 py-3 outline-none transition-all" required>
                                </div>
                            </div>

                            <div class="mb-6">
                                <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">เบอร์โทรศัพท์</label>
                                <div class="relative">
                                    <i class="fa-solid fa-phone absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input type="tel" name="phone" value="<?= htmlspecialchars($current_phone) ?>" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl pl-11 pr-4 py-3 outline-none transition-all" required>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" name="update_profile" class="bg-primary text-white px-8 py-3 rounded-xl font-bold shadow-md hover:bg-blue-800 hover:-translate-y-0.5 transition-all flex items-center">
                                    <i class="fa-solid fa-floppy-disk mr-2"></i> บันทึกข้อมูล
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="p-6 border-b border-slate-100 bg-slate-50 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-orange-100 text-secondary flex items-center justify-center text-lg shadow-sm">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <h2 class="font-bold text-slate-800 text-lg">เปลี่ยนรหัสผ่าน</h2>
                    </div>
                    <div class="p-6">
                        <form method="POST">
                            <div class="mb-5">
                                <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">รหัสผ่านเดิม</label>
                                <div class="relative">
                                    <i class="fa-solid fa-key absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    <input type="password" name="old_password" placeholder="••••••••" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl pl-11 pr-4 py-3 outline-none transition-all" required>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">รหัสผ่านใหม่</label>
                                    <div class="relative">
                                        <i class="fa-solid fa-shield-halved absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                        <input type="password" name="new_password" placeholder="••••••••" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl pl-11 pr-4 py-3 outline-none transition-all" required minlength="6">
                                    </div>
                                    <p class="text-xs text-slate-400 mt-1.5 ml-1">ความยาวอย่างน้อย 6 ตัวอักษร</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2 ml-1">ยืนยันรหัสผ่านใหม่</label>
                                    <div class="relative">
                                        <i class="fa-solid fa-shield-check absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                        <input type="password" name="confirm_password" placeholder="••••••••" class="input-field w-full bg-slate-50 border border-slate-200 text-slate-700 rounded-xl pl-11 pr-4 py-3 outline-none transition-all" required minlength="6">
                                    </div>
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button type="submit" name="change_password" class="bg-slate-800 text-white px-8 py-3 rounded-xl font-bold shadow-md hover:bg-slate-700 hover:-translate-y-0.5 transition-all flex items-center">
                                    <i class="fa-solid fa-key mr-2"></i> เปลี่ยนรหัสผ่าน
                                </button>
                            </div>
                        </form>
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

    <?php if($msg): ?>
    <script>
        Swal.fire({
            icon: '<?=$msg_type?>',
            title: '<?= $msg_type == "success" ? "สำเร็จ" : "แจ้งเตือน" ?>',
            text: '<?=$msg?>',
            confirmButtonColor: '#003366',
            confirmButtonText: 'ตกลง',
            customClass: { popup: 'rounded-3xl' }
        });
    </script>
    <?php endif; ?>
    
</body>
</html>