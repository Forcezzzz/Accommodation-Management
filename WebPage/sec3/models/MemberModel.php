<?php
class member
{
    // รายการสำหรับ dropdown ตัวกรอง/ฟอร์ม (Country / Sport)
    public static function getFilters()
    {
        require("../connection_connect.php");
        $countries = $conn->query("SELECT id, name FROM country ORDER BY name")
            ->fetch_all(MYSQLI_ASSOC);
        $sports = $conn->query("SELECT id, name FROM sports ORDER BY id")
            ->fetch_all(MYSQLI_ASSOC);
        $categories = $conn->query("SELECT id, name, sport_id FROM sportcategory ORDER BY sport_id, id")
            ->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");

        return ['countries' => $countries, 'sports' => $sports, 'categories' => $categories];
    }

    // ดึงสมาชิกทั้งหมด จัดกลุ่มเป็น $grouped[ชื่อประเทศ][ชื่อกีฬา][] = แถว
    public static function getGrouped($country = '', $sport = '')
    {
        require("../connection_connect.php");

        $sql = "SELECT m.id, m.passport_id, m.type, m.fname, m.lname, m.gender,
                       m.date_in, m.date_out,
                       t.country_id, t.sport_id,
                       c.name AS country_name, s.name AS sport_name,
                       (SELECT GROUP_CONCAT(sc.name ORDER BY sc.id SEPARATOR ', ')
                        FROM competitionat ca
                        JOIN sportcategory sc ON sc.id = ca.sport_category_id
                        WHERE ca.member_id = m.id) AS categories,
                       (SELECT GROUP_CONCAT(ca2.sport_category_id)
                        FROM competitionat ca2
                        WHERE ca2.member_id = m.id) AS category_ids
                FROM members m
                JOIN teams t   ON t.id = m.team_id
                JOIN country c ON c.id = t.country_id
                JOIN sports s  ON s.id = t.sport_id";

        $where = [];
        $types = '';
        $params = [];

        if ($country !== '') {
            $where[] = "t.country_id = ?";
            $types .= 'i';
            $params[] = (int) $country;
        }
        if ($sport !== '') {
            $where[] = "t.sport_id = ?";
            $types .= 'i';
            $params[] = (int) $sport;
        }

        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY c.name, s.id, m.id";

        $stmt = $conn->prepare($sql);
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        require("../connection_close.php");

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[$r['country_name']][$r['sport_name']][] = [
                'id' => $r['id'],
                'passport_id' => $r['passport_id'],
                'type' => $r['type'],
                'fname' => $r['fname'],
                'lname' => $r['lname'],
                'gender' => $r['gender'],
                'country_id' => $r['country_id'],
                'sport_id' => $r['sport_id'],
                'date_in' => $r['date_in'],
                'date_out' => $r['date_out'],
                'categories' => $r['categories'],
                'category_ids' => $r['category_ids'] ? array_map('intval', explode(',', $r['category_ids'])) : [],
            ];
        }
        return $grouped;
    }

    // เพิ่มสมาชิกใหม่ (payment_status และ status ใช้ค่า default ของตาราง)
    public static function add($d)
    {
        require("../connection_connect.php");
        $result = self::save($conn, $d, 0);
        require("../connection_close.php");
        return $result;
    }

    // แก้ไขสมาชิก
    public static function update($id, $d)
    {
        require("../connection_connect.php");
        $result = self::save($conn, $d, (int) $id);
        require("../connection_close.php");
        return $result;
    }

    // ลบสมาชิก (ถ้ามีข้อมูลอื่นอ้างอิงอยู่ จะลบไม่ได้)
    public static function delete($id)
    {
        require("../connection_connect.php");
        try {
            $id = (int) $id;
            $conn->begin_transaction();
            $stmt = $conn->prepare("DELETE FROM competitionat WHERE member_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt = $conn->prepare("DELETE FROM members WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $conn->commit();
            $result = 'deleted';
        } catch (Throwable $e) {
            $conn->rollback();
            $result = 'inuse';
        }
        require("../connection_close.php");
        return $result;
    }

    // ใช้ร่วมกันทั้ง add / update ($id = 0 คือเพิ่มใหม่)
    private static function save($conn, $d, $id)
    {
        $passport = trim($d['passport_id'] ?? '');
        $type = $d['type'] ?? '';
        $fname = trim($d['fname'] ?? '');
        $lname = trim($d['lname'] ?? '');
        $gender = $d['gender'] ?? '';
        $country = (int) ($d['country_id'] ?? 0);
        $sport = (int) ($d['sport_id'] ?? 0);
        $dateIn = ($d['date_in'] ?? '') !== '' ? $d['date_in'] : null;
        $dateOut = ($d['date_out'] ?? '') !== '' ? $d['date_out'] : null;
        $catIds = array_unique(array_filter(array_map('intval', (array) ($d['category_ids'] ?? []))));

        if (
            $passport === '' || $fname === '' || $lname === ''
            || !in_array($type, ['athlete', 'staff', 'official'], true)
            || !in_array($gender, ['male', 'female'], true)
            || $country <= 0 || $sport <= 0
        ) {
            return 'invalid';
        }

        // หา team จาก ประเทศ + กีฬา
        $stmt = $conn->prepare("SELECT id FROM teams WHERE country_id = ? AND sport_id = ?");
        $stmt->bind_param("ii", $country, $sport);
        $stmt->execute();
        $team = $stmt->get_result()->fetch_assoc();
        if (!$team) {
            return 'noteam';
        }
        $teamId = (int) $team['id'];

        // passport ห้ามซ้ำ
        $stmt = $conn->prepare("SELECT id FROM members WHERE passport_id = ? AND id <> ?");
        $stmt->bind_param("si", $passport, $id);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            return 'dup';
        }

        // category ต้องเป็นของกีฬาที่เลือกเท่านั้น
        $stmt = $conn->prepare("SELECT id FROM sportcategory WHERE sport_id = ?");
        $stmt->bind_param("i", $sport);
        $stmt->execute();
        $valid = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id');
        $catIds = array_values(array_intersect($catIds, array_map('intval', $valid)));

        $conn->begin_transaction();

        if ($id === 0) {
            $stmt = $conn->prepare("INSERT INTO members
                (passport_id, type, fname, lname, team_id, gender, date_in, date_out)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssisss", $passport, $type, $fname, $lname, $teamId, $gender, $dateIn, $dateOut);
            $stmt->execute();
            $memberId = $conn->insert_id;
            self::saveCategories($conn, $memberId, $catIds);
            $conn->commit();
            return 'added';
        }

        $stmt = $conn->prepare("UPDATE members
            SET passport_id = ?, type = ?, fname = ?, lname = ?, team_id = ?,
                gender = ?, date_in = ?, date_out = ?
            WHERE id = ?");
        $stmt->bind_param("ssssisssi", $passport, $type, $fname, $lname, $teamId, $gender, $dateIn, $dateOut, $id);
        $stmt->execute();
        self::saveCategories($conn, $id, $catIds);
        $conn->commit();
        return 'updated';
    }

    // บันทึก category ของสมาชิก (ลบของเดิมแล้วใส่ใหม่)
    private static function saveCategories($conn, $memberId, $catIds)
    {
        $stmt = $conn->prepare("DELETE FROM competitionat WHERE member_id = ?");
        $stmt->bind_param("i", $memberId);
        $stmt->execute();

        $stmt = $conn->prepare("INSERT INTO competitionat (sport_category_id, member_id) VALUES (?, ?)");
        foreach ($catIds as $cid) {
            $stmt->bind_param("ii", $cid, $memberId);
            $stmt->execute();
        }
    }
}
?>