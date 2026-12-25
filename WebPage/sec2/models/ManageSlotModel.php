<?php
/**
 * ManageSlotModel — จัดการ "slot" (ตาราง slot)
 * 1 slot = ที่นั่งของ 1 ทีมใน 1 รอบ (stage) สร้างไว้ล่วงหน้าตามจำนวนทีมของรอบ
 * team_id ว่าง = ยังไม่รู้ว่าทีมไหนจะได้ slot นี้
 */
class ManageSlotModel {

    // ------------------------------------------------------------------
    // ข้อมูลประเภทกีฬาและรอบแข่ง
    // ------------------------------------------------------------------

    /** ประเภทกีฬาทั้งหมด พร้อมชื่อกีฬา quota และจำนวนประเภทของกีฬานั้น */
    public static function getCategories(): array {
        $conn = sec2_db();
        $rows = $conn->query(
            "SELECT sc.id AS category_id, sc.name AS category_name,
                    s.id AS sport_id, s.name AS sport_name, s.people_count_quota AS quota,
                    (SELECT COUNT(*) FROM sportcategory x WHERE x.sport_id = s.id) AS category_count,
                    (SELECT COUNT(*) FROM stages st WHERE st.sport_category_id = sc.id) AS stage_count
             FROM sportcategory sc
             INNER JOIN sports s ON s.id = sc.sport_id
             ORDER BY s.name ASC, sc.id ASC"
        )->fetch_all(MYSQLI_ASSOC);
        $conn->close();
        return $rows;
    }

    public static function getCategory(int $id): ?array {
        foreach (self::getCategories() as $c) {
            if ((int)$c['category_id'] === $id) return $c;
        }
        return null;
    }

    /** จำนวนคนต่อ slot ที่ระบบเสนอ = quota ของกีฬา ÷ จำนวนประเภท (ปัดขึ้น) */
    public static function suggestedPeople(array $cat): int {
        $n = max(1, (int)$cat['category_count']);
        return max(1, (int)ceil((int)$cat['quota'] / $n));
    }

    /**
     * รอบแข่งของประเภทกีฬา เรียงตามวัน พร้อมโซน สนาม จำนวน slot และค่าที่ระบบเสนอ
     */
    public static function getStages(int $categoryId): array {
        $conn = sec2_db();
        $st = $conn->prepare(
            "SELECT st.id AS stage_id, st.name AS stage_name, st.start_date, st.end_date, st.count_team,
                    (SELECT GROUP_CONCAT(DISTINCT CONCAT(z.id, ':', z.name) SEPARATOR '|')
                       FROM sportarena sa INNER JOIN arena a ON a.id = sa.arena_id INNER JOIN zone z ON z.id = a.zone_id
                      WHERE sa.stage_id = st.id) AS zones_raw,
                    (SELECT GROUP_CONCAT(DISTINCT a.name SEPARATOR ', ')
                       FROM sportarena sa INNER JOIN arena a ON a.id = sa.arena_id
                      WHERE sa.stage_id = st.id) AS arenas,
                    (SELECT COUNT(*) FROM slot s WHERE s.stage_id = st.id) AS seats,
                    (SELECT COUNT(*) FROM slot s WHERE s.stage_id = st.id AND s.team_id IS NOT NULL) AS seats_team,
                    (SELECT COUNT(DISTINCT s.id) FROM slot s INNER JOIN slotdate sd ON sd.slot_id = s.id
                      WHERE s.stage_id = st.id) AS seats_booked
             FROM stages st
             WHERE st.sport_category_id = ?
             ORDER BY st.start_date ASC, st.id ASC"
        );
        $st->bind_param('i', $categoryId);
        $st->execute();
        $stages = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();

        // slot แยกตามโซน
        $st = $conn->prepare(
            "SELECT s.stage_id, s.zone_id, z.name AS zone_name, COUNT(*) AS n
             FROM slot s
             INNER JOIN stages st ON st.id = s.stage_id
             LEFT JOIN zone z ON z.id = s.zone_id
             WHERE st.sport_category_id = ?
             GROUP BY s.stage_id, s.zone_id, z.name"
        );
        $st->bind_param('i', $categoryId);
        $st->execute();
        $perZone = [];
        foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $perZone[(int)$r['stage_id']][] = $r;
        }
        $st->close();

        // รายการ slot ของทุกรอบ (ไว้แสดงและลบในหน้า Manage Slot)
        $st = $conn->prepare(
            "SELECT s.id AS slot_id, s.stage_id, s.seat_no, z.name AS zone_name, c.name AS country_name,
                    EXISTS(SELECT 1 FROM slotdate sd WHERE sd.slot_id = s.id) AS booked
             FROM slot s
             INNER JOIN stages st ON st.id = s.stage_id
             LEFT JOIN zone z ON z.id = s.zone_id
             LEFT JOIN teams t ON t.id = s.team_id
             LEFT JOIN country c ON c.id = t.country_id
             WHERE st.sport_category_id = ?
             ORDER BY s.seat_no, s.id"
        );
        $st->bind_param('i', $categoryId);
        $st->execute();
        $slotList = [];
        foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $slotList[(int)$r['stage_id']][] = $r;
        $st->close();
        $conn->close();

        foreach ($stages as &$s) {
            $s['slot_list'] = $slotList[(int)$s['stage_id']] ?? [];
            $s['zones'] = [];
            foreach (array_filter(explode('|', (string)$s['zones_raw'])) as $z) {
                [$zid, $zname] = explode(':', $z, 2);
                $s['zones'][(int)$zid] = $zname;
            }
            $s['seats_per_zone'] = $perZone[(int)$s['stage_id']] ?? [];

            // ค่าที่ระบบเสนอ (แอดมินแก้เองได้)
            // เช็กอิน: รอบแรก = 1 วันก่อนแข่ง · รอบถัดไป = max(วันจบรอบก่อน + 1, วันแข่ง − 1)
            //   รอบติดกัน (เช่น QF 20 → SF 21) จึงต่อกันพอดี ไม่จองคืนเดียวกันซ้อน 2 ที่
            $prevEnd = null;
            foreach ($stages as $o) {
                if ($o['end_date'] < $s['start_date'] && ($prevEnd === null || $o['end_date'] > $prevEnd)) $prevEnd = $o['end_date'];
            }
            $s['suggest_checkin']  = $prevEnd
                ? max(sec2_add_days($prevEnd, 1), sec2_add_days($s['start_date'], -1))
                : sec2_add_days($s['start_date'], -1);
            $s['suggest_checkout'] = sec2_add_days($s['end_date'], 1);
            $s['next_stage'] = null;
            foreach ($stages as $o) {
                if ($o['start_date'] > $s['end_date'] && ($s['next_stage'] === null || $o['start_date'] < $s['next_stage']['start_date'])) {
                    $s['next_stage'] = ['stage_name' => $o['stage_name'], 'start_date' => $o['start_date']];
                }
            }
            $s['suggest_lock_to'] = $s['next_stage']
                ? max($s['suggest_checkout'], sec2_add_days($s['next_stage']['start_date'], -1))
                : $s['suggest_checkout'];
        }
        unset($s);
        return $stages;
    }

    public static function getStage(int $stageId): ?array {
        $conn = sec2_db();
        $st = $conn->prepare("SELECT sport_category_id FROM stages WHERE id = ?");
        $st->bind_param('i', $stageId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        $conn->close();
        if (!$row) return null;
        foreach (self::getStages((int)$row['sport_category_id']) as $s) {
            if ((int)$s['stage_id'] === $stageId) {
                $s['sport_category_id'] = (int)$row['sport_category_id'];
                return $s;
            }
        }
        return null;
    }

    // ------------------------------------------------------------------
    // สร้าง / ลบ slot (หน้า Manage Slot)
    // ------------------------------------------------------------------

    public static function createSeats(int $stageId, int $zoneId, int $count): array {
        $stage = self::getStage($stageId);
        if (!$stage) return [false, 'ไม่พบรอบแข่งขันที่เลือก'];
        if ($count < 1 || $count > 64) return [false, 'จำนวน slot ต้องอยู่ระหว่าง 1–64'];
        if (!isset($stage['zones'][$zoneId])) {
            return [false, 'โซนที่เลือกไม่ใช่โซนของสนามในรอบนี้ (รอบนี้แข่งที่: ' . implode(', ', $stage['zones']) . ')'];
        }

        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $st = $conn->prepare("SELECT COALESCE(MAX(seat_no), 0) AS m FROM slot WHERE stage_id = ? FOR UPDATE");
            $st->bind_param('i', $stageId);
            $st->execute();
            $next = (int)$st->get_result()->fetch_assoc()['m'] + 1;
            $st->close();

            $st = $conn->prepare("INSERT INTO slot (team_id, stage_id, zone_id, seat_no, match_status, next_slot_id) VALUES (NULL, ?, ?, ?, 'pending', NULL)");
            for ($i = 0; $i < $count; $i++) {
                $no = $next + $i;
                $st->bind_param('iii', $stageId, $zoneId, $no);
                $st->execute();
            }
            $st->close();
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            $conn->close();
            return [false, 'สร้าง slot ไม่สำเร็จ: ' . $e->getMessage()];
        }
        $conn->close();

        $total = (int)$stage['seats'] + $count;
        $msg = sprintf('สร้าง %d slot ในรอบ %s โซน %s แล้ว (รวม %d slot)', $count, $stage['stage_name'], $stage['zones'][$zoneId], $total);
        if ($total > (int)$stage['count_team']) {
            $msg .= sprintf("\nเตือน: จำนวน slot (%d) มากกว่าจำนวนทีมของรอบ (%d)", $total, $stage['count_team']);
        }
        return [true, $msg];
    }

    /** ลบได้เฉพาะ slot ที่ยังไม่มีทีม ไม่มีการจอง และไม่มีการชำระเงิน */
    public static function deleteSeat(int $slotId): array {
        $conn = sec2_db();
        try {
            $st = $conn->prepare(
                "SELECT s.team_id,
                        (SELECT COUNT(*) FROM slotdate sd WHERE sd.slot_id = s.id) AS bookings
                 FROM slot s WHERE s.id = ?"
            );
            $st->bind_param('i', $slotId);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$row) throw new RuntimeException('ไม่พบ slot');
            if ($row['team_id'] !== null) throw new RuntimeException('slot นี้มีทีมแล้ว เอาทีมออกก่อนจึงจะลบได้');
            if ((int)$row['bookings'] > 0) throw new RuntimeException('slot นี้มีการจองแล้ว ยกเลิกการจองก่อนจึงจะลบได้');

            $conn->begin_transaction();
            $st = $conn->prepare("UPDATE slot SET next_slot_id = NULL WHERE next_slot_id = ?");
            $st->bind_param('i', $slotId);
            $st->execute();
            $st->close();
            $st = $conn->prepare("DELETE FROM slot WHERE id = ?");
            $st->bind_param('i', $slotId);
            $st->execute();
            $st->close();
            $conn->commit();
            $conn->close();
            return [true, 'ลบ slot แล้ว'];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            $msg = $e instanceof mysqli_sql_exception ? 'ลบไม่ได้ เพราะ slot ถูกใช้อยู่ (เช่น มีการชำระเงิน)' : $e->getMessage();
            return [false, $msg];
        }
    }

    /** ลบ slot ที่ยังว่าง (ไม่มีทีม ไม่มีการจอง) ทั้งหมดของรอบ */
    public static function deleteEmptySlots(int $stageId): array {
        $conn = sec2_db();
        try {
            $st = $conn->prepare("SELECT s.id FROM slot s WHERE s.stage_id = ? AND s.team_id IS NULL
                                  AND NOT EXISTS (SELECT 1 FROM slotdate sd WHERE sd.slot_id = s.id)");
            $st->bind_param('i', $stageId);
            $st->execute();
            $ids = array_column($st->get_result()->fetch_all(MYSQLI_ASSOC), 'id');
            $st->close();
            $conn->close();
        } catch (Throwable $e) {
            $conn->close();
            return [false, $e->getMessage()];
        }
        if (!$ids) return [false, 'รอบนี้ไม่มี slot ว่างให้ลบ (slot ที่มีทีมหรือจองแล้วต้องเอาทีมออก/ยกเลิกการจองก่อน)'];
        $n = 0;
        foreach ($ids as $id) { [$ok] = self::deleteSeat((int)$id); if ($ok) $n++; }
        return [true, "ลบ slot ว่าง $n อันแล้ว"];
    }
}
