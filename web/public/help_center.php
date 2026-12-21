<?php
session_start();
// เชื่อมต่อ DB ถ้าจำเป็น (ในหน้านี้อาจจะยังไม่ต้องใช้ถ้าเป็น Static Content)
// require_once '../config/db.php';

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
    <title>ศูนย์ช่วยเหลือ - EasyFixx</title>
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
                        secondary: '#f97316',
                    }
                }
            }
        }
    </script>
    <style>
        .accordion-content { transition: max-height 0.3s ease-in-out, opacity 0.3s ease-in-out; max-height: 0; opacity: 0; overflow: hidden; }
        .accordion-content.active { max-height: 200px; opacity: 1; }
        .rotate-icon { transition: transform 0.3s; }
        .rotate-icon.active { transform: rotate(180deg); }
    </style>
</head>
<body class="bg-slate-50 text-slate-700 font-sans flex flex-col min-h-screen">

    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <a href="../index.php" class="flex items-center gap-2 group">
                    <img src="icon/easylogo.png" alt="Logo" class="w-8 h-8 rounded-lg">
                    <span class="text-xl font-bold text-slate-800">Easy<span class="text-blue-600">Fixx</span> <span class="text-xs text-slate-400 font-normal">| Help Center</span></span>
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

    <header class="bg-gradient-to-br from-slate-900 to-slate-800 py-16 text-center relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-full overflow-hidden opacity-20 pointer-events-none">
            <div class="absolute -top-10 -left-10 w-60 h-60 bg-blue-500 rounded-full blur-3xl"></div>
            <div class="absolute bottom-10 right-10 w-60 h-60 bg-orange-500 rounded-full blur-3xl"></div>
        </div>

        <div class="relative z-10 max-w-3xl mx-auto px-4">
            <h1 class="text-3xl md:text-5xl font-bold text-white mb-4">มีอะไรให้เราช่วยไหมครับ?</h1>
            <p class="text-slate-300 mb-8">ค้นหาคำตอบสำหรับปัญหาการใช้งาน การจ้างงาน หรือการชำระเงิน</p>
            
            <div class="relative">
                <input type="text" id="searchInput" onkeyup="filterFAQ()" placeholder="ค้นหาปัญหา เช่น 'ยกเลิกงาน', 'สมัครช่าง'..." class="w-full h-14 pl-12 pr-4 rounded-xl text-slate-700 border-none focus:ring-4 focus:ring-blue-500/30 outline-none shadow-lg">
                <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-lg"></i>
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-12 flex-grow w-full">
        
        <div class="mb-10">
            <h2 class="text-2xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                <i class="fa-solid fa-user text-blue-600"></i> สำหรับลูกค้าทั่วไป
            </h2>
            <div class="space-y-4">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden faq-item">
                    <button class="w-full flex justify-between items-center p-5 text-left font-medium text-slate-700 hover:bg-slate-50 transition" onclick="toggleAccordion(this)">
                        <span>ฉันจะจ้างช่างได้อย่างไร?</span>
                        <i class="fa-solid fa-chevron-down text-slate-400 rotate-icon"></i>
                    </button>
                    <div class="accordion-content bg-slate-50 px-5 text-sm text-slate-600">
                        <div class="py-4 border-t border-slate-100">
                            คุณสามารถจ้างช่างได้ง่ายๆ โดยไปที่หน้าแรก เลือกประเภทงานหรือค้นหาบริการที่ต้องการ เลือกพื้นที่ จากนั้นระบบจะแสดงรายชื่อช่างให้คุณเลือก หรือใช้ระบบ "EasyFast" เพื่อหาช่างด่วนที่สุดให้ทันที
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden faq-item">
                    <button class="w-full flex justify-between items-center p-5 text-left font-medium text-slate-700 hover:bg-slate-50 transition" onclick="toggleAccordion(this)">
                        <span>มีการรับประกันงานซ่อมหรือไม่?</span>
                        <i class="fa-solid fa-chevron-down text-slate-400 rotate-icon"></i>
                    </button>
                    <div class="accordion-content bg-slate-50 px-5 text-sm text-slate-600">
                        <div class="py-4 border-t border-slate-100">
                            ใช่ครับ! EasyFixx มีการรับประกันงานซ่อมมาตรฐาน 30 วัน หากเกิดปัญหาจุดเดิม ช่างจะกลับไปแก้ไขให้ฟรี หรือคืนเงินตามเงื่อนไขที่กำหนด
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden faq-item">
                    <button class="w-full flex justify-between items-center p-5 text-left font-medium text-slate-700 hover:bg-slate-50 transition" onclick="toggleAccordion(this)">
                        <span>ชำระเงินช่องทางไหนได้บ้าง?</span>
                        <i class="fa-solid fa-chevron-down text-slate-400 rotate-icon"></i>
                    </button>
                    <div class="accordion-content bg-slate-50 px-5 text-sm text-slate-600">
                        <div class="py-4 border-t border-slate-100">
                            เรารองรับการชำระเงินผ่าน QR Code (PromptPay), บัตรเครดิต/เดบิต และ Mobile Banking ทุกธนาคาร เพื่อความปลอดภัย เงินของคุณจะถูกพักไว้ที่ระบบกลางจนกว่างานจะเสร็จสิ้น
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-10">
            <h2 class="text-2xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                <i class="fa-solid fa-helmet-safety text-orange-500"></i> สำหรับพาร์ทเนอร์ช่าง
            </h2>
            <div class="space-y-4">
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden faq-item">
                    <button class="w-full flex justify-between items-center p-5 text-left font-medium text-slate-700 hover:bg-slate-50 transition" onclick="toggleAccordion(this)">
                        <span>สมัครเป็นช่างต้องใช้อะไรบ้าง?</span>
                        <i class="fa-solid fa-chevron-down text-slate-400 rotate-icon"></i>
                    </button>
                    <div class="accordion-content bg-slate-50 px-5 text-sm text-slate-600">
                        <div class="py-4 border-t border-slate-100">
                            เอกสารที่ต้องใช้ได้แก่: 1. บัตรประชาชน 2. รูปถ่ายหน้าตรง 3. ใบรับรองฝีมือแรงงาน (ถ้ามีจะได้รับการพิจารณาพิเศษ) 4. เอกสารตรวจสอบประวัติอาชญากรรม (สามารถยื่นภายหลังได้)
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl border border-slate-200 overflow-hidden faq-item">
                    <button class="w-full flex justify-between items-center p-5 text-left font-medium text-slate-700 hover:bg-slate-50 transition" onclick="toggleAccordion(this)">
                        <span>ฉันจะได้รับเงินค่าจ้างเมื่อไหร่?</span>
                        <i class="fa-solid fa-chevron-down text-slate-400 rotate-icon"></i>
                    </button>
                    <div class="accordion-content bg-slate-50 px-5 text-sm text-slate-600">
                        <div class="py-4 border-t border-slate-100">
                            เมื่อลูกค้ากดยืนยันจบงาน เงินจะเข้าสู่กระเป๋าเครดิตของคุณทันที และระบบจะโอนเงินเข้าบัญชีธนาคารที่คุณผูกไว้ทุกวันอังคารและวันศุกร์
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-blue-50 rounded-2xl p-8 text-center border border-blue-100 mt-12">
            <h3 class="text-xl font-bold text-slate-800 mb-2">ยังไม่พบคำตอบที่ต้องการ?</h3>
            <p class="text-slate-500 mb-6">ติดต่อทีมงาน Support ของเราได้ทุกวัน 08:00 - 22:00 น.</p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="tel:021234567" class="bg-white border border-slate-200 text-slate-700 px-6 py-3 rounded-xl font-bold shadow-sm hover:shadow-md hover:text-blue-600 transition flex items-center gap-2">
                    <i class="fa-solid fa-phone"></i> 02-123-4567
                </a>
                <a href="mailto:support@easyfixx.com" class="bg-white border border-slate-200 text-slate-700 px-6 py-3 rounded-xl font-bold shadow-sm hover:shadow-md hover:text-blue-600 transition flex items-center gap-2">
                    <i class="fa-solid fa-envelope"></i> ส่งอีเมลหาเรา
                </a>
                <a href="#" class="bg-[#06C755] text-white px-6 py-3 rounded-xl font-bold shadow-sm hover:bg-[#05a546] transition flex items-center gap-2">
                    <i class="fa-brands fa-line text-xl"></i> แชทผ่าน LINE
                </a>
            </div>
        </div>

    </main>

    <footer class="bg-white border-t border-slate-200 py-8 text-center">
        <p class="text-slate-400 text-sm">&copy; 2026 EasyFixx Help Center. All rights reserved.</p>
    </footer>

    <script>
        // ฟังก์ชันเปิด-ปิด Accordion
        function toggleAccordion(button) {
            const content = button.nextElementSibling;
            const icon = button.querySelector('.rotate-icon');

            // ปิดตัวอื่นก่อน (ถ้าอยากให้เปิดได้ทีละอัน)
            // document.querySelectorAll('.accordion-content').forEach(c => {
            //     if (c !== content) {
            //         c.classList.remove('active');
            //         c.previousElementSibling.querySelector('.rotate-icon').classList.remove('active');
            //     }
            // });

            content.classList.toggle('active');
            icon.classList.toggle('active');
        }

        // ฟังก์ชันค้นหา FAQ
        function filterFAQ() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const faqItems = document.querySelectorAll('.faq-item');

            faqItems.forEach(item => {
                const text = item.innerText.toLowerCase();
                if (text.includes(filter)) {
                    item.style.display = "";
                } else {
                    item.style.display = "none";
                }
            });
        }
    </script>
</body>
</html>