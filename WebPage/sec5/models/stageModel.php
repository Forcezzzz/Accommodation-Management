<?php
class Stage
{
    public static function getAllNested($name = '')
    {
        require("../connection_connect.php");

        $sql = "SELECT s.id AS sport_id, s.name AS sport_name, s.image_path,
               c.id AS category_id, c.name AS category_name,
               st.id AS stage_id, st.name AS stage_name,
               st.start_date, st.end_date, st.count_team,
               (SELECT GROUP_CONCAT(a.name ORDER BY a.name SEPARATOR '||')
                  FROM sportarena sa
                  JOIN arena a ON a.id = sa.arena_id
                 WHERE sa.stage_id = st.id) AS arena_names,
               (SELECT GROUP_CONCAT(sa.arena_id ORDER BY a.name SEPARATOR ',')
                  FROM sportarena sa
                  JOIN arena a ON a.id = sa.arena_id
                 WHERE sa.stage_id = st.id) AS arena_ids,
               (SELECT COUNT(*) FROM slot sl WHERE sl.stage_id = st.id) AS slot_count,
               (SELECT COUNT(*) FROM slot sl WHERE sl.stage_id = st.id AND sl.team_id IS NOT NULL) AS team_in_slot,
               (SELECT COUNT(*) FROM payment p JOIN slot sl ON sl.id = p.slot_id WHERE sl.stage_id = st.id)
             + (SELECT COUNT(*) FROM slotdate sd JOIN slot sl ON sl.id = sd.slot_id WHERE sl.stage_id = st.id)
             + (SELECT COUNT(*) FROM lockhotel lh JOIN slot sl ON sl.id = lh.slot_id WHERE sl.stage_id = st.id) AS related_count
        FROM sports s
        LEFT JOIN sportcategory c ON c.sport_id = s.id
        LEFT JOIN stages st ON st.sport_category_id = c.id
        WHERE s.name LIKE ?
           OR c.name LIKE ?
           OR REPLACE(c.name, '_', ' ') LIKE ?
           OR st.name LIKE ?
        ORDER BY s.id, c.id, st.start_date, st.id";

        $like = '%' . addcslashes(trim($name), '%_\\') . '%';
        $stmt = $conn->prepare($sql);
        // ค้นจาก: ชื่อกีฬา / ชื่อประเภท / ชื่อประเภท (แทน _ ด้วยช่องว่าง) / ชื่อ stage
        $stmt->bind_param("ssss", $like, $like, $like, $like);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");

        $sports = [];
        foreach ($rows as $r) {
            $sid = $r['sport_id'];
            if (!isset($sports[$sid])) {
                $sports[$sid] = [
                    'id' => $sid,
                    'name' => $r['sport_name'],
                    'image_path' => $r['image_path'],
                    'categories' => [],
                ];
            }
            $cid = $r['category_id'];
            if ($cid) {
                if (!isset($sports[$sid]['categories'][$cid])) {
                    $sports[$sid]['categories'][$cid] = [
                        'id' => $cid,
                        'name' => $r['category_name'],
                        'stages' => [],
                    ];
                }
                if ($r['stage_id']) {
                    $sports[$sid]['categories'][$cid]['stages'][] = [
                        'id' => $r['stage_id'],
                        'name' => $r['stage_name'],
                        'start_date' => $r['start_date'],
                        'end_date' => $r['end_date'],
                        'count_team' => (int) $r['count_team'],
                        'slot_count' => (int) $r['slot_count'],
                        'team_in_slot' => (int) $r['team_in_slot'],
                        'related_count' => (int) $r['related_count'],
                        'arenas' => $r['arena_names'] ? explode('||', $r['arena_names']) : [],
                        'arena_ids' => $r['arena_ids'] ? array_map('intval', explode(',', $r['arena_ids'])) : [],
                    ];
                }
            }
        }
        return $sports;
    }

    private static function nullIfEmpty($v)
    {
        return $v === '' ? null : $v;
    }

    // รายชื่อสนามทั้งหมด (ใช้ทำ checkbox ในฟอร์ม Add / Edit)
    public static function getAllArenas()
    {
        require("../connection_connect.php");
        $rows = $conn->query("SELECT id, name FROM arena ORDER BY name")->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");
        return $rows;
    }

    // ตั้งสนามของ stage ใหม่ทั้งชุด: ลบของเดิมแล้วใส่ตามที่เลือก
    private static function saveArenas($conn, $stage_id, $arena_ids)
    {
        $del = $conn->prepare("DELETE FROM sportarena WHERE stage_id = ?");
        $del->bind_param("i", $stage_id);
        $del->execute();

        $ids = array_unique(array_filter(array_map('intval', (array) $arena_ids)));
        if (!$ids) {
            return;
        }
        $ins = $conn->prepare("INSERT INTO sportarena (stage_id, arena_id) VALUES (?, ?)");
        foreach ($ids as $arena_id) {
            $ins->bind_param("ii", $stage_id, $arena_id);
            $ins->execute();
        }
    }

    public static function add($category_id, $name, $start, $end, $count_team, $arena_ids = [])
    {
        require("../connection_connect.php");
        $start = self::nullIfEmpty($start);
        $end = self::nullIfEmpty($end);
        try {
            $conn->begin_transaction();
            $stmt = $conn->prepare("INSERT INTO stages (name, start_date, end_date, count_team, sport_category_id)
                                    VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssii", $name, $start, $end, $count_team, $category_id);
            $stmt->execute();
            self::saveArenas($conn, $conn->insert_id, $arena_ids);
            $conn->commit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            require("../connection_close.php");
            header("Location:index.php?controller=stage&action=home&error=save_failed");
            exit;
        }
        require("../connection_close.php");
        header("Location:index.php?controller=stage&action=home");
        exit;
    }

    public static function edit($id, $name, $start, $end, $count_team, $arena_ids = [])
    {
        require("../connection_connect.php");
        $start = self::nullIfEmpty($start);
        $end = self::nullIfEmpty($end);
        try {
            $conn->begin_transaction();
            $stmt = $conn->prepare("UPDATE stages SET name = ?, start_date = ?, end_date = ?, count_team = ?
                                    WHERE id = ?");
            $stmt->bind_param("sssii", $name, $start, $end, $count_team, $id);
            $stmt->execute();
            self::saveArenas($conn, (int) $id, $arena_ids);
            $conn->commit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            require("../connection_close.php");
            header("Location:index.php?controller=stage&action=home&error=save_failed");
            exit;
        }
        require("../connection_close.php");
        header("Location:index.php?controller=stage&action=home");
        exit;
    }

    public static function remove($id)
    {
        require("../connection_connect.php");
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn->begin_transaction();
            // ลบลูกของ slot ของ stage นี้ก่อน (ผู้ใช้ยืนยันในหน้าเว็บแล้ว)
            // 1) checkinLog ที่ผูกกับ slotDate ของ slot เหล่านี้
            $q = $conn->prepare("DELETE cl FROM checkinlog cl
                                 JOIN slotdate sd ON sd.id = cl.slot_date_id
                                 JOIN slot s ON s.id = sd.slot_id
                                 WHERE s.stage_id = ?");
            $q->bind_param("i", $id);
            $q->execute();
            // 2) lockHotel ที่ผูกกับ slot หรือ slotDate ของ slot เหล่านี้
            $q = $conn->prepare("DELETE lh FROM lockhotel lh
                                 LEFT JOIN slot s1 ON s1.id = lh.slot_id
                                 LEFT JOIN slotdate sd ON sd.id = lh.slot_date_id
                                 LEFT JOIN slot s2 ON s2.id = sd.slot_id
                                 WHERE s1.stage_id = ? OR s2.stage_id = ?");
            $q->bind_param("ii", $id, $id);
            $q->execute();
            // 3) slotDate
            $q = $conn->prepare("DELETE sd FROM slotdate sd
                                 JOIN slot s ON s.id = sd.slot_id
                                 WHERE s.stage_id = ?");
            $q->bind_param("i", $id);
            $q->execute();
            // 4) payment
            $q = $conn->prepare("DELETE p FROM payment p
                                 JOIN slot s ON s.id = p.slot_id
                                 WHERE s.stage_id = ?");
            $q->bind_param("i", $id);
            $q->execute();
            // 5) slot อื่นที่ชี้ next_slot_id มาหา slot ที่จะลบ -> เคลียร์เป็น NULL (ไม่ลบ slot ของ stage อื่น)
            $q = $conn->prepare("UPDATE slot o
                                 JOIN slot s ON s.id = o.next_slot_id
                                 SET o.next_slot_id = NULL
                                 WHERE s.stage_id = ?");
            $q->bind_param("i", $id);
            $q->execute();
            // 6) slot ของ stage นี้
            $q = $conn->prepare("DELETE FROM slot WHERE stage_id = ?");
            $q->bind_param("i", $id);
            $q->execute();
            // sportArena เป็นแค่ตารางผูกสนาม ลบได้เลย
            $a = $conn->prepare("DELETE FROM sportarena WHERE stage_id = ?");
            $a->bind_param("i", $id);
            $a->execute();
            // ถ้ายังมีอะไรอ้างอิงอยู่ บรรทัดนี้จะ error แล้ว rollback
            $s = $conn->prepare("DELETE FROM stages WHERE id = ?");
            $s->bind_param("i", $id);
            $s->execute();
            $conn->commit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            require("../connection_close.php");
            header("Location:index.php?controller=stage&action=home&error=in_use");
            exit;
        }
        require("../connection_close.php");
        header("Location:index.php?controller=stage&action=home");
        exit;
    }
}
?>