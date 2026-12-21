<?php
session_start();
// ตรวจสอบสถานะล็อกอินเพื่อแสดง Navbar
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['fullname'] : "";
$user_role = $is_logged_in ? ($_SESSION['role'] ?? 'user') : "";

// ลิงก์ Dashboard
$dashboard_link = "#";
if ($user_role == 'user') $dashboard_link = "index.php"; 
elseif ($user_role == 'tech') $dashboard_link = "../chang/index.php"; 
elseif ($user_role == 'admin') $dashboard_link = "../admin/adminpanel.php"; 
?>
<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>นโยบายความเป็นส่วนตัว - EasyFixx</title>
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
                        primary: '#0f172a',
                        accent: '#3b82f6',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-700 font-sans flex flex-col min-h-screen">

    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <a href="../index.php" class="flex items-center gap-2 group">
                    <img src="icon/easylogo.png" alt="Logo" class="w-8 h-8 rounded-lg">
                    <span class="text-xl font-bold text-slate-800">Easy<span class="text-blue-600">Fixx</span></span>
                </a>
                <div class="flex items-center gap-4">
                    <a href="../index.php" class="text-sm font-medium text-slate-600 hover:text-blue-600">กลับหน้าหลัก</a>
                    <?php if(!$is_logged_in): ?>
                        <a href="login.php" class="bg-blue-600 text-white px-4 py-2 rounded-full text-sm font-bold hover:bg-blue-700 transition">เข้าสู่ระบบ</a>
                    <?php else: ?>
                        <a href="<?= $dashboard_link ?>" class="bg-slate-100 text-slate-700 px-4 py-2 rounded-full text-sm font-bold hover:bg-slate-200 transition">Dashboard</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow w-full py-12 px-4">
        <div class="max-w-4xl mx-auto bg-white p-8 md:p-12 rounded-2xl shadow-sm border border-slate-100">
            
            <div class="text-center mb-10">
                <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 text-2xl mx-auto mb-4">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h1 class="text-3xl md:text-4xl font-bold text-slate-800 mb-2">นโยบายความเป็นส่วนตัว</h1>
                <p class="text-slate-500">อัปเดตล่าสุด: 8 มีนาคม 2026</p>
            </div>

            <div class="prose prose-slate max-w-none text-slate-600 leading-relaxed space-y-6">
                
                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3">1. บทนำ</h2>
                    <p>
                        EasyFixx ("เรา") ให้ความสำคัญกับความเป็นส่วนตัวของคุณ นโยบายนี้อธิบายถึงวิธีการที่เราเก็บรวบรวม ใช้ เปิดเผย และปกป้องข้อมูลส่วนบุคคลของคุณเมื่อคุณเข้าใช้งานเว็บไซต์หรือแอปพลิเคชันของเรา การเข้าใช้งานบริการของเราถือว่าคุณยอมรับข้อกำหนดในนโยบายนี้
                    </p>
                </section>

                <hr class="border-slate-100">

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3">2. ข้อมูลที่เราเก็บรวบรวม</h2>
                    <p class="mb-2">เราอาจเก็บรวบรวมข้อมูลต่อไปนี้:</p>
                    <ul class="list-disc pl-5 space-y-1">
                        <li><strong>ข้อมูลระบุตัวตน:</strong> ชื่อ, นามสกุล, วันเกิด, รูปถ่ายโปรไฟล์</li>
                        <li><strong>ข้อมูลการติดต่อ:</strong> ที่อยู่, เบอร์โทรศัพท์, อีเมล, ID LINE</li>
                        <li><strong>ข้อมูลการใช้งาน:</strong> ประวัติการจ้างงาน, รายละเอียดการซ่อม, ตำแหน่งที่ตั้ง (Location) เพื่อหาช่างใกล้คุณ</li>
                        <li><strong>ข้อมูลทางเทคนิค:</strong> IP Address, ประเภทอุปกรณ์, คุกกี้ (Cookies)</li>
                    </ul>
                </section>

                <hr class="border-slate-100">

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3">3. การใช้ข้อมูลของคุณ</h2>
                    <p class="mb-2">เราใช้ข้อมูลของคุณเพื่อวัตถุประสงค์ดังนี้:</p>
                    <ul class="list-disc pl-5 space-y-1">
                        <li>เพื่อยืนยันตัวตนและสร้างบัญชีผู้ใช้งาน</li>
                        <li>เพื่อจับคู่ (Match) งานซ่อมกับช่างที่เหมาะสมในพื้นที่ของคุณ</li>
                        <li>เพื่อติดต่อสื่อสาร แจ้งสถานะงาน และให้บริการลูกค้า</li>
                        <li>เพื่อปรับปรุงและพัฒนาบริการให้ดียิ่งขึ้น</li>
                        <li>เพื่อป้องกันการฉ้อโกงและรักษาความปลอดภัยของระบบ</li>
                    </ul>
                </section>

                <hr class="border-slate-100">

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3">4. การเปิดเผยข้อมูล</h2>
                    <p>
                        เราจะไม่ขายหรือให้เช่าข้อมูลส่วนบุคคลของคุณแก่บุคคลที่สาม อย่างไรก็ตาม เราอาจเปิดเผยข้อมูลบางส่วนแก่ <strong>"ช่างผู้ให้บริการ"</strong> เฉพาะเท่าที่จำเป็นต่อการปฏิบัติงาน (เช่น เบอร์โทรและที่หน้างาน) หรือเมื่อได้รับหมายศาลหรือคำสั่งจากหน่วยงานราชการตามกฎหมาย
                    </p>
                </section>

                <hr class="border-slate-100">

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3">5. ความปลอดภัยของข้อมูล</h2>
                    <p>
                        เราใช้มาตรการรักษาความปลอดภัยทางเทคนิคที่ได้มาตรฐาน (เช่น การเข้ารหัส SSL) เพื่อป้องกันการเข้าถึง แก้ไข หรือทำลายข้อมูลโดยไม่ได้รับอนุญาต อย่างไรก็ตาม การส่งข้อมูลผ่านอินเทอร์เน็ตไม่สามารถรับประกันความปลอดภัยได้ 100%
                    </p>
                </section>
                
                <hr class="border-slate-100">

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3">6. สิทธิของคุณ</h2>
                    <p>
                        คุณมีสิทธิในการเข้าถึง แก้ไข หรือขอให้ลบข้อมูลส่วนบุคคลของคุณออกจากระบบของเราได้ตลอดเวลา โดยติดต่อผ่านช่องทาง Support หรือเมนูตั้งค่าบัญชี
                    </p>
                </section>

                <hr class="border-slate-100">

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3">7. ติดต่อเรา</h2>
                    <p>
                        หากมีข้อสงสัยเกี่ยวกับนโยบายความเป็นส่วนตัวนี้ สามารถติดต่อเราได้ที่:
                    </p>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 mt-3">
                        <p class="font-bold text-slate-800">EasyFixx Thailand Head Office</p>
                        <p>123 อาคาร Easy Tower ถ.สุขุมวิท กรุงเทพฯ</p>
                        <p>Email: privacy@easyfixx.com</p>
                        <p>Tel: 02-123-4567</p>
                    </div>
                </section>

            </div>
        </div>
    </main>

    <footer class="bg-white border-t border-slate-200 py-8 text-center mt-auto">
        <p class="text-slate-400 text-sm">&copy; 2026 EasyFixx. All rights reserved.</p>
    </footer>

</body>
</html>