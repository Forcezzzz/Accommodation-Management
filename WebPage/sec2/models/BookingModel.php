<?php
/**
 * BookingModel — จองที่พักล่วงหน้าให้ slot (นับเป็นจำนวน "คน")
 * 1 การจอง = slotdate 1 แถว + lockhotel 1 แถว
 *   slotdate.realquantity_person = จำนวนคน, realquantity_room = 0 จนกว่าโรงแรมจะยืนยัน
 *   lockhotel.extend_to_date     = ล็อกห้องเผื่อถึงวันไหน (แอดมินกรอกเอง)
 *   lockhotel.ismanlock = 1      = buffer กองกลาง ไม่ผูก slot
 */
class BookingModel {

    const MAX_HOLD_NIGHTS = 60;

    /** SQL ของวันสิ้นสุดการล็อก */
    const HOLD_END_SQL = "GREATEST(sd.checkout_date, COALESCE(lh.extend_to_date, sd.checkout_date))";

    // ------------------------------------------------------------------
    // ความจุ (คน/คืน)
    // ------------------------------------------------------------------

    /** ยอดคนที่จองแล้วรายคืนของโรงแรม ในช่วง [from, toEx) */
    public static function usedPerNight(mysqli $conn, int $accId, string $from, string $toEx, ?int $excludeSlotDateId = null): array {
        $st = $conn->prepare(
            "SELECT sd.id, sd.checkin_date, " . self::HOLD_END_SQL . " AS hold_end, sd.realquantity_person AS people
             FROM slotdate sd
             LEFT JOIN lockhotel lh ON lh.slot_date_id = sd.id
             WHERE sd.accommodation_id = ?
               AND sd.checkin_date < ?
               AND " . self::HOLD_END_SQL . " > ?"
        );
        $st->bind_param('iss', $accId, $toEx, $from);
        $st->execute();
        $used = [];
        foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            if ($excludeSlotDateId !== null && (int)$r['id'] === $excludeSlotDateId) continue;
            foreach (sec2_nights($r['checkin_date'], $r['hold_end']) as $n) {
                $used[$n] = ($used[$n] ?? 0) + (int)$r['people'];
            }
        }
        $st->close();
        return $used;
    }

    /** ที่ว่างต่ำสุดในช่วงวัน [คน, วันที่แน่นสุด] */
    public static function minFree(mysqli $conn, int $accId, int $capacity, string $from, string $toEx): array {
        $used = self::usedPerNight($conn, $accId, $from, $toEx);
        $worst = null; $worstDate = null;
        foreach (sec2_nights($from, $toEx) as $n) {
            $free = $capacity - ($used[$n] ?? 0);
            if ($worst === null || $free < $worst) { $worst = $free; $worstDate = $n; }
        }
        return [$worst ?? $capacity, $worstDate];
    }

    // ------------------------------------------------------------------
    // ข้อมูลสำหรับฟอร์ม
    // ------------------------------------------------------------------

    public static function getZones(): array {
        $conn = sec2_db();
        $rows = $conn->query("SELECT id AS zone_id, name AS zone_name FROM zone ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        $conn->close();
        return $rows;
    }

    public static function getAllHotels(): array {
        $conn = sec2_db();
        $rows = $conn->query("SELECT a.id AS acc_id, a.name AS acc_name, a.capacity, a.price, a.zone_id, z.name AS zone_name
                              FROM accommodation a INNER JOIN zone z ON z.id = a.zone_id ORDER BY z.id, a.name")->fetch_all(MYSQLI_ASSOC);
        $conn->close();
        return $rows;
    }

    /** slot ของรอบที่ยังไม่ได้จอง */
    public static function getUnbookedSeats(int $stageId): array {
        $conn = sec2_db();
        $st = $conn->prepare(
            "SELECT s.id AS slot_id, s.seat_no, s.zone_id, z.name AS zone_name, c.name AS country_name
             FROM slot s
             LEFT JOIN zone z ON z.id = s.zone_id
             LEFT JOIN teams t ON t.id = s.team_id
             LEFT JOIN country c ON c.id = t.country_id
             WHERE s.stage_id = ? AND NOT EXISTS (SELECT 1 FROM slotdate sd WHERE sd.slot_id = s.id)
             ORDER BY s.zone_id, s.seat_no"
        );
        $st->bind_param('i', $stageId);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        $conn->close();
        return $rows;
    }

    /** โรงแรมที่รอบก่อนหน้า (ประเภทเดียวกัน) ใช้ในโซนของรอบนี้ [acc_id => ['acc_name','slots','people']] */
    public static function previousRoundHotels(int $stageId): array {
        $conn = sec2_db();
        $st = $conn->prepare(
            "SELECT a.id AS acc_id, a.name AS acc_name, COUNT(DISTINCT s.id) AS slots, SUM(sd.realquantity_person) AS people
             FROM stages cur
             INNER JOIN stages st ON st.sport_category_id = cur.sport_category_id AND st.end_date < cur.start_date
             INNER JOIN slot s ON s.stage_id = st.id
             INNER JOIN slotdate sd ON sd.slot_id = s.id
             INNER JOIN accommodation a ON a.id = sd.accommodation_id
             WHERE cur.id = ?
               AND a.zone_id IN (SELECT ar.zone_id FROM sportarena sa INNER JOIN arena ar ON ar.id = sa.arena_id WHERE sa.stage_id = cur.id)
             GROUP BY a.id, a.name
             ORDER BY slots DESC"
        );
        $st->bind_param('i', $stageId);
        $st->execute();
        $out = [];
        foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $out[(int)$r['acc_id']] = $r;
        $st->close();
        $conn->close();
        return $out;
    }

    /** โรงแรมในโซนที่กำหนด พร้อมที่ว่างต่ำสุดในช่วงวัน */
    public static function getHotelsWithFree(array $zoneIds, string $from, string $toEx): array {
        $zoneIds = array_values(array_filter(array_map('intval', $zoneIds)));
        if (!$zoneIds) return [];
        $conn = sec2_db();
        $in = implode(',', $zoneIds);
        $rows = $conn->query("SELECT a.id AS acc_id, a.name AS acc_name, a.capacity, a.price, a.zone_id, z.name AS zone_name
                              FROM accommodation a INNER JOIN zone z ON z.id = a.zone_id
                              WHERE a.zone_id IN ($in) ORDER BY a.zone_id, a.name")->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$r) {
            [$r['min_free'], $r['tight_date']] = self::minFree($conn, (int)$r['acc_id'], (int)$r['capacity'], $from, $toEx);
        }
        unset($r);
        $conn->close();
        return $rows;
    }

    // ------------------------------------------------------------------
    // บันทึกการจอง
    // ------------------------------------------------------------------

    /** ตรวจวันที่ คืน [checkin, checkout, lockTo] หรือข้อความ error */
    private static function checkDates($in, $out, $lock) {
        $checkin  = sec2_date($in);
        $checkout = sec2_date($out);
        $lockTo   = sec2_date($lock);
        if (!$checkin || !$checkout) return 'รูปแบบวันที่ไม่ถูกต้อง';
        if ($checkout <= $checkin) return 'วันเช็กเอาต์ต้องอยู่หลังวันเช็กอิน';
        if ($lockTo === null || $lockTo < $checkout) $lockTo = $checkout;
        if (count(sec2_nights($checkin, $lockTo)) > self::MAX_HOLD_NIGHTS) return 'ช่วงที่ล็อกยาวเกิน ' . self::MAX_HOLD_NIGHTS . ' คืน กรุณาตรวจวันที่';
        return [$checkin, $checkout, $lockTo];
    }

    /** ล็อกแถวโรงแรมแล้วตรวจที่ว่างทุกคืน (โยน RuntimeException ถ้าไม่พอ) */
    private static function assertCapacity(mysqli $conn, int $accId, string $from, string $toEx, int $addPeople): array {
        $st = $conn->prepare("SELECT id, name, capacity, zone_id FROM accommodation WHERE id = ? FOR UPDATE");
        $st->bind_param('i', $accId);
        $st->execute();
        $acc = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$acc) throw new RuntimeException('ไม่พบโรงแรมที่เลือก');

        [$free, $date] = self::minFree($conn, $accId, (int)$acc['capacity'], $from, $toEx);
        if ($addPeople > $free) {
            throw new RuntimeException(sprintf(
                'ที่พักไม่พอ: %s คืนวันที่ %s ว่าง %d คน (ความจุ %d คน) แต่ต้องการ %d คน',
                $acc['name'], $date, max(0, $free), $acc['capacity'], $addPeople
            ));
        }
        return $acc;
    }

    private static function insertBooking(mysqli $conn, int $accId, ?int $slotId, string $in, string $out, string $lock, int $people, int $isBuffer): int {
        $st = $conn->prepare(
            "INSERT INTO slotdate (accommodation_id, checkin_date, checkout_date, realquantity_person, realquantity_room, slot_id)
             VALUES (?, ?, ?, ?, 0, ?)"
        );
        $st->bind_param('issii', $accId, $in, $out, $people, $slotId);
        $st->execute();
        $sdId = $conn->insert_id;
        $st->close();

        $st = $conn->prepare(
            "INSERT INTO lockhotel (ismanlock, extend_to_date, quantity_room, quantity_person, accommodation_id, slot_date_id, slot_id)
             VALUES (?, ?, 0, ?, ?, ?, ?)"
        );
        $st->bind_param('isiiii', $isBuffer, $lock, $people, $accId, $sdId, $slotId);
        $st->execute();
        $st->close();
        return $sdId;
    }

    /**
     * จองให้หลาย slot ของรอบเดียวกันลงโรงแรมเดียว
     * @param array $in slot_ids[], accommodation_id, people (ต่อ slot), checkin_date, checkout_date, lock_to
     */
    public static function createSeatBookings(array $in): array {
        $seatIds = array_values(array_unique(array_filter(array_map('intval', (array)($in['slot_ids'] ?? [])))));
        $accId   = (int)($in['accommodation_id'] ?? 0);
        $people  = (int)($in['people'] ?? 0);
        if (!$seatIds) return [false, 'เลือก slot อย่างน้อย 1 ตัว'];
        if ($accId <= 0) return [false, 'เลือกโรงแรม'];
        if ($people < 1) return [false, 'จำนวนคนต่อ slot ต้องมากกว่า 0'];
        $d = self::checkDates($in['checkin_date'] ?? '', $in['checkout_date'] ?? '', $in['lock_to'] ?? '');
        if (is_string($d)) return [false, $d];
        [$checkin, $checkout, $lockTo] = $d;

        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $acc = self::assertCapacity($conn, $accId, $checkin, $lockTo, $people * count($seatIds));

            $marks = implode(',', array_fill(0, count($seatIds), '?'));
            $st = $conn->prepare(
                "SELECT s.id, s.seat_no, s.stage_id, s.zone_id, st.start_date, st.end_date,
                        EXISTS(SELECT 1 FROM slotdate sd WHERE sd.slot_id = s.id) AS booked
                 FROM slot s INNER JOIN stages st ON st.id = s.stage_id
                 WHERE s.id IN ($marks) FOR UPDATE"
            );
            $st->bind_param(str_repeat('i', count($seatIds)), ...$seatIds);
            $st->execute();
            $seats = $st->get_result()->fetch_all(MYSQLI_ASSOC);
            $st->close();

            if (count($seats) !== count($seatIds)) throw new RuntimeException('ไม่พบ slot บางตัว');
            $stageIds = array_unique(array_column($seats, 'stage_id'));
            if (count($stageIds) > 1) throw new RuntimeException('จองได้ทีละรอบ');
            foreach ($seats as $s) {
                if ($s['booked']) throw new RuntimeException('slot #' . $s['seat_no'] . ' มีการจองแล้ว');
                if ((int)$s['zone_id'] !== (int)$acc['zone_id']) throw new RuntimeException('slot #' . $s['seat_no'] . ' อยู่คนละโซนกับโรงแรมที่เลือก');
            }

            foreach ($seats as $s) {
                self::insertBooking($conn, $accId, (int)$s['id'], $checkin, $checkout, $lockTo, $people, 0);
            }
            $conn->commit();
            $conn->close();

            $first = $seats[0];
            $warn = '';
            if ($checkin > $first['start_date']) $warn .= "\nเตือน: วันเช็กอินหลังวันเริ่มแข่ง (" . $first['start_date'] . ')';
            if ($checkout <= $first['end_date']) $warn .= "\nเตือน: วันเช็กเอาต์ไม่ครอบคลุมวันแข่งวันสุดท้าย (" . $first['end_date'] . ')';
            return [true, sprintf('จอง %d slot ที่ %s slot ละ %d คน (รวม %d คน) %s ถึง %s%s — รอโรงแรมยืนยันจำนวนห้อง%s',
                count($seats), $acc['name'], $people, $people * count($seats), $checkin, $checkout,
                $lockTo > $checkout ? ' ล็อกถึง ' . $lockTo : '', $warn)];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e instanceof mysqli_sql_exception ? 'บันทึกไม่สำเร็จ (ฐานข้อมูล): ' . $e->getMessage() : $e->getMessage()];
        }
    }

    /** กัน buffer กองกลาง (ไม่ผูก slot) */
    public static function createBuffer(array $in): array {
        $accId  = (int)($in['accommodation_id'] ?? 0);
        $people = (int)($in['people'] ?? 0);
        if ($accId <= 0) return [false, 'เลือกโรงแรม'];
        if ($people < 1) return [false, 'จำนวนคนต้องมากกว่า 0'];
        $d = self::checkDates($in['checkin_date'] ?? '', $in['checkout_date'] ?? '', '');
        if (is_string($d)) return [false, $d];
        [$checkin, $checkout, $lockTo] = $d;

        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $acc = self::assertCapacity($conn, $accId, $checkin, $lockTo, $people);
            self::insertBooking($conn, $accId, null, $checkin, $checkout, $lockTo, $people, 1);
            $conn->commit();
            $conn->close();
            return [true, sprintf('กัน buffer %d คน ที่ %s %s ถึง %s แล้ว', $people, $acc['name'], $checkin, $checkout)];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }

    /** ยกเลิกการจอง (ลบ slotdate; lockhotel ลบตามด้วย ON DELETE CASCADE) */
    public static function cancelBooking(int $slotDateId): array {
        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $st = $conn->prepare("DELETE FROM lockhotel WHERE slot_date_id = ?");
            $st->bind_param('i', $slotDateId);
            $st->execute();
            $st->close();
            $st = $conn->prepare("DELETE FROM slotdate WHERE id = ?");
            $st->bind_param('i', $slotDateId);
            $st->execute();
            $n = $st->affected_rows;
            $st->close();
            $conn->commit();
            $conn->close();
            return $n ? [true, 'ยกเลิกการจองแล้ว'] : [false, 'ไม่พบการจอง'];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, 'ยกเลิกไม่ได้ เพราะมีข้อมูลเช็กอินหรือการชำระเงินอ้างอิงการจองนี้อยู่'];
        }
    }

    // ------------------------------------------------------------------
    // รายการการจอง
    // ------------------------------------------------------------------

    public static function getBookings(int $zoneId = 0, int $accId = 0): array {
        $conn = sec2_db();
        $where = [];
        $types = '';
        $params = [];
        if ($zoneId > 0) { $where[] = 'a.zone_id = ?'; $types .= 'i'; $params[] = $zoneId; }
        if ($accId > 0)  { $where[] = 'a.id = ?';      $types .= 'i'; $params[] = $accId; }
        $sql = "SELECT sd.id AS slot_date_id, sd.checkin_date, sd.checkout_date,
                       sd.realquantity_person AS people, sd.realquantity_room AS rooms,
                       lh.extend_to_date, lh.ismanlock,
                       a.id AS acc_id, a.name AS acc_name, a.price, z.id AS zone_id, z.name AS zone_name,
                       s.id AS slot_id, s.seat_no, s.match_status,
                       st.name AS stage_name, sc.name AS category_name, sp.name AS sport_name,
                       c.name AS country_name
                FROM slotdate sd
                INNER JOIN accommodation a ON a.id = sd.accommodation_id
                INNER JOIN zone z ON z.id = a.zone_id
                LEFT JOIN lockhotel lh ON lh.slot_date_id = sd.id
                LEFT JOIN slot s ON s.id = sd.slot_id
                LEFT JOIN stages st ON st.id = s.stage_id
                LEFT JOIN sportcategory sc ON sc.id = st.sport_category_id
                LEFT JOIN sports sp ON sp.id = sc.sport_id
                LEFT JOIN teams t ON t.id = s.team_id
                LEFT JOIN country c ON c.id = t.country_id"
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY z.id, sd.checkin_date, a.name, sd.id";
        $st = $conn->prepare($sql);
        if ($types !== '') $st->bind_param($types, ...$params);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        $conn->close();
        foreach ($rows as &$r) {
            $r['hold_end'] = sec2_hold_end($r);
            $r['nights']   = count(sec2_nights($r['checkin_date'], $r['hold_end']));
            $r['cost']     = (int)$r['rooms'] > 0 ? (float)$r['price'] * (int)$r['rooms'] * $r['nights'] : null;
        }
        unset($r);
        return $rows;
    }

    /** ป้ายชื่อของการจอง เช่น "Football · male · Semifinals #2 (Japan)" */
    public static function label(array $r): string {
        if (!empty($r['ismanlock']) || empty($r['slot_id'])) return 'Buffer กองกลาง';
        $s = $r['sport_name'] . ' · ' . $r['category_name'] . ' · ' . $r['stage_name'] . ' #' . $r['seat_no'];
        return $s . ' (' . ($r['country_name'] ?? 'ยังไม่รู้ทีม') . ')';
    }
}
