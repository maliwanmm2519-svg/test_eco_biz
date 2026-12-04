<?php
// ตั้งค่าการเชื่อมต่อฐานข้อมูล MySQL
$host = 'localhost';
$dbname = 'eco_biz';
$username = 'root';
$password = ''; // ปกติ XAMPP/Laragon จะเป็นค่าว่าง (ถ้าตั้งรหัสไว้ให้ใส่ตรงนี้)

try {
    // สร้างการเชื่อมต่อด้วย PDO พร้อมตั้งค่าภาษาไทย (utf8mb4)
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    date_default_timezone_set('Asia/Bangkok');

    // ตั้งค่าให้แจ้งเตือนข้อผิดพลาดแบบ Exception (ช่วยให้หาบั๊กง่ายตอนซ้อมแข่ง)
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // ตั้งค่าให้ดึงข้อมูลเป็น Array แบบ Associative เป็นค่าเริ่มต้น
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // กรณีเชื่อมต่อฐานข้อมูลไม่ได้ ให้หยุดทำงานและแสดงสาเหตุ
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $e->getMessage());
}
?>
