<?php
class MemberController {

    public function home(){
        $filters = member::getFilters();
        $grouped = member::getGrouped(
            $_GET['country'] ?? '',
            $_GET['sport']   ?? ''
        );

        // ค้นหาด้วยข้อความ (ทำต่อจากตัวกรองประเทศ/กีฬา)
        $q = trim($_GET['name'] ?? '');
        if ($q !== '') {
            $grouped = self::searchGrouped($grouped, $q);
        }

        $msg = $_GET['msg'] ?? '';
        require("views/member/member.php");   // ปรับ path ให้ตรงกับของคุณ
    }

    public function newMember(){
        $msg = member::add($_POST);
        $this->back($msg);
    }

    public function editMember(){
        $msg = member::update((int)($_POST['id'] ?? 0), $_POST);
        $this->back($msg);
    }

    public function deleteMember(){
        $msg = member::delete((int)($_POST['id'] ?? 0));
        $this->back($msg);
    }

    // กลับหน้า member พร้อมคำค้นและตัวกรองเดิม
    private function back($msg){
        header("Location:index.php?controller=member&action=home"
            . "&name="    . urlencode($_POST['f_name'] ?? '')
            . "&country=" . urlencode($_POST['f_country'] ?? '')
            . "&sport="   . urlencode($_POST['f_sport'] ?? '')
            . "&msg="     . $msg);
        exit;
    }

    // true ถ้า $text มีคำค้นอยู่ (ไม่สนตัวพิมพ์เล็ก/ใหญ่ รองรับภาษาไทย)
    private static function has($text, string $q): bool {
        return function_exists('mb_stripos')
            ? mb_stripos((string) $text, $q) !== false
            : stripos((string) $text, $q) !== false;
    }

    // กรอง $grouped[ประเทศ][กีฬา][] ให้เหลือเฉพาะแถวที่ตรงกับคำค้น
    private static function searchGrouped(array $grouped, string $q): array {
        $out = [];
        foreach ($grouped as $countryName => $sports) {
            foreach ($sports as $sportName => $rows) {
                foreach ($rows as $r) {
                    $hay = [
                        $countryName,
                        $sportName,
                        $r['type'] ?? '',
                        $r['fname'] ?? '',
                        $r['lname'] ?? '',
                        trim(($r['fname'] ?? '') . ' ' . ($r['lname'] ?? '')),
                        $r['passport_id'] ?? '',
                        $r['gender'] ?? '',
                        is_string($r['categories'] ?? null) ? $r['categories'] : '',
                    ];
                    foreach ($hay as $h) {
                        if (self::has($h, $q)) {
                            $out[$countryName][$sportName][] = $r;
                            break;
                        }
                    }
                }
            }
        }
        return $out;
    }

}
?>