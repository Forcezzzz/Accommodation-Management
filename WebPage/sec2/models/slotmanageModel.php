<?php
/**
 * SlotModel — จัดการ "slot" (ตาราง slot)
 * 1 slot = ที่นั่งของ 1 ทีมใน 1 รอบ (stage) สร้างไว้ล่วงหน้าตามจำนวนทีมของรอบ
 * team_id ว่าง = ยังไม่รู้ว่าทีมไหนจะได้ slot นี้
 */
class SlotModel {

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

    // ------------------------------------------------------------------
    // slot ของรอบ + ทีม + การจอง (หน้า Manage Slot Teams)
    // ------------------------------------------------------------------

    public static function getSeats(int $stageId): array {
        $conn = sec2_db();
        $st = $conn->prepare(
            "SELECT s.id AS slot_id, s.seat_no, s.zone_id, z.name AS zone_name, s.match_status, s.team_id,
                    c.id AS country_id, c.name AS country_name,
                    sd.id AS slot_date_id, sd.checkin_date, sd.checkout_date,
                    sd.realquantity_person AS people, sd.realquantity_room AS rooms,
                    lh.extend_to_date, a.id AS acc_id, a.name AS acc_name,
                    (SELECT COUNT(*) FROM slotdate x WHERE x.slot_id = s.id) AS booking_count
             FROM slot s
             LEFT JOIN zone z ON z.id = s.zone_id
             LEFT JOIN teams t ON t.id = s.team_id
             LEFT JOIN country c ON c.id = t.country_id
             LEFT JOIN slotdate sd ON sd.id = (SELECT MIN(y.id) FROM slotdate y WHERE y.slot_id = s.id)
             LEFT JOIN lockhotel lh ON lh.slot_date_id = sd.id
             LEFT JOIN accommodation a ON a.id = sd.accommodation_id
             WHERE s.stage_id = ?
             ORDER BY s.seat_no ASC, s.id ASC"
        );
        $st->bind_param('i', $stageId);
        $st->execute();
        $seats = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();

        // ตัวช่วยตัดสินใจ: ประเทศเดียวกันพักโรงแรมไหนในโซนเดียวกัน ช่วงวันทับกัน (ไม่นับ slot นี้)
        $st = $conn->prepare(
            "SELECT s.id AS slot_id, GROUP_CONCAT(DISTINCT a2.name ORDER BY a2.name SEPARATOR ', ') AS hotels
             FROM slot s
             INNER JOIN teams t ON t.id = s.team_id
             INNER JOIN slotdate sd ON sd.slot_id = s.id
             INNER JOIN accommodation a ON a.id = sd.accommodation_id
             INNER JOIN slotdate sd2 ON sd2.slot_id IS NOT NULL AND sd2.slot_id <> s.id
             INNER JOIN slot s2 ON s2.id = sd2.slot_id
             INNER JOIN teams t2 ON t2.id = s2.team_id AND t2.country_id = t.country_id
             INNER JOIN accommodation a2 ON a2.id = sd2.accommodation_id AND a2.zone_id = a.zone_id
             WHERE s.stage_id = ?
               AND sd2.checkin_date < sd.checkout_date AND sd2.checkout_date > sd.checkin_date
             GROUP BY s.id"
        );
        $st->bind_param('i', $stageId);
        $st->execute();
        $hints = [];
        foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $hints[(int)$r['slot_id']] = $r['hotels'];
        $st->close();
        $conn->close();

        foreach ($seats as &$s) {
            $s['country_hotels'] = $hints[(int)$s['slot_id']] ?? null;
            $s['hold_end'] = $s['slot_date_id'] ? sec2_hold_end($s) : null;
        }
        unset($s);
        return $seats;
    }

    /** ทีมของกีฬาเดียวกับรอบนี้ + สถานะว่าอยู่ในรอบนี้แล้วไหม / ชนะรอบก่อนไหม */
    public static function getTeamsForStage(int $stageId): array {
        $conn = sec2_db();
        $st = $conn->prepare(
            "SELECT t.id AS team_id, c.name AS country_name,
                    EXISTS(SELECT 1 FROM slot x WHERE x.stage_id = st.id AND x.team_id = t.id) AS in_stage,
                    EXISTS(SELECT 1 FROM slot p INNER JOIN stages pst ON pst.id = p.stage_id
                            WHERE p.team_id = t.id AND p.match_status = 'win'
                              AND pst.sport_category_id = st.sport_category_id
                              AND pst.end_date < st.start_date) AS won_prev
             FROM stages st
             INNER JOIN sportcategory sc ON sc.id = st.sport_category_id
             INNER JOIN teams t ON t.sport_id = sc.sport_id
             INNER JOIN country c ON c.id = t.country_id
             WHERE st.id = ?
             ORDER BY won_prev DESC, c.name ASC"
        );
        $st->bind_param('i', $stageId);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        $conn->close();
        return $rows;
    }

    /** ข้อมูล slot 1 ตัว พร้อมรอบ/ประเภท/กีฬา */
    private static function seatInfo(mysqli $conn, int $slotId, bool $lock = false): ?array {
        $st = $conn->prepare(
            "SELECT s.*, st.sport_category_id, st.start_date, st.end_date, st.name AS stage_name, sc.sport_id
             FROM slot s
             INNER JOIN stages st ON st.id = s.stage_id
             INNER JOIN sportcategory sc ON sc.id = st.sport_category_id
             WHERE s.id = ?" . ($lock ? " FOR UPDATE" : "")
        );
        $st->bind_param('i', $slotId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row ?: null;
    }

    /** ใส่ทีมลง slot */
    public static function assignTeam(int $slotId, int $teamId, bool $keepHotel = true): array {
        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $seat = self::seatInfo($conn, $slotId, true);
            if (!$seat) throw new RuntimeException('ไม่พบ slot');
            if ($seat['team_id'] !== null) throw new RuntimeException('slot นี้มีทีมอยู่แล้ว เอาทีมเดิมออกก่อน หรือใช้การสลับ slot');

            $st = $conn->prepare("SELECT t.sport_id, c.name AS country_name FROM teams t INNER JOIN country c ON c.id = t.country_id WHERE t.id = ?");
            $st->bind_param('i', $teamId);
            $st->execute();
            $team = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$team) throw new RuntimeException('ไม่พบทีม');
            if ((int)$team['sport_id'] !== (int)$seat['sport_id']) throw new RuntimeException('กีฬาของทีมไม่ตรงกับกีฬาของรอบนี้');

            $st = $conn->prepare("SELECT COUNT(*) AS n FROM slot WHERE stage_id = ? AND team_id = ?");
            $st->bind_param('ii', $seat['stage_id'], $teamId);
            $st->execute();
            if ((int)$st->get_result()->fetch_assoc()['n'] > 0) throw new RuntimeException('ทีมนี้มี slot ในรอบนี้แล้ว');
            $st->close();

            // ให้ทีมอยู่โรงแรมเดิมต่อจากรอบก่อน (ถ้าทำได้)
            $hotelNote = '';
            if ($keepHotel) {
                [$slotId, $hotelNote] = self::preferSameHotel($conn, $seat, $teamId);
                if ((int)$slotId !== (int)$seat['id']) $seat = self::seatInfo($conn, $slotId, true);
            }

            $st = $conn->prepare("UPDATE slot SET team_id = ?, match_status = 'pending' WHERE id = ?");
            $st->bind_param('ii', $teamId, $slotId);
            $st->execute();
            $st->close();

            // ผูก next_slot_id ของ slot รอบก่อนหน้าที่ทีมนี้ชนะ (ประเภทเดียวกัน) ให้ชี้มาที่ slot นี้
            $st = $conn->prepare(
                "SELECT p.id FROM slot p INNER JOIN stages pst ON pst.id = p.stage_id
                 WHERE p.team_id = ? AND p.match_status = 'win' AND pst.sport_category_id = ? AND pst.end_date < ?
                 ORDER BY pst.end_date DESC, p.id DESC LIMIT 1"
            );
            $st->bind_param('iis', $teamId, $seat['sport_category_id'], $seat['start_date']);
            $st->execute();
            $prev = $st->get_result()->fetch_assoc();
            $st->close();
            if ($prev) {
                $st = $conn->prepare("UPDATE slot SET next_slot_id = ? WHERE id = ?");
                $st->bind_param('ii', $slotId, $prev['id']);
                $st->execute();
                $st->close();
            }

            // เตือน: ทีมเดียวกันมีที่พักทับวันกันในโซนเดียวกันอยู่แล้ว (สต๊าฟชุดเดียวกัน ควรรวมโรงแรม)
            $warn = '';
            $st = $conn->prepare(
                "SELECT GROUP_CONCAT(DISTINCT a2.name SEPARATOR ', ') AS hotels
                 FROM slotdate sd
                 INNER JOIN accommodation a ON a.id = sd.accommodation_id
                 INNER JOIN slotdate sd2 ON sd2.slot_id <> sd.slot_id
                 INNER JOIN slot s2 ON s2.id = sd2.slot_id AND s2.team_id = ?
                 INNER JOIN accommodation a2 ON a2.id = sd2.accommodation_id AND a2.zone_id = a.zone_id
                 WHERE sd.slot_id = ?
                   AND sd2.checkin_date < sd.checkout_date AND sd2.checkout_date > sd.checkin_date"
            );
            $st->bind_param('ii', $teamId, $slotId);
            $st->execute();
            $dup = $st->get_result()->fetch_assoc();
            $st->close();
            if ($dup && $dup['hotels']) {
                $warn = "\nเตือน: ทีมนี้มีที่พักช่วงเดียวกันในโซนนี้อยู่แล้วที่ " . $dup['hotels'] . ' (ใช้สต๊าฟชุดเดียวกัน ควรสลับ slot ให้อยู่โรงแรมเดียวกัน)';
            }

            $conn->commit();
            $conn->close();
            return [true, 'ใส่ทีม ' . $team['country_name'] . ' ลง slot #' . $seat['seat_no'] . ' แล้ว' . $hotelNote . $warn];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }

    // ------------------------------------------------------------------
    // ให้ทีมอยู่โรงแรมเดิมข้ามรอบ
    // ------------------------------------------------------------------

    /** การจองล่าสุดของทีมในรอบก่อนหน้า (ประเภทเดียวกัน) */
    private static function previousBooking(mysqli $conn, int $teamId, int $categoryId, string $beforeDate): ?array {
        $st = $conn->prepare(
            "SELECT sd.id, sd.accommodation_id AS acc_id, a.name AS acc_name, a.zone_id
             FROM slotdate sd
             INNER JOIN slot s ON s.id = sd.slot_id
             INNER JOIN stages st ON st.id = s.stage_id
             INNER JOIN accommodation a ON a.id = sd.accommodation_id
             WHERE s.team_id = ? AND st.sport_category_id = ? AND st.end_date < ?
             ORDER BY st.end_date DESC, sd.checkin_date ASC LIMIT 1"
        );
        $st->bind_param('iis', $teamId, $categoryId, $beforeDate);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row ?: null;
    }

    /** การจองหลักของ slot (ตัวที่เช็กอินแรกสุด) */
    private static function mainBooking(mysqli $conn, int $slotId): ?array {
        $st = $conn->prepare(
            "SELECT sd.id, sd.accommodation_id AS acc_id, a.name AS acc_name, a.zone_id, sd.checkin_date,
                    sd.realquantity_person AS people,
                    GREATEST(sd.checkout_date, COALESCE(lh.extend_to_date, sd.checkout_date)) AS hold_end
             FROM slotdate sd
             INNER JOIN accommodation a ON a.id = sd.accommodation_id
             LEFT JOIN lockhotel lh ON lh.slot_date_id = sd.id
             WHERE sd.slot_id = ? ORDER BY sd.checkin_date ASC, sd.id ASC LIMIT 1"
        );
        $st->bind_param('i', $slotId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row ?: null;
    }

    /** ย้ายการจองของ slot ไปโรงแรม $accId (ต้องโซนเดียวกันและที่ว่างพอ) คืนข้อความ หรือ null ถ้าย้ายไม่ได้ */
    private static function relocate(mysqli $conn, array $booking, array $target, string &$why): bool {
        if ((int)$target['zone_id'] !== (int)$booking['zone_id']) { $why = $target['acc_name'] . ' อยู่คนละโซนกับสนามรอบนี้'; return false; }
        // จ่ายมัดจำการจองนี้ให้โรงแรมเดิมไปแล้ว → ห้ามย้าย (เงินจะไปผิดโรงแรม)
        try {
            $st = $conn->prepare("SELECT COUNT(*) AS n FROM payment WHERE slot_date_id = ?");
            $st->bind_param('i', $booking['id']);
            $st->execute();
            $paid = (int)$st->get_result()->fetch_assoc()['n'];
            $st->close();
        } catch (Throwable $e) { $paid = 0; } // ยังไม่ได้รัน migration ของ sec4
        if ($paid > 0) { $why = "จ่ายมัดจำการจองนี้ให้ {$booking['acc_name']} ไปแล้ว ย้ายโรงแรมไม่ได้"; return false; }
        $st = $conn->prepare("SELECT capacity FROM accommodation WHERE id = ? FOR UPDATE");
        $st->bind_param('i', $target['acc_id']);
        $st->execute();
        $cap = (int)$st->get_result()->fetch_assoc()['capacity'];
        $st->close();
        [$free, $date] = BookingModel::minFree($conn, (int)$target['acc_id'], $cap, $booking['checkin_date'], $booking['hold_end']);
        if ($free < (int)$booking['people']) { $why = sprintf('%s คืนวันที่ %s ว่าง %d คน ไม่พอ %d คน', $target['acc_name'], $date, max(0, $free), $booking['people']); return false; }
        $st = $conn->prepare("UPDATE slotdate SET accommodation_id = ?, realquantity_room = 0 WHERE id = ?");
        $st->bind_param('ii', $target['acc_id'], $booking['id']);
        $st->execute(); $st->close();
        $st = $conn->prepare("UPDATE lockhotel SET accommodation_id = ?, quantity_room = 0 WHERE slot_date_id = ?");
        $st->bind_param('ii', $target['acc_id'], $booking['id']);
        $st->execute(); $st->close();
        return true;
    }

    /**
     * ตอนใส่ทีมลง slot: ถ้ารอบก่อนทีมพักโรงแรม H
     *   1) มี slot ว่างในรอบนี้ที่จองไว้ที่ H → ใช้ slot นั้นแทน
     *   2) ไม่มี → ย้ายการจองของ slot นี้ไป H (ถ้าโซนเดียวกันและ H ว่างพอ)
     *   3) ไม่ได้ทั้งคู่ → ทีมย้ายไปโรงแรมของ slot นี้ (แจ้งเหตุผล)
     * @return array [slot_id ที่จะใช้, ข้อความ]
     */
    private static function preferSameHotel(mysqli $conn, array $seat, int $teamId): array {
        $prev = self::previousBooking($conn, $teamId, (int)$seat['sport_category_id'], $seat['start_date']);
        if (!$prev) return [(int)$seat['id'], ''];
        $mine = self::mainBooking($conn, (int)$seat['id']);
        if ($mine && (int)$mine['acc_id'] === (int)$prev['acc_id']) return [(int)$seat['id'], "\nอยู่โรงแรมเดิม ({$prev['acc_name']}) ต่อได้เลย"];

        // 1) slot ว่างอื่นในรอบเดียวกัน "โซนเดียวกัน" ที่จองไว้ที่โรงแรมเดิม
        //    (โซนของ slot = สนามที่ทีมไปแข่ง จึงห้ามข้ามโซนแม้โรงแรมเดิมจะมี slot ว่าง)
        $zoneId = (int)($seat['zone_id'] ?? 0);
        $st = $conn->prepare(
            "SELECT s.id, s.seat_no FROM slot s
             WHERE s.stage_id = ? AND s.team_id IS NULL AND s.id <> ? AND COALESCE(s.zone_id, 0) = ?
               AND (SELECT sd.accommodation_id FROM slotdate sd WHERE sd.slot_id = s.id ORDER BY sd.checkin_date, sd.id LIMIT 1) = ?
             ORDER BY s.seat_no LIMIT 1 FOR UPDATE"
        );
        $st->bind_param('iiii', $seat['stage_id'], $seat['id'], $zoneId, $prev['acc_id']);
        $st->execute();
        $alt = $st->get_result()->fetch_assoc();
        $st->close();
        if ($alt) return [(int)$alt['id'], "\nใช้ slot #{$alt['seat_no']} แทน เพราะจองไว้ที่โรงแรมเดิมของทีม ({$prev['acc_name']})"];

        // 2) ย้ายการจองของ slot นี้ไปโรงแรมเดิม
        if (!$mine) return [(int)$seat['id'], "\nslot นี้ยังไม่ได้จองที่พัก — ตอนจองให้เลือก {$prev['acc_name']} (โรงแรมเดิมของทีม)"];
        $why = '';
        if (self::relocate($conn, $mine, $prev, $why)) {
            return [(int)$seat['id'], "\nย้ายการจองของ slot นี้จาก {$mine['acc_name']} ไป {$prev['acc_name']} (โรงแรมเดิมของทีม) — โรงแรมต้องยืนยันห้องใหม่"];
        }
        return [(int)$seat['id'], "\nอยู่โรงแรมเดิมไม่ได้: $why → ทีมย้ายไป {$mine['acc_name']}"];
    }

    /** ปุ่ม "ย้ายไปโรงแรมเดิมของทีม" สำหรับ slot ที่ใส่ทีมแล้ว */
    public static function keepHotel(int $slotId): array {
        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $seat = self::seatInfo($conn, $slotId, true);
            if (!$seat || $seat['team_id'] === null) throw new RuntimeException('slot นี้ยังไม่มีทีม');
            $prev = self::previousBooking($conn, (int)$seat['team_id'], (int)$seat['sport_category_id'], $seat['start_date']);
            if (!$prev) throw new RuntimeException('ทีมนี้ไม่มีการจองในรอบก่อนหน้า');
            $mine = self::mainBooking($conn, $slotId);
            if (!$mine) throw new RuntimeException('slot นี้ยังไม่ได้จองที่พัก');
            if ((int)$mine['acc_id'] === (int)$prev['acc_id']) throw new RuntimeException('อยู่โรงแรมเดิมอยู่แล้ว');
            $why = '';
            if (!self::relocate($conn, $mine, $prev, $why)) throw new RuntimeException('ย้ายไม่ได้: ' . $why . ' (ลองสลับ slot กับ slot ที่จองโรงแรมนั้นแทน)');
            $conn->commit();
            $conn->close();
            return [true, "ย้ายการจองไป {$prev['acc_name']} แล้ว ทีมอยู่โรงแรมเดิมต่อ (โรงแรมต้องยืนยันห้องใหม่)"];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }

    /** ข้อมูลโรงแรมรอบก่อนของแต่ละ slot ที่มีทีม (ไว้แสดงปุ่มย้ายกลับโรงแรมเดิม) */
    public static function previousHotels(int $stageId): array {
        $conn = sec2_db();
        $out = [];
        $st = $conn->prepare("SELECT s.id, s.team_id, st.sport_category_id, st.start_date FROM slot s INNER JOIN stages st ON st.id = s.stage_id WHERE s.stage_id = ? AND s.team_id IS NOT NULL");
        $st->bind_param('i', $stageId);
        $st->execute();
        foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $p = self::previousBooking($conn, (int)$r['team_id'], (int)$r['sport_category_id'], $r['start_date']);
            if ($p) $out[(int)$r['id']] = $p;
        }
        $st->close();
        $conn->close();
        return $out;
    }

    /** เอาทีมออกจาก slot (ทำได้เฉพาะยังไม่มีผล) */
    public static function clearTeam(int $slotId): array {
        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $seat = self::seatInfo($conn, $slotId, true);
            if (!$seat) throw new RuntimeException('ไม่พบ slot');
            if ($seat['match_status'] !== 'pending') throw new RuntimeException('slot นี้บันทึกผลแล้ว เอาทีมออกไม่ได้');
            $st = $conn->prepare("UPDATE slot SET next_slot_id = NULL WHERE next_slot_id = ?");
            $st->bind_param('i', $slotId);
            $st->execute();
            $st->close();
            $st = $conn->prepare("UPDATE slot SET team_id = NULL WHERE id = ?");
            $st->bind_param('i', $slotId);
            $st->execute();
            $st->close();
            $conn->commit();
            $conn->close();
            return [true, 'เอาทีมออกจาก slot #' . $seat['seat_no'] . ' แล้ว'];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }

    /** สลับทีมระหว่าง 2 slot ในรอบเดียวกัน (ความจุรวมไม่เปลี่ยน) */
    public static function swapSeats(int $a, int $b): array {
        if ($a === $b) return [false, 'เลือก slot คนละตัว'];
        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $sa = self::seatInfo($conn, $a, true);
            $sb = self::seatInfo($conn, $b, true);
            if (!$sa || !$sb) throw new RuntimeException('ไม่พบ slot');
            if ((int)$sa['stage_id'] !== (int)$sb['stage_id']) throw new RuntimeException('สลับได้เฉพาะ slot ในรอบเดียวกัน');

            // ย้ายตัวชี้ next_slot_id ของรอบก่อนหน้าไปตามทีม (ใช้ 0 เป็นค่าชั่วคราวไม่ได้เพราะติด FK จึงทำทีละขั้น)
            $st = $conn->prepare("SELECT id, next_slot_id FROM slot WHERE next_slot_id IN (?, ?)");
            $st->bind_param('ii', $a, $b);
            $st->execute();
            $pointers = $st->get_result()->fetch_all(MYSQLI_ASSOC);
            $st->close();

            $st = $conn->prepare("UPDATE slot SET team_id = ?, match_status = ? WHERE id = ?");
            $st->bind_param('isi', $sb['team_id'], $sb['match_status'], $a);
            $st->execute();
            $st->bind_param('isi', $sa['team_id'], $sa['match_status'], $b);
            $st->execute();
            $st->close();

            $st = $conn->prepare("UPDATE slot SET next_slot_id = ? WHERE id = ?");
            foreach ($pointers as $p) {
                $target = ((int)$p['next_slot_id'] === $a) ? $b : $a;
                $st->bind_param('ii', $target, $p['id']);
                $st->execute();
            }
            $st->close();

            $conn->commit();
            $conn->close();
            return [true, sprintf('สลับทีมระหว่าง slot #%d กับ #%d แล้ว (ทีมย้ายไปพักตามการจองของ slot ใหม่)', $sa['seat_no'], $sb['seat_no'])];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }

    /** ชนะ: ทีมพักต่อตามที่ล็อกไว้ แล้วไปใส่ทีมใน slot ของรอบถัดไป */
    public static function setWin(int $slotId): array {
        $conn = sec2_db();
        try {
            $seat = self::seatInfo($conn, $slotId);
            if (!$seat || $seat['team_id'] === null) throw new RuntimeException('slot นี้ยังไม่มีทีม');
            $st = $conn->prepare("UPDATE slot SET match_status = 'win' WHERE id = ?");
            $st->bind_param('i', $slotId);
            $st->execute();
            $st->close();
            $conn->close();
            return [true, 'บันทึกว่าชนะแล้ว ไปใส่ทีมนี้ใน slot ของรอบถัดไปได้เลย (ทีมจะขึ้นเป็น "ผ่านเข้ารอบ")'];
        } catch (Throwable $e) {
            $conn->close();
            return [false, $e->getMessage()];
        }
    }

    /** แพ้: ตัดวันเช็กเอาต์ คืนห้องคืนที่เหลือ */
    public static function setLose(int $slotId, ?string $checkout): array {
        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $seat = self::seatInfo($conn, $slotId, true);
            if (!$seat || $seat['team_id'] === null) throw new RuntimeException('slot นี้ยังไม่มีทีม');
            if ($checkout === null) $checkout = sec2_add_days($seat['end_date'], 1);

            $st = $conn->prepare("SELECT id, checkin_date FROM slotdate WHERE slot_id = ? ORDER BY checkin_date ASC");
            $st->bind_param('i', $slotId);
            $st->execute();
            $bookings = $st->get_result()->fetch_all(MYSQLI_ASSOC);
            $st->close();

            $released = 0;
            if ($bookings && $bookings[0]['checkin_date'] >= $checkout) {
                throw new RuntimeException('วันเช็กเอาต์ต้องอยู่หลังวันเช็กอินของการจอง (' . $bookings[0]['checkin_date'] . ')');
            }
            foreach ($bookings as $b) {
                if ($b['checkin_date'] >= $checkout) continue; // การจองต่อท้าย (อยู่ต่อ) ไม่แตะ
                $st = $conn->prepare("UPDATE slotdate SET checkout_date = ? WHERE id = ?");
                $st->bind_param('si', $checkout, $b['id']);
                $st->execute();
                $st->close();
                $st = $conn->prepare("UPDATE lockhotel SET extend_to_date = ? WHERE slot_date_id = ?");
                $st->bind_param('si', $checkout, $b['id']);
                $st->execute();
                $st->close();
                $released++;
            }

            $st = $conn->prepare("UPDATE slot SET match_status = 'lose', next_slot_id = NULL WHERE id = ?");
            $st->bind_param('i', $slotId);
            $st->execute();
            $st->close();
            $conn->commit();
            $conn->close();
            return [true, 'บันทึกว่าตกรอบแล้ว' . ($released ? ' เช็กเอาต์ ' . $checkout . ' ห้องคืนที่เหลือกลับเป็นห้องว่าง' : ' (slot นี้ยังไม่มีการจอง)')];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }
}
