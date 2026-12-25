<?php
// หน้า Payment: มัดจำเมื่อโรงแรมยืนยันห้อง / จ่ายจริงหลังจบการเข้าพัก (คิดตามจำนวนห้อง)
class PaymentController {

    public function home() {
        $as_of = sec4_date($_GET['as_of'] ?? '') ?? date('Y-m-d');
        $zone_id = (int)($_GET['zone'] ?? 0);
        $stage = $_GET['stage'] ?? '';
        $open_acc = (int)($_GET['acc'] ?? 0);
        $rows = PaymentModel::bookings($as_of, $zone_id);
        $summary = PaymentModel::summary($rows);
        if ($stage !== '') $rows = array_values(array_filter($rows, fn($b) => $b['stage'] === $stage));
        // รายการจองแยกตามโรงแรม (กางดูใต้แต่ละโรงแรม)
        $byHotel = [];
        foreach ($rows as $b) $byHotel[(int)$b['acc_id']][] = $b;
        $hotels = array_filter($summary['hotels'], fn($h) => isset($byHotel[$h['acc_id']]));
        // ต้องจ่ายมากสุดขึ้นก่อน แล้วตามโซน/ชื่อ
        usort($hotels, fn($a, $b) => [$b['outstanding'] > 0, $a['zone_id'], $a['name']] <=> [$a['outstanding'] > 0, $b['zone_id'], $b['name']]);
        $admins = admin::getAdmins();
        $zones = PaymentController::zones();
        require("views/payment/index.php");
    }

    private static function zones(): array {
        $conn = sec4_db();
        $rows = $conn->query("SELECT id, name FROM zone ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        $conn->close();
        return $rows;
    }

    public function pay() {
        $as_of = sec4_date($_POST['as_of'] ?? '') ?? date('Y-m-d');
        [$ok, $msg] = PaymentModel::pay((int)($_POST['slot_date_id'] ?? 0), $_POST['type'] ?? '', (int)($_POST['admin_id'] ?? 0), $as_of);
        sec4_redirect($this->back($as_of), $ok, $msg);
    }

    // จ่ายทุกรายการที่ถึงรอบของโรงแรมเดียว
    public function payHotel() {
        $as_of = sec4_date($_POST['as_of'] ?? '') ?? date('Y-m-d');
        [$ok, $msg] = PaymentModel::payHotel((int)($_POST['acc_id'] ?? 0), (int)($_POST['admin_id'] ?? 0), $as_of);
        sec4_redirect($this->back($as_of), $ok, $msg);
    }

    private function back(string $as_of): string {
        return 'index.php?' . http_build_query(array_filter(['controller' => 'payment', 'action' => 'home', 'as_of' => $as_of,
            'zone' => (int)($_POST['zone'] ?? 0) ?: null, 'stage' => $_POST['stage'] ?? '', 'acc' => (int)($_POST['open_acc'] ?? 0) ?: null]));
    }
}
?>
