<?php 

class AccommodationController {
    function index(){
        
        $acc_rows = AccommodationModel::getAll(); 
        $zone_rows = ZoneModel::getAll(); 
        require("views/accommodation/index.php");
     
    }

    // ค้นหาตามชื่อ (name) และโซน (zoneid) จากฟอร์มค้นหาในหน้า index
    function search(){
        $name   = trim($_GET['name'] ?? '');
        $zoneid = $_GET['zoneid'] ?? 'all';

        $acc_rows = AccommodationModel::search($name, $zoneid);
        $zone_rows = ZoneModel::getAll();
        require("views/accommodation/index.php");
    }

    // เพิ่มที่พักใหม่ (รับจาก Modal Add)
    function newAccommodation(){
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('invalid'); }

        $data = $this->collectForm();
        if ($data === false) { $this->redirect('invalid'); }

        $ok = AccommodationModel::add($data);
        $this->redirect($ok ? 'added' : 'error');
    }

    // แก้ไขที่พัก (รับจาก Modal Edit)
    function editAccommodation(){
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('invalid'); }

        $id = (int)($_POST['id'] ?? 0);
        $data = $this->collectForm();
        if ($id <= 0 || $data === false) { $this->redirect('invalid'); }

        $ok = AccommodationModel::update($id, $data);
        $this->redirect($ok ? 'updated' : 'error');
    }

    // ลบที่พัก (รับจาก Modal Delete)
    function deleteAccommodation(){
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->redirect('invalid'); }

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) { $this->redirect('invalid'); }

        $ok = AccommodationModel::delete($id);
        // ลบไม่ได้ส่วนใหญ่เพราะถูกอ้างอิงจาก slotdate / lockhotel (Foreign Key)
        $this->redirect($ok ? 'deleted' : 'in_use');
    }

    // ---------- helper ----------

    // อ่านและตรวจสอบค่าจากฟอร์ม Add / Edit (ถ้าไม่ผ่านคืนค่า false)
    private function collectForm(){
        $banks = ['MUFG Bank','SMBC','Mizuho Bank','Resona Bank','Japan Post Bank','Rakuten Bank','Other'];

        $get = function($key){
            $v = trim($_POST[$key] ?? '');
            return $v === '' ? null : $v;
        };

        $data = [
            'name'           => trim($_POST['name'] ?? ''),
            'zone_id'        => (int)($_POST['zone_id'] ?? 0),
            'lat'            => $get('lat'),
            'lng'            => $get('lng'),
            'gmail'          => $get('gmail'),
            'phone'          => $get('phone'),
            'price'          => $_POST['price'] ?? '',
            'bank_account'   => $get('bank_account'),
            'account_number' => $get('account_number'),
            'account_name'   => $get('account_name'),
            'capacity'       => $_POST['capacity'] ?? '',
        ];

        if ($data['name'] === '' || $data['zone_id'] <= 0) return false;
        if (!is_numeric($data['price']) || $data['price'] < 0) return false;
        if (!is_numeric($data['capacity']) || $data['capacity'] < 0) return false;
        if ($data['lat'] !== null && (!is_numeric($data['lat']) || abs($data['lat']) > 90)) return false;
        if ($data['lng'] !== null && (!is_numeric($data['lng']) || abs($data['lng']) > 180)) return false;
        if ($data['gmail'] !== null && !filter_var($data['gmail'], FILTER_VALIDATE_EMAIL)) return false;
        if ($data['bank_account'] !== null && !in_array($data['bank_account'], $banks, true)) return false;

        $data['price']    = (float)$data['price'];
        $data['capacity'] = (int)$data['capacity'];
        return $data;
    }

    // กลับไปหน้า index พร้อมข้อความแจ้งผล
    private function redirect($msg){
        $url = "index.php?controller=accommodation&action=index&msg=" . $msg;
        if (!headers_sent()) {
            header("Location: " . $url);
        } else {
            echo "<script>window.location.href='" . $url . "';</script>";
        }
        exit;
    }
}

?>