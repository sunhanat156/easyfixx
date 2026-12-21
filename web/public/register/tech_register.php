<?php 
require_once '../../config/db.php'; 
$msg = ""; $msg_type = "";

// 1. ดึงข้อมูลจังหวัด
try {
    $provinces = $conn->query("SELECT * FROM service_areas ORDER BY province_name ASC")->fetchAll();
} catch(PDOException $e) { $provinces = []; }

// 2. ดึงข้อมูลสายงาน/หมวดหมู่ช่าง
try {
    $categories = $conn->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
} catch(PDOException $e) { $categories = []; }

// ---------------------------------------------------------
// ฟังก์ชันส่งการแจ้งเตือนผ่าน LINE Notify
// ---------------------------------------------------------
$line_token = "ใส่_TOKEN_ของ_LINE_NOTIFY_ที่นี่"; // <<<<<<<<<<< เปลี่ยน TOKEN ตรงนี้

function sendLineNotify($message, $token) {
    if(empty($token) || $token == "ใส่_TOKEN_ของ_LINE_NOTIFY_ที่นี่") return false;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "https://notify-api.line.me/api/notify");
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, "message=" . $message);
    $headers = array('Content-type: application/x-www-form-urlencoded', 'Authorization: Bearer ' . $token);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    $result = curl_exec($ch);
    curl_close($ch);
    return $result;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_tech'])) {
    
    // รูปแบบการสมัคร (บุคคล หรือ ร้านค้า)
    $tech_type = $_POST['tech_type']; 
    $shop_name = isset($_POST['shop_name']) ? trim($_POST['shop_name']) : null;
    $shop_phone = isset($_POST['shop_phone']) ? trim($_POST['shop_phone']) : null;

    // ข้อมูลส่วนตัว (ผู้สมัคร / ตัวแทนร้าน)
    $id_card = trim($_POST['id_card_number']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $fname = trim($_POST['firstname']); 
    $lname = trim($_POST['lastname']);
    $phone = trim($_POST['phone']); 
    $bdate = $_POST['birthdate'];
    
    // รับค่าสายงานและพื้นที่
    $cat_id = $_POST['category_id'];
    $prov = $_POST['province']; 
    $amp = trim($_POST['amphure']); 
    $tam = trim($_POST['tambon']);

    // ข้อมูลติดต่อฉุกเฉิน
    $emerg_name = trim($_POST['emerg_name']);
    $emerg_phone = trim($_POST['emerg_phone']);
    $emerg_relation = trim($_POST['emerg_relation']);
    
    // ---------------------------------------------------------
    // จัดการอัปโหลดรูปภาพ 1: บัตรประชาชน
    // ---------------------------------------------------------
    $id_card_image = "";
    if(isset($_FILES['id_card_image']) && $_FILES['id_card_image']['error'] == 0){
        $ext = pathinfo($_FILES['id_card_image']['name'], PATHINFO_EXTENSION);
        $filename = "tech_id_" . time() . "_" . uniqid() . "." . $ext;
        $target = "../../uploads/id_cards/" . $filename;
        
        if (!file_exists('../../uploads/id_cards/')) { mkdir('../../uploads/id_cards/', 0777, true); }
        if(move_uploaded_file($_FILES['id_card_image']['tmp_name'], $target)){ 
            $id_card_image = $filename; 
        }
    }

    // ---------------------------------------------------------
    // จัดการอัปโหลดรูปภาพ 2: ใบรับรอง/ผลงาน
    // ---------------------------------------------------------
    $cert_image = "";
    if(isset($_FILES['cert_image']) && $_FILES['cert_image']['error'] == 0){
        $ext_cert = pathinfo($_FILES['cert_image']['name'], PATHINFO_EXTENSION);
        $filename_cert = "tech_cert_" . time() . "_" . uniqid() . "." . $ext_cert;
        $target_cert = "../../uploads/certificates/" . $filename_cert;
        
        if (!file_exists('../../uploads/certificates/')) { mkdir('../../uploads/certificates/', 0777, true); }
        if(move_uploaded_file($_FILES['cert_image']['tmp_name'], $target_cert)){ 
            $cert_image = $filename_cert; 
        }
    }

    try {
        // เช็คข้อมูลซ้ำ (บัตรประชาชน หรือ เบอร์โทร)
        $check = $conn->prepare("SELECT id FROM technicians WHERE id_card_number = ? OR phone = ?");
        $check->execute([$id_card, $phone]);
        
        if ($check->rowCount() > 0) {
            $msg = "ข้อมูลบัตรประชาชนหรือเบอร์โทรศัพท์ส่วนตัวนี้ ถูกลงทะเบียนในระบบแล้ว"; 
            $msg_type = "error";
        } else {
            // SQL Insert (แก้ไขจำนวน ? ให้ตรงกับ 18 ตัวแปรพอดีเป๊ะ)
            $sql = "INSERT INTO technicians (
                        tech_type, shop_name, shop_phone, id_card_number, password, firstname, lastname, phone, birthdate, 
                        emerg_name, emerg_phone, emerg_relation,
                        category_id, id_card_image, cert_image, province, amphure, tambon, role_id, status
                    ) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 3, 'pending')";
            
            $stmt = $conn->prepare($sql);
            // จำนวนตัวแปรตรงนี้มี 18 ตัว ซึ่งตรงกับ ? ด้านบน 18 ตัว
            $stmt->execute([
                $tech_type, $shop_name, $shop_phone, $id_card, $pass, $fname, $lname, $phone, $bdate, 
                $emerg_name, $emerg_phone, $emerg_relation,
                $cat_id, $id_card_image, $cert_image, $prov, $amp, $tam
            ]);
            
            // ---------------------------------------------------------
            // ส่งแจ้งเตือนเข้า LINE เมื่อสมัครสำเร็จ
            // ---------------------------------------------------------
            $cat_name = "ไม่ระบุ";
            foreach($categories as $c) { if($c['id'] == $cat_id) { $cat_name = $c['name']; break; } }
            
            $type_display = ($tech_type == 'shop') ? "🏢 ร้านค้า/บริษัท ($shop_name)" : "👤 ช่างอิสระ";

            $line_msg = "\n🎉 แจ้งเตือน: มีช่างสมัครใหม่!\n";
            $line_msg .= "------------------------\n";
            $line_msg .= "รูปแบบ: " . $type_display . "\n";
            if($tech_type == 'shop' && !empty($shop_phone)) {
                $line_msg .= "เบอร์ร้าน: " . $shop_phone . "\n";
            }
            $line_msg .= "ชื่อผู้สมัคร: " . $fname . " " . $lname . "\n";
            $line_msg .= "เบอร์ส่วนตัว: " . $phone . "\n";
            $line_msg .= "สายงาน: " . $cat_name . "\n";
            $line_msg .= "พื้นที่: อ." . $amp . " จ." . $prov . "\n";
            $line_msg .= "สถานะ: 🟡 รอการอนุมัติ\n";
            $line_msg .= "------------------------\n";
            $line_msg .= "กรุณาตรวจสอบเอกสารในระบบหลังบ้าน";
            
            sendLineNotify($line_msg, $line_token);

            $msg = "ส่งใบสมัครช่างสำเร็จ! รอการอนุมัติจากเจ้าหน้าที่"; 
            $msg_type = "success";
        }
    } catch(PDOException $e) { 
        $msg = "เกิดข้อผิดพลาด: " . $e->getMessage(); 
        $msg_type = "error"; 
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ร่วมงานกับเรา | EasyFixx Partner</title>
    <link rel="icon" type="image/png" href="../icon/easylogo.png">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root { --primary: #003366; --orange: #FF8C00; }
        body { font-family: 'Kanit', sans-serif; background: #f4f7f6; }
        .card-tech { border: none; border-radius: 25px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); overflow: hidden; }
        .header-gradient { background: linear-gradient(135deg, var(--primary), #00509d); color: white; padding: 40px; }
        .section-label { color: var(--primary); font-weight: 600; border-bottom: 2px solid var(--orange); display: inline-block; margin-bottom: 20px; }
        .form-control, .form-select { border-radius: 12px; padding: 12px; border: 1px solid #ddd; background: #fafafa; }
        
        .btn-orange { background: var(--orange); color: white; border-radius: 12px; padding: 15px; font-weight: 600; transition: 0.3s; border: none; }
        .btn-orange:hover { background: #e67e00; transform: translateY(-2px); color: white; box-shadow: 0 10px 20px rgba(255, 140, 0, 0.2); }
        .btn-orange.is-loading { opacity: 0.7; pointer-events: none; transform: none; box-shadow: none; }
        
        .preview-img { width: 100%; height: 160px; object-fit: contain; border: 2px dashed #ccc; border-radius: 15px; background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; overflow: hidden; padding: 10px;}
        .terms-box { max-height: 300px; overflow-y: auto; background: #f9f9f9; padding: 20px; border-radius: 10px; border: 1px solid #eee; font-size: 0.9rem; }

        /* รูปแบบการสมัคร */
        .type-selector { display: flex; gap: 15px; margin-bottom: 20px; }
        .type-option { flex: 1; }
        .type-option input[type="radio"] { display: none; }
        .type-option label {
            display: block; width: 100%; padding: 15px; text-align: center; border: 2px solid #ddd;
            border-radius: 15px; cursor: pointer; transition: all 0.3s; background: #fff; font-weight: 500;
        }
        .type-option input[type="radio"]:checked + label {
            border-color: var(--primary); background: rgba(0, 51, 102, 0.05); color: var(--primary);
        }
        .type-option i { font-size: 1.5rem; margin-bottom: 8px; display: block; }
        #shopInfoSection { display: none; background: #fff9f2; padding: 20px; border-radius: 15px; border: 1px dashed var(--orange); margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card card-tech">
                <div class="header-gradient text-center">
                    <img src="../icon/easylogo.png" style="max-width: 100px; border-radius: 15px;" class="mb-3 shadow-sm" alt="EasyFixx Logo">
                    <h2 class="fw-bold">สมัครเป็นช่างพาร์ทเนอร์</h2>
                    <p class="opacity-75">กรอกข้อมูลเพื่อร่วมเป็นส่วนหนึ่งของครอบครัว EasyFixx</p>
                </div>
                <div class="card-body p-4 p-md-5">
                    
                    <div class="alert alert-danger d-flex align-items-center mb-4 rounded-3" role="alert">
                        <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
                        <div>
                            <strong>คำเตือน:</strong> กรุณากรอกข้อมูลตามความเป็นจริง หากระบบหรือเจ้าหน้าที่ตรวจสอบพบว่า <b>ข้อมูลเป็นเท็จ หรือแอบอ้างบุคคลอื่น</b> ทางบริษัทจะทำการ <u>แบนและปฏิเสธบัญชีของคุณทันทีอย่างถาวร</u> โดยไม่มีข้อยกเว้น
                        </div>
                    </div>

                    <form action="" method="POST" enctype="multipart/form-data" id="registerForm">
                        
                        <h5 class="section-label w-100 text-center mb-3">รูปแบบการสมัคร</h5>
                        <div class="type-selector">
                            <div class="type-option">
                                <input type="radio" id="type_personal" name="tech_type" value="personal" checked onchange="toggleShopInfo()">
                                <label for="type_personal">
                                    <i class="fa-solid fa-user-gear"></i>
                                    ช่างอิสระ (บุคคลธรรมดา)
                                </label>
                            </div>
                            <div class="type-option">
                                <input type="radio" id="type_shop" name="tech_type" value="shop" onchange="toggleShopInfo()">
                                <label for="type_shop">
                                    <i class="fa-solid fa-store"></i>
                                    ร้านค้า / บริษัท / ทีมช่าง
                                </label>
                            </div>
                        </div>

                        <div id="shopInfoSection">
                            <h6 class="text-orange fw-bold mb-3"><i class="fa-solid fa-shop me-2"></i>ข้อมูลร้านค้า/บริษัท</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">ชื่อร้าน / ชื่อบริษัท <span class="text-danger">*</span></label>
                                    <input type="text" name="shop_name" id="shop_name" class="form-control" placeholder="ระบุชื่อร้านของคุณ">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">เบอร์โทรศัพท์ติดต่อร้าน <span class="text-danger">*</span></label>
                                    <input type="tel" name="shop_phone" id="shop_phone" class="form-control" placeholder="เบอร์โทรของร้าน (ถ้ามี)">
                                </div>
                            </div>
                            <small class="text-muted"><i class="fa-solid fa-circle-info me-1"></i> กรุณากรอก <b>ข้อมูลผู้ดูแลร้าน/ตัวแทนหลัก</b> ในส่วน "ข้อมูลส่วนตัว" ด้านล่าง</small>
                        </div>

                        <hr class="my-4 text-muted">

                        <div class="row">
                            <div class="col-md-6 border-end pe-md-4">
                                <h5 class="section-label">1. ข้อมูลส่วนตัว</h5>
                                <div class="mb-3">
                                    <label class="form-label">เลขบัตรประชาชน <span class="text-danger">*</span></label>
                                    <input type="text" name="id_card_number" class="form-control" maxlength="13" required placeholder="เลข 13 หลัก">
                                </div>
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <label class="form-label">ชื่อจริง <span class="text-danger">*</span></label>
                                        <input type="text" name="firstname" class="form-control" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">นามสกุล <span class="text-danger">*</span></label>
                                        <input type="text" name="lastname" class="form-control" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">เบอร์โทรศัพท์ส่วนตัว <span class="text-danger">*</span></label>
                                    <input type="tel" name="phone" class="form-control" required placeholder="08XXXXXXXX">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">วันเกิด <span class="text-danger">*</span></label>
                                    <input type="date" name="birthdate" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">ตั้งรหัสผ่านเข้าใช้งาน <span class="text-danger">*</span></label>
                                    <input type="password" name="password" class="form-control" placeholder="6 หลักขึ้นไป" minlength="6" required>
                                </div>

                                <div class="mt-4 p-3 bg-light rounded-3 border border-warning border-opacity-50">
                                    <h6 class="fw-bold text-danger mb-3"><i class="fa-solid fa-phone-volume me-2"></i>บุคคลติดต่อฉุกเฉิน</h6>
                                    <small class="text-muted d-block mb-3">ในกรณีที่ไม่สามารถติดต่อช่างได้ขณะปฏิบัติงาน</small>
                                    
                                    <div class="mb-2">
                                        <label class="form-label small">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                                        <input type="text" name="emerg_name" class="form-control form-control-sm" required placeholder="ชื่อและนามสกุลผู้ติดต่อ">
                                    </div>
                                    <div class="row mb-2">
                                        <div class="col-6">
                                            <label class="form-label small">เบอร์โทรศัพท์ <span class="text-danger">*</span></label>
                                            <input type="tel" name="emerg_phone" class="form-control form-control-sm" required placeholder="08XXXXXXXX">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small">ความเกี่ยวข้อง <span class="text-danger">*</span></label>
                                            <input type="text" name="emerg_relation" class="form-control form-control-sm" required placeholder="เช่น บิดา, มารดา, แฟน">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 ps-md-4 mt-4 mt-md-0">
                                <h5 class="section-label">2. สายงานและเอกสารอ้างอิง</h5>
                                
                                <div class="mb-3">
                                    <label class="form-label fw-bold text-primary">สายงาน/ความเชี่ยวชาญ <span class="text-danger">*</span></label>
                                    <select name="category_id" class="form-select" required>
                                        <option value="">-- เลือกสายงาน --</option>
                                        <?php if(empty($categories)): ?>
                                            <option value="" disabled>ไม่พบข้อมูลหมวดหมู่ (โปรดติดต่อเจ้าหน้าที่)</option>
                                        <?php else: ?>
                                            <?php foreach($categories as $cat): ?>
                                                <option value="<?=$cat['id']?>"><?=$cat['name']?></option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">จังหวัดที่รับงาน <span class="text-danger">*</span></label>
                                    <select name="province" class="form-select" required>
                                        <option value="">เลือกจังหวัด</option>
                                        <?php foreach($provinces as $p): ?>
                                            <option value="<?=$p['province_name']?>"><?=$p['province_name']?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <label class="form-label">อำเภอ/เขต <span class="text-danger">*</span></label>
                                        <input type="text" name="amphure" class="form-control" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">ตำบล/แขวง <span class="text-danger">*</span></label>
                                        <input type="text" name="tambon" class="form-control" required>
                                    </div>
                                </div>
                                
                                <hr class="my-4">

                                <div class="mb-3">
                                    <label class="form-label fw-bold">1. รูปถ่ายหน้าบัตรประชาชน <span class="text-danger">*</span></label>
                                    <input type="file" name="id_card_image" class="form-control" id="imgInp" accept="image/*" required>
                                    <div class="preview-img mt-2" id="preview">
                                        <span class="text-muted small"><i class="fa-regular fa-id-card fs-4 mb-2 d-block text-center"></i> แสดงตัวอย่างบัตร ปชช.</span>
                                    </div>
                                </div>

                                <div class="mb-3 mt-4">
                                    <label class="form-label fw-bold">2. ใบรับรองวิชาชีพ / รูปภาพผลงาน <span class="text-danger">*</span></label>
                                    <input type="file" name="cert_image" class="form-control" id="certInp" accept="image/*,.pdf" required>
                                    <small class="text-muted d-block mt-1 mb-2">เพื่อยืนยันความเชี่ยวชาญ (รับไฟล์ภาพ หรือ PDF)</small>
                                    <div class="preview-img" id="certPreview">
                                        <span class="text-muted small text-center"><i class="fa-solid fa-file-certificate fs-4 mb-2 d-block"></i> แสดงตัวอย่างใบรับรอง<br>(ถ้าเป็น PDF จะแสดงไอคอน)</span>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <div class="col-12 mt-4">
                            <div class="p-3 bg-light border border-danger border-opacity-25 rounded-3">
                                <div class="form-check">
                                    <input class="form-check-input border-danger" type="checkbox" id="termsCheck" required>
                                    <label class="form-check-label text-dark" for="termsCheck">
                                        ข้าพเจ้าขอยืนยันว่า <b>ข้อมูลทั้งหมดเป็นความจริง</b> และได้อ่านพร้อมยอมรับ <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal" class="text-primary fw-bold text-decoration-underline">เงื่อนไขและข้อตกลงการเป็นช่าง</a> ของ EasyFixx เรียบร้อยแล้ว
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <button type="submit" name="register_tech" value="submit" class="btn btn-orange px-5 py-3 fs-5 shadow-sm w-100 w-md-auto" id="submitBtn">
                                <i class="fa-solid fa-paper-plane me-2"></i> ส่งใบสมัครเข้าระบบ
                            </button>
                            <p class="mt-4 small text-muted">มีบัญชีช่างแล้ว? <a href="../tech_login.php" class="text-primary fw-bold text-decoration-none fs-6">เข้าสู่ระบบที่นี่</a></p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="termsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-scale-balanced me-2"></i> ข้อตกลงและเงื่อนไขการเป็นช่าง (Terms & Conditions)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="terms-box" style="max-height: 50vh;">
                    <p class="fw-bold mb-3">เพื่อให้การดำเนินงานเป็นไปอย่างเรียบร้อยและป้องกันความเสียหายต่อทรัพย์สินและชื่อเสียงของบริษัท EasyFixx จึงขอกำหนดเงื่อนไขดังนี้:</p>
                    
                    <div class="alert alert-danger p-2 mb-3">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> <b>นโยบายความโปร่งใสขั้นเด็ดขาด:</b> หากบริษัทตรวจพบว่าผู้สมัครใช้ข้อมูลเท็จ บัตรประชาชนปลอม ข้อมูลติดต่อปลอม หรือแอบอ้างสวมรอยเป็นบุคคลอื่น บริษัทขอสงวนสิทธิ์ในการ <b>ระงับบัญชี (Ban) ถาวรโดยไม่ต้องแจ้งให้ทราบล่วงหน้า</b> และอาจมีการรวบรวมหลักฐานเพื่อดำเนินคดีตามกฎหมายถึงที่สุด
                    </div>

                    <ol class="list-group list-group-numbered list-group-flush">
                        <li class="list-group-item bg-transparent">ช่างต้องมีใบอนุญาตประกอบวิชาชีพ หรือมีความเชี่ยวชาญจริงตามสายงาน</li>
                        <li class="list-group-item bg-transparent">ห้ามมิให้ช่างรับงานนอกแพลตฟอร์ม (Direct Deal) กับลูกค้าที่รู้จักผ่าน EasyFixx หากฝ่าฝืนจะถูกปรับและดำเนินคดีตามกฎหมาย</li>
                        <li class="list-group-item bg-transparent">ช่างต้องแต่งกายสุภาพและแสดงกิริยาวาจาที่เหมาะสมต่อลูกค้าในขณะปฏิบัติงาน</li>
                        <li class="list-group-item bg-transparent">ความเสียหายใดๆ ที่เกิดจากการปฏิบัติงานของช่าง ต่อทรัพย์สินของลูกค้า ช่างต้องเป็นผู้รับผิดชอบค่าเสียหายเต็มจำนวน</li>
                        <li class="list-group-item bg-transparent">ช่างต้องเข้าหน้างานตรงตามเวลานัดหมาย หากล่าช้าเกิน 1 ชั่วโมงโดยไม่แจ้งล่วงหน้า จะถูกหักคะแนนความประพฤติ</li>
                        <li class="list-group-item bg-transparent">ห้ามเรียกเก็บค่าใช้จ่ายเพิ่มเติมหน้างานเกินความเป็นจริง (Overcharging) นอกเหนือจากที่ตกลงในระบบ</li>
                        <li class="list-group-item bg-transparent">หากมีการยกเลิกงานโดยไม่มีเหตุอันควรเกิน 3 ครั้ง/เดือน จะถูกระงับการรับงานชั่วคราว</li>
                        <li class="list-group-item bg-transparent">บริษัทจะทำการโอนเงินค่าจ้างให้ช่าง ทุกวันเวลา 18.00น.ยกเว้นวันอาทิตย์ หลังจากหักค่าธรรมเนียมแพลตฟอร์มแล้ว</li>
                    </ol>
                </div>
            </div>
            <div class="modal-footer justify-content-center border-0 pb-4 pt-0">
                <button type="button" class="btn btn-orange px-5 rounded-pill fw-bold" data-bs-dismiss="modal" onclick="acceptTerms()">
                    ข้าพเจ้าเข้าใจและยอมรับเงื่อนไขทั้งหมด
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // -----------------------------------------------------------------
    // สลับฟอร์ม (ร้านค้า/บุคคล)
    // -----------------------------------------------------------------
    function toggleShopInfo() {
        const isShop = document.getElementById('type_shop').checked;
        const shopSection = document.getElementById('shopInfoSection');
        const shopNameInput = document.getElementById('shop_name');
        const shopPhoneInput = document.getElementById('shop_phone');

        if (isShop) {
            shopSection.style.display = 'block';
            shopNameInput.setAttribute('required', 'required');
            shopPhoneInput.setAttribute('required', 'required'); // บังคับกรอกเบอร์ร้าน
            shopSection.classList.add('animate__animated', 'animate__fadeIn');
        } else {
            shopSection.style.display = 'none';
            shopNameInput.removeAttribute('required'); // สำคัญ ไม่ให้ฟอร์มค้าง
            shopPhoneInput.removeAttribute('required'); // สำคัญ ไม่ให้ฟอร์มค้าง
            shopNameInput.value = ''; 
            shopPhoneInput.value = ''; 
        }
    }
    // เช็คตอนโหลดหน้า
    toggleShopInfo();

    // -----------------------------------------------------------------
    // พรีวิวรูปภาพ (บัตรประชาชน)
    // -----------------------------------------------------------------
    const imgInp = document.getElementById('imgInp');
    const preview = document.getElementById('preview');
    imgInp.onchange = evt => {
        const [file] = imgInp.files
        if (file) { 
            preview.innerHTML = `<img src="${URL.createObjectURL(file)}" style="height:100%; width:100%; object-fit:contain;">`; 
        } else {
            preview.innerHTML = `<span class="text-muted small"><i class="fa-regular fa-id-card fs-4 mb-2 d-block text-center"></i> แสดงตัวอย่างบัตร ปชช.</span>`;
        }
    }

    // -----------------------------------------------------------------
    // พรีวิวรูปภาพ / เอกสาร (ใบรับรอง)
    // -----------------------------------------------------------------
    const certInp = document.getElementById('certInp');
    const certPreview = document.getElementById('certPreview');
    certInp.onchange = evt => {
        const [file] = certInp.files;
        if (file) { 
            if(file.type.match('image.*')) {
                certPreview.innerHTML = `<img src="${URL.createObjectURL(file)}" style="height:100%; width:100%; object-fit:contain;">`; 
            } else if (file.type === 'application/pdf') {
                certPreview.innerHTML = `
                    <div class="text-center text-danger">
                        <i class="fa-solid fa-file-pdf fs-1 mb-2"></i>
                        <p class="mb-0 fw-bold small text-dark">${file.name}</p>
                        <span class="badge bg-success mt-1">อัปโหลด PDF แล้ว</span>
                    </div>`;
            } else {
                certPreview.innerHTML = `<span class="text-danger small">รูปแบบไฟล์ไม่รองรับ กรุณาอัปโหลดรูปภาพหรือ PDF</span>`;
                certInp.value = "";
            }
        } else {
            certPreview.innerHTML = `<span class="text-muted small text-center"><i class="fa-solid fa-file-certificate fs-4 mb-2 d-block"></i> แสดงตัวอย่างใบรับรอง<br>(ถ้าเป็น PDF จะแสดงไอคอน)</span>`;
        }
    }

    // -----------------------------------------------------------------
    // Modal กดยอมรับเงื่อนไข
    // -----------------------------------------------------------------
    const termsCheck = document.getElementById('termsCheck');
    function acceptTerms() {
        termsCheck.checked = true;
    }

    // -----------------------------------------------------------------
    // ป้องกันปุ่มค้างและทำ Loading Effect เมื่อฟอร์มผ่านการตรวจสอบ
    // -----------------------------------------------------------------
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        const btn = document.getElementById('submitBtn');
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> กำลังอัปโหลดข้อมูล...';
        btn.classList.add('is-loading'); 
    });

    // -----------------------------------------------------------------
    // SweetAlert2 สำหรับแจ้งเตือนผลลัพธ์จาก PHP
    // -----------------------------------------------------------------
    <?php if($msg != ""): ?>
    Swal.fire({ 
        icon: '<?=$msg_type?>', 
        title: '<?=$msg_type == "success" ? "ส่งใบสมัครสำเร็จ!" : "แจ้งเตือนการสมัคร"?>',
        html: '<?=$msg?>',
        confirmButtonColor: '<?=$msg_type == "success" ? "#198754" : "#dc3545"?>', 
        confirmButtonText: 'รับทราบ'
    }).then((result) => {
        if("<?=$msg_type?>" == "success") {
            window.location.href = "../tech_login.php"; // เด้งไปหน้า Login เมื่อสำเร็จ
        } else {
            // ถ้าเกิด Error ให้ปลดล็อคปุ่มเผื่อให้กดใหม่
            const btn = document.getElementById('submitBtn');
            btn.innerHTML = '<i class="fa-solid fa-paper-plane me-2"></i> ส่งใบสมัครเข้าระบบ';
            btn.classList.remove('is-loading'); 
        }
    });
    <?php endif; ?>
</script>
</body>
</html>