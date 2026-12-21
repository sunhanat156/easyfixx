<?php
session_start();
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="th" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อตกลงและเงื่อนไขการใช้บริการ | EasyFixx</title>
    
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
</head>
<body class="bg-slate-50 text-slate-700 antialiased flex flex-col min-h-screen">

    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <a href="../index.php" class="flex items-center gap-3 hover:opacity-80 transition">
                    <i class="fa-solid fa-arrow-left text-slate-400"></i>
                    <span class="text-xl font-bold text-slate-800 tracking-tight">Easy<span class="text-blue-600">Fixx</span></span>
                </a>
                <div class="text-sm font-medium text-slate-500">
                    เอกสารข้อตกลงและเงื่อนไข
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-sm border border-slate-100 p-8 md:p-12">
            
            <div class="mb-10 text-center md:text-left">
                <h1 class="text-3xl md:text-4xl font-bold text-slate-900 mb-4">ข้อตกลงและเงื่อนไขการใช้บริการ (Terms of Service)</h1>
                <p class="text-slate-500">อัปเดตล่าสุด: มีนาคม 2026</p>
            </div>

            <div class="prose prose-slate max-w-none space-y-8">
                
                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3 border-b pb-2">1. บทนำ</h2>
                    <p class="text-slate-600 leading-relaxed">
                        ยินดีต้อนรับสู่ แพลตฟอร์ม EasyFixx ("บริษัท", "เรา", "พวกเรา" หรือ "ของเรา") ข้อตกลงและเงื่อนไขเหล่านี้กำหนดกฎกติกาสำหรับการใช้งานเว็บไซต์และแอปพลิเคชันของ EasyFixx ซึ่งเป็นแพลตฟอร์มสื่อกลางในการจับคู่ระหว่างผู้ใช้บริการ (ลูกค้า) และผู้ให้บริการ (ช่าง)
                        โดยการเข้าถึงหรือใช้งานแพลตฟอร์มนี้ ถือว่าท่านยอมรับและผูกพันตามข้อตกลงและเงื่อนไขนี้ทุกประการ
                    </p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3 border-b pb-2">2. การสมัครสมาชิกและบัญชีผู้ใช้</h2>
                    <ul class="list-disc pl-5 text-slate-600 space-y-2 leading-relaxed">
                        <li>ผู้ใช้งานต้องให้ข้อมูลที่เป็นความจริง ถูกต้อง และเป็นปัจจุบันในการลงทะเบียน</li>
                        <li>ท่านต้องรับผิดชอบในการรักษาความลับของรหัสผ่านและข้อมูลบัญชีของท่าน</li>
                        <li><strong>สำหรับช่าง:</strong> ต้องผ่านกระบวนการตรวจสอบประวัติและยืนยันตัวตน (KYC) ตามที่บริษัทกำหนดก่อนจึงจะสามารถรับงานบนแพลตฟอร์มได้</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3 border-b pb-2">3. ลักษณะของการให้บริการ</h2>
                    <p class="text-slate-600 leading-relaxed">
                        EasyFixx เป็นเพียง "แพลตฟอร์มสื่อกลาง" ที่ช่วยอำนวยความสะดวกในการค้นหาและว่าจ้างช่างเท่านั้น 
                        เราไม่ใช่ผู้ให้บริการงานช่างโดยตรง สัญญาว่าจ้างและการตกลงขอบเขตงานถือเป็นข้อตกลงระหว่างลูกค้าและช่างผู้รับงานโดยตรง
                    </p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3 border-b pb-2">4. ค่าบริการและการชำระเงิน</h2>
                    <ul class="list-disc pl-5 text-slate-600 space-y-2 leading-relaxed">
                        <li>ราคาประเมินเบื้องต้นบนแพลตฟอร์มเป็นเพียงราคาอ้างอิง ราคาจริงอาจเปลี่ยนแปลงตามหน้างานจริงและการตกลงระหว่างลูกค้าและช่าง</li>
                        <li>บริษัทอาจมีการเรียกเก็บค่าธรรมเนียมการใช้แพลตฟอร์ม (Platform Fee) โดยจะแจ้งให้ทราบล่วงหน้าก่อนการชำระเงิน</li>
                        <li>ในกรณีที่มีการโต้แย้งเรื่องการชำระเงิน บริษัทขอสงวนสิทธิ์ในการระงับการจ่ายเงินให้ช่างชั่วคราวเพื่อตรวจสอบข้อเท็จจริง</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3 border-b pb-2">5. การยกเลิกงานและการคืนเงิน</h2>
                    <p class="text-slate-600 leading-relaxed mb-2">เงื่อนไขการยกเลิกงานมีดังนี้:</p>
                    <ul class="list-disc pl-5 text-slate-600 space-y-2 leading-relaxed">
                        <li>ลูกค้าสามารถยกเลิกงานได้ฟรี หากยกเลิกก่อนเวลาที่ช่างยืนยันการเดินทาง</li>
                        <li>หากมีการชำระเงินล่วงหน้า และงานไม่สามารถดำเนินการได้จากความผิดพลาดของช่าง ลูกค้าจะได้รับเงินคืนเต็มจำนวน</li>
                        <li>บริษัทขอสงวนสิทธิ์ในการพิจารณาการคืนเงินในกรณีอื่นๆ เป็นรายกรณีไป</li>
                    </ul>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3 border-b pb-2">6. การรับประกันความเสียหาย</h2>
                    <p class="text-slate-600 leading-relaxed">
                        แพลตฟอร์มอาจมีนโยบายรับประกันงานซ่อมในวงเงินที่กำหนด ตามเงื่อนไขของ "EasyFixx Guarantee" (หากมี) 
                        อย่างไรก็ตาม การรับประกันจะไม่ครอบคลุมถึงความเสียหายที่เกิดจากเหตุสุดวิสัย การใช้งานผิดประเภท หรือการเสื่อมสภาพตามกาลเวลา
                    </p>
                </section>

                <section>
                    <h2 class="text-xl font-bold text-slate-800 mb-3 border-b pb-2">7. ติดต่อเรา</h2>
                    <p class="text-slate-600 leading-relaxed">
                        หากท่านมีคำถามเกี่ยวกับข้อตกลงและเงื่อนไขนี้ สามารถติดต่อเราได้ที่:<br>
                        อีเมล: nextgendevelopment2026@gmail.com<br>
                        ที่อยู่: ประจวบคีรีขันธ์ อ.หัวหิน 77110 , ไทย
                    </p>
                </section>

            </div>

            <div class="mt-12 pt-8 border-t border-slate-200 text-center">
                <a href="../index.php" class="inline-flex items-center justify-center bg-blue-600 text-white font-bold py-3 px-8 rounded-xl hover:bg-blue-700 transition shadow-lg shadow-blue-200">
                    กลับสู่หน้าหลัก
                </a>
            </div>

        </div>
    </main>

    <footer class="bg-white py-6 border-t border-slate-200 mt-auto">
        <div class="max-w-4xl mx-auto px-4 text-center text-sm text-slate-500">
            &copy; 2026 EasyFixx. All rights reserved.
        </div>
    </footer>

</body>
</html>