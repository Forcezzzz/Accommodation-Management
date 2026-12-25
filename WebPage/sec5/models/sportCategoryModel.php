<?php
class SportCategory
{
    public static function getAllWithCategories($name = '')
    {
        require("../connection_connect.php");

        $sql = "SELECT s.id, s.name, s.people_count_quota, s.image_path,
               c.id AS category_id, c.name AS category_name,
               (SELECT COUNT(*) FROM stages st
                WHERE st.sport_category_id = c.id) AS stage_count,
               (SELECT COUNT(*) FROM competitionat ca
                WHERE ca.sport_category_id = c.id) AS member_count
                FROM sports s
                LEFT JOIN sportcategory c ON c.sport_id = s.id
                WHERE s.name LIKE ?
                   OR c.name LIKE ?
                   OR REPLACE(c.name, '_', ' ') LIKE ?
                ORDER BY s.id, c.id";

        $like = '%' . addcslashes(trim($name), '%_\\') . '%';
        $stmt = $conn->prepare($sql);
        // ค้นจาก: ชื่อกีฬา / ชื่อประเภท / ชื่อประเภท (แทน _ ด้วยช่องว่าง)
        $stmt->bind_param("sss", $like, $like, $like);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        require("../connection_close.php");

        $sports = [];
        foreach ($rows as $r) {
            $id = $r['id'];
            if (!isset($sports[$id])) {
                $sports[$id] = [
                    'id' => $id,
                    'name' => $r['name'],
                    'people_count_quota' => $r['people_count_quota'],
                    'image_path' => $r['image_path'],
                    'categories' => [],
                ];
            }
            if ($r['category_id']) {
                $sports[$id]['categories'][] = [
                    'id' => $r['category_id'],
                    'name' => $r['category_name'],
                    'stage_count' => (int)$r['stage_count'],
                    'member_count' => (int)$r['member_count'],
                ];
            }
        }
        return $sports;
    }


    public static function addCategory($sport_id, $name)
    {
        require("../connection_connect.php");
        $stmt = $conn->prepare("INSERT INTO sportcategory (name, sport_id) VALUES (?, ?)");
        $stmt->bind_param("si", $name, $sport_id);
        $stmt->execute();
        require("../connection_close.php");
        header("Location:index.php?controller=sportCategory&action=home");
        exit;
    }

    public static function Update($id, $name)
    {
        $id = $_POST['id'];
        $name = $_POST['name'];

        require("../connection_connect.php");
        $sql = "UPDATE sportcategory
        SET name='$name'
        WHERE id='$id'";
        $result = $conn->query($sql);

        require("../connection_close.php");
        header("Location:index.php?controller=sportCategory&action=home");
    }

    

    public static function Delete($id)
    {
        require("../connection_connect.php");
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $inStages = "SELECT id FROM stages WHERE sport_category_id = ?";

        $queries = [
            // 1) ตัดความสัมพันธ์ slot -> slot ก่อน
            "UPDATE slot SET next_slot_id = NULL WHERE stage_id IN ($inStages)",
            // 2) ลบตารางลูกของ stages
            "DELETE FROM slot WHERE stage_id IN ($inStages)",
            "DELETE FROM sportarena WHERE stage_id IN ($inStages)",
            // 3) ลบ stages และตารางลูกของประเภท (competitionat อ้างอิง sportcategory อยู่)
            "DELETE FROM stages WHERE sport_category_id = ?",
            "DELETE FROM competitionat WHERE sport_category_id = ?",
            // 4) ลบประเภท
            "DELETE FROM sportcategory WHERE id = ?",
        ];

        try {
            $conn->begin_transaction();
            foreach ($queries as $sql) {
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                $stmt->execute();
            }
            $conn->commit();
        } catch (mysqli_sql_exception $e) {
            // ยังมีข้อมูลอื่นอ้างอิงอยู่ (เช่น การชำระเงิน, การจองที่พัก) -> ย้อนกลับทั้งหมด ไม่ลบอะไรเลย
            $conn->rollback();
            require("../connection_close.php");
            header("Location:index.php?controller=sportCategory&action=home&error=in_use");
            exit;
        }

        require("../connection_close.php");
        header("Location:index.php?controller=sportCategory&action=home");
        exit;
    }
}
?>