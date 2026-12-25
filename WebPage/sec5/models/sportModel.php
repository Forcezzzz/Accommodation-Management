<?php
class Sports
{
    

    public static function getAll()
    {
        require("../connection_connect.php");
        // เชื่อมตารางแบบ 1:M เพื่อนำชื่อโรงพยาบาลมาแสดง
        $sql = "SELECT s.*,
                       (SELECT COUNT(*) FROM sportcategory c
                         WHERE c.sport_id = s.id) AS category_count,
                       (SELECT COUNT(*) FROM stages st
                          JOIN sportcategory c ON c.id = st.sport_category_id
                         WHERE c.sport_id = s.id) AS stage_count
                FROM sports s";
        $result = $conn->query($sql);
        require("../connection_close.php");
        return $result;
    }

    public static function add($name,$people_count_quota)
    {
        require("../connection_connect.php");
        $sql = "INSERT INTO sports(name, people_count_quota) VALUES('$name', '$people_count_quota')";
        $result = $conn->query($sql);
        require("../connection_close.php");
        header("Location:index.php?controller=sport&action=home");
    }

    public static function Search()
    {
        $name = $_GET['name'] ?? '';

        require("../connection_connect.php");
        $sql = "SELECT s.*,
                       (SELECT COUNT(*) FROM sportcategory c
                         WHERE c.sport_id = s.id) AS category_count,
                       (SELECT COUNT(*) FROM stages st
                          JOIN sportcategory c ON c.id = st.sport_category_id
                         WHERE c.sport_id = s.id) AS stage_count
                FROM sports s
                WHERE s.name LIKE ?";
        $like = '%' . $name . '%';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $like);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");
        return $rows;

    }
    public static function Update($id, $name,$people_count_quota)
    {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $people_count_quota = $_POST['people_count_quota'];

        require("../connection_connect.php");
        $sql = "UPDATE sports
        SET name='$name', people_count_quota='$people_count_quota'
        WHERE id='$id'";
        $result = $conn->query($sql);

        require("../connection_close.php");
        header("Location:index.php?controller=sport&action=home");
    }
    public static function Delete($id)
    {
        $id = (int) ($_POST['id'] ?? $id);

        require("../connection_connect.php");
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $cats   = "SELECT id FROM sportcategory WHERE sport_id = ?";
        $stages = "SELECT id FROM stages WHERE sport_category_id IN ($cats)";

        // ลบจากลูกขึ้นไปหาแม่ (แต่ละ query มี ? ตัวเดียว = id ของกีฬา)
        $queries = [
            // 1) ตัดความสัมพันธ์ slot -> slot ก่อน
            "UPDATE slot SET next_slot_id = NULL WHERE stage_id IN ($stages)",
            // 2) ลบตารางลูกของ stages
            "DELETE FROM slot WHERE stage_id IN ($stages)",
            "DELETE FROM sportarena WHERE stage_id IN ($stages)",
            // 3) ลบ stages และตารางลูกของประเภท
            "DELETE FROM stages WHERE sport_category_id IN ($cats)",
            "DELETE FROM competitionat WHERE sport_category_id IN ($cats)",
            // 4) ลบประเภท แล้วค่อยลบกีฬา
            "DELETE FROM sportcategory WHERE sport_id = ?",
            "DELETE FROM sports WHERE id = ?",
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
            // ยังมีข้อมูลอื่นอ้างอิงอยู่ (เช่น ทีม, คำขอ, การชำระเงิน) -> ย้อนกลับทั้งหมด ไม่ลบอะไรเลย
            $conn->rollback();
            require("../connection_close.php");
            header("Location:index.php?controller=sport&action=home&error=in_use");
            exit;
        }

        require("../connection_close.php");
        header("Location:index.php?controller=sport&action=home");
        exit;
    }
}
?>