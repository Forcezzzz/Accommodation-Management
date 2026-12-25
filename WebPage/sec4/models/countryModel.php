<?php
class Country
{
    public static function getAll()
    {
        require("../connection_connect.php");
        $sql = "SELECT * FROM country";
        $result = $conn->query($sql);
        require("../connection_close.php");
        return $result;
    }

    public static function add($name)
    {
        require("../connection_connect.php");
        $sql = "INSERT INTO country(name) VALUES('$name')";
        $result = $conn->query($sql);
        require("../connection_close.php");
        header("Location:index.php?controller=country&action=home");
    }

    public static function Search()
    {
        $name = $_GET['name'];

        require("../connection_connect.php");
        $sql = "SELECT * FROM country WHERE name LIKE '%$name%'";
        $result = $conn->query($sql);

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");
        return $rows;
    }

    public static function Update($id, $name)
    {
        $id = $_POST['id'];
        $name = $_POST['name'];

        require("../connection_connect.php");
        $sql = "UPDATE country
        SET name='$name'
        WHERE id='$id'";
        $result = $conn->query($sql);

        require("../connection_close.php");
        header("Location:index.php?controller=country&action=home");
    }

    public static function Delete($id)
    {
        $id = (int) ($_POST['id'] ?? $id);

        require("../connection_connect.php");
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $teams   = "SELECT id FROM teams WHERE country_id = ?";
        $members = "SELECT id FROM members WHERE team_id IN ($teams)";

        // ลบจากลูกขึ้นไปหาแม่ (ทุก query ใช้ id ของประเทศ ผูกกับทุก ? )
        $queries = [
            // 1) ตารางที่อ้างถึงสมาชิกของทีมในประเทศนี้
            "DELETE FROM checkinlog   WHERE member_id IN ($members)",
            "DELETE FROM competitionat WHERE member_id IN ($members)",
            // 2) คำร้องของประเทศนี้ (และคำร้องที่อ้างถึงสมาชิกของประเทศนี้)
            "DELETE FROM requestform
              WHERE country_id = ?
                 OR member_id     IN ($members)
                 OR new_member_id IN ($members)",
            // 3) slot ไม่ถูกลบ (เป็นของรอบแข่ง) แค่เอาทีมออก เพื่อคงข้อมูลการจอง/การจ่ายเงินไว้
            "UPDATE slot SET team_id = NULL, match_status = 'pending' WHERE team_id IN ($teams)",
            // 4) สมาชิก -> ทีม -> ประเทศ
            "DELETE FROM members WHERE team_id IN ($teams)",
            "DELETE FROM teams   WHERE country_id = ?",
            "DELETE FROM country WHERE id = ?",
        ];

        try {
            $conn->begin_transaction();
            foreach ($queries as $sql) {
                $n = substr_count($sql, '?');
                $params = array_fill(0, $n, $id);
                $stmt = $conn->prepare($sql);
                $stmt->bind_param(str_repeat("i", $n), ...$params);
                $stmt->execute();
            }
            $conn->commit();
        } catch (mysqli_sql_exception $e) {
            // ลบไม่ได้ (มีข้อมูลอื่นอ้างอิงอยู่) -> ย้อนกลับทั้งหมด ไม่ลบอะไรเลย
            $conn->rollback();
            require("../connection_close.php");
            header("Location:index.php?controller=country&action=home&error=in_use");
            exit;
        }

        require("../connection_close.php");
        header("Location:index.php?controller=country&action=home");
        exit;
    }
}
?>