<?php
/**
 * PaymentModel — การจ่ายเงินค่าที่พักให้โรงแรม (ตาราง payment)
 *
 * รอบที่ 1 มัดจำ (deposit)
 *   จ่ายได้เมื่อโรงแรมยืนยันจำนวนห้องแล้ว (slotdate.realquantity_room > 0)
 *   = 30% × ห้อง × คืนตามแผน (เช็กอิน → วันล็อกถึง) × ราคาห้องต่อคืน
 * รอบที่ 2 จ่ายจริง (remaining_balance)
 *   จ่ายได้เมื่อการเข้าพักจบแล้ว (วันออกจริง ≤ วันที่คำนวณ)
 *   ค่าจริง = ห้อง × คืนที่พักจริง × ราคา  (ตกรอบ = ถึงวันเช็กเอาต์, ชนะ/รอผล = ถึงวันล็อกถึง)
 *   ยอดจ่าย = ค่าจริง − มัดจำ (ติดลบ = โรงแรมคืนเงิน)
 * ผู้จ่าย: ผู้จัดจ่ายโรงแรมทุกการจอง · การจองที่ self_pay = 1 (อยู่ต่อ / คนเกิน quota) เรียกเก็บคืนจากทีม
 */
class PaymentModel {

    const DEPOSIT_RATE = 0.30;

    private static function money(float $v): float { return round($v, 2); }

    /** การจองทั้งหมดพร้อมยอดเงิน */
    public static function bookings(string $asOf, int $zoneId = 0, int $accId = 0): array {
        $conn = sec4_db();
        $sql = "SELECT sd.id AS slot_date_id, sd.checkin_date, sd.checkout_date, sd.realquantity_person AS people,
                       sd.realquantity_room AS rooms, sd.slot_id, sd.self_pay,
                       lh.extend_to_date, lh.ismanlock,
                       a.id AS acc_id, a.name AS acc_name, a.price, a.bank_account, a.account_number, a.account_name,
                       z.id AS zone_id, z.name AS zone_name,
                       s.seat_no, s.match_status, st.name AS stage_name, sc.name AS category_name, sp.name AS sport_name,
                       c.name AS country_name,
                       GREATEST(sd.checkout_date, COALESCE(lh.extend_to_date, sd.checkout_date)) AS hold_end,
                       IF(s.match_status = 'lose', sd.checkout_date,
                          GREATEST(sd.checkout_date, COALESCE(lh.extend_to_date, sd.checkout_date))) AS real_end
                FROM slotdate sd
                INNER JOIN accommodation a ON a.id = sd.accommodation_id
                INNER JOIN zone z ON z.id = a.zone_id
                LEFT JOIN lockhotel lh ON lh.slot_date_id = sd.id
                LEFT JOIN slot s ON s.id = sd.slot_id
                LEFT JOIN stages st ON st.id = s.stage_id
                LEFT JOIN sportcategory sc ON sc.id = st.sport_category_id
                LEFT JOIN sports sp ON sp.id = sc.sport_id
                LEFT JOIN teams t ON t.id = s.team_id
                LEFT JOIN country c ON c.id = t.country_id
                WHERE 1 = 1";
        $types = ''; $params = [];
        if ($zoneId > 0) { $sql .= " AND z.id = ?"; $types .= 'i'; $params[] = $zoneId; }
        if ($accId > 0)  { $sql .= " AND a.id = ?"; $types .= 'i'; $params[] = $accId; }
        $sql .= " ORDER BY z.id, a.name, sd.checkin_date, sd.id";
        $st = $conn->prepare($sql);
        if ($types !== '') $st->bind_param($types, ...$params);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();

        $paid = [];
        foreach ($conn->query("SELECT slot_date_id, type, SUM(total) AS total, MAX(paid_at) AS paid_at
                               FROM payment WHERE slot_date_id IS NOT NULL GROUP BY slot_date_id, type")->fetch_all(MYSQLI_ASSOC) as $p) {
            $paid[(int)$p['slot_date_id']][$p['type']] = $p;
        }
        $conn->close();

        foreach ($rows as &$b) self::compute($b, $paid[(int)$b['slot_date_id']] ?? [], $asOf);
        unset($b);
        return $rows;
    }

    private static function compute(array &$b, array $paid, string $asOf): void {
        $price = (float)$b['price'];
        $rooms = (int)$b['rooms'];
        $b['is_buffer'] = !empty($b['ismanlock']) || $b['slot_id'] === null;
        $b['planned_nights'] = count(HousingModel::nights($b['checkin_date'], $b['hold_end']));
        $b['actual_nights'] = count(HousingModel::nights($b['checkin_date'], $b['real_end']));
        $b['planned_cost'] = self::money($rooms * $b['planned_nights'] * $price);
        $b['deposit_due'] = self::money($b['planned_cost'] * self::DEPOSIT_RATE);
        $b['actual_cost'] = self::money($rooms * $b['actual_nights'] * $price);
        $b['deposit_paid'] = isset($paid['deposit']) ? (float)$paid['deposit']['total'] : null;
        $b['final_paid'] = isset($paid['remaining_balance']) ? (float)$paid['remaining_balance']['total'] : null;
        $b['balance'] = self::money($b['actual_cost'] - ($b['deposit_paid'] ?? 0) - ($b['final_paid'] ?? 0));
        $b['ended'] = $b['real_end'] <= $asOf;
        $b['result_missing'] = !$b['is_buffer'] && $b['match_status'] === 'pending';
        if ($rooms === 0)                     $b['stage'] = 'wait_rooms';
        elseif ($b['deposit_paid'] === null)  $b['stage'] = 'deposit_due';
        elseif ($b['final_paid'] !== null)    $b['stage'] = 'done';
        elseif ($b['ended'])                  $b['stage'] = 'final_due';
        else                                  $b['stage'] = 'staying';
        $b['payer'] = !empty($b['self_pay']) ? 'team' : 'organizer';
    }

    /** สรุปรวม + รายโรงแรม + เรียกเก็บจากทีม */
    public static function summary(array $rows): array {
        $sum = ['deposit_target' => 0, 'deposit_due' => 0, 'deposit_paid' => 0, 'actual' => 0, 'final_paid' => 0, 'balance' => 0, 'wait_rooms' => 0, 'deposit_todo' => 0, 'final_todo' => 0];
        $hotels = []; $teams = [];
        foreach ($rows as $b) {
            $sum['deposit_due'] += $b['deposit_due'];
            // เป้ามัดจำ = ที่จ่ายไปจริง (รายการที่จ่ายแล้ว) + ที่ต้องจ่าย (รายการที่ยังไม่จ่าย) — ห้อง/วันอาจเปลี่ยนหลังจ่ายมัดจำ
            $sum['deposit_target'] += $b['deposit_paid'] ?? $b['deposit_due'];
            $sum['deposit_paid'] += $b['deposit_paid'] ?? 0;
            $sum['actual'] += $b['actual_cost'];
            $sum['final_paid'] += $b['final_paid'] ?? 0;
            if ($b['stage'] !== 'done') $sum['balance'] += $b['balance'];
            if ($b['stage'] === 'wait_rooms') $sum['wait_rooms']++;
            if ($b['stage'] === 'deposit_due') $sum['deposit_todo']++;
            if ($b['stage'] === 'final_due') $sum['final_todo']++;

            $h =& $hotels[(int)$b['acc_id']];
            $h ??= ['acc_id' => (int)$b['acc_id'], 'name' => $b['acc_name'], 'zone_id' => (int)$b['zone_id'], 'zone' => $b['zone_name'],
                    'bank' => trim(($b['bank_account'] ?? '') . ' ' . ($b['account_number'] ?? '')), 'account_name' => $b['account_name'],
                    'bookings' => 0, 'rooms_nights' => 0, 'deposit_paid' => 0, 'final_paid' => 0, 'paid' => 0, 'actual' => 0,
                    'deposit_now' => 0, 'final_now' => 0, 'outstanding' => 0, 'remaining' => 0,
                    'n_deposit' => 0, 'n_final' => 0, 'n_wait' => 0, 'n_done' => 0];
            $h['bookings']++;
            $h['rooms_nights'] += (int)$b['rooms'] * $b['actual_nights'];
            $h['deposit_paid'] += $b['deposit_paid'] ?? 0;
            $h['final_paid'] += $b['final_paid'] ?? 0;
            $h['paid'] += ($b['deposit_paid'] ?? 0) + ($b['final_paid'] ?? 0);
            $h['actual'] += $b['actual_cost'];
            if ($b['stage'] === 'deposit_due') { $h['deposit_now'] += $b['deposit_due']; $h['n_deposit']++; }
            if ($b['stage'] === 'final_due')   { $h['final_now'] += $b['balance']; $h['n_final']++; }
            if ($b['stage'] === 'wait_rooms')  $h['n_wait']++;
            if ($b['stage'] === 'done')        $h['n_done']++;
            $h['outstanding'] = $h['deposit_now'] + $h['final_now'];
            $h['remaining'] = $h['actual'] - $h['paid'];   // ที่ยังต้องจ่ายทั้งหมดจนจบ (ตามค่าจริงตอนนี้)
            unset($h);

            if ($b['payer'] === 'team' && $b['country_name']) {
                $t =& $teams[$b['country_name'] . ' · ' . $b['sport_name']];
                $t ??= ['nights' => 0, 'amount' => 0];
                $t['nights'] += $b['actual_nights'];
                $t['amount'] += $b['actual_cost'];
                unset($t);
            }
        }
        $zones = [];
        foreach ($hotels as $h) {
            $z =& $zones[$h['zone_id']];
            $z ??= ['zone' => $h['zone'], 'hotels' => 0, 'actual' => 0, 'paid' => 0, 'outstanding' => 0];
            $z['hotels']++; $z['actual'] += $h['actual']; $z['paid'] += $h['paid']; $z['outstanding'] += $h['outstanding'];
            unset($z);
        }
        ksort($zones);
        return ['total' => $sum, 'hotels' => $hotels, 'zones' => $zones, 'teams' => $teams];
    }

    /** บันทึกการจ่าย ($type = deposit | remaining_balance) */
    public static function pay(int $slotDateId, string $type, int $adminId, string $asOf): array {
        if (!in_array($type, ['deposit', 'remaining_balance'], true)) return [false, 'ประเภทการจ่ายไม่ถูกต้อง'];
        $conn = sec4_db();
        try {
            $conn->begin_transaction();
            $st = $conn->prepare("SELECT name FROM admin WHERE id = ?");
            $st->bind_param('i', $adminId);
            $st->execute();
            $admin = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$admin) throw new RuntimeException('เลือกแอดมินผู้บันทึกการจ่าย');
            $conn->commit();
            $conn->close();
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }

        $rows = array_values(array_filter(self::bookings($asOf), fn($b) => (int)$b['slot_date_id'] === $slotDateId));
        if (!$rows) return [false, 'ไม่พบการจอง'];
        $b = $rows[0];
        if ($type === 'deposit') {
            if ($b['stage'] === 'wait_rooms') return [false, 'โรงแรมยังไม่ยืนยันจำนวนห้อง จ่ายมัดจำไม่ได้'];
            if ($b['deposit_paid'] !== null) return [false, 'จ่ายมัดจำการจองนี้ไปแล้ว'];
            $amount = $b['deposit_due'];
            $note = sprintf('มัดจำ 30%% ของ %d ห้อง × %d คืน × ¥%s', $b['rooms'], $b['planned_nights'], number_format((float)$b['price']));
        } else {
            if ($b['deposit_paid'] === null) return [false, 'ต้องจ่ายมัดจำก่อน'];
            if ($b['final_paid'] !== null) return [false, 'จ่ายจริงการจองนี้ไปแล้ว'];
            if (!$b['ended']) return [false, 'ยังพักไม่ครบ (ออกจริงวันที่ ' . $b['real_end'] . ') จ่ายจริงได้หลังวันนั้น'];
            $amount = $b['balance'];
            $note = sprintf('ค่าจริง %d ห้อง × %d คืน = ¥%s หักมัดจำ ¥%s', $b['rooms'], $b['actual_nights'],
                number_format($b['actual_cost']), number_format($b['deposit_paid']));
        }

        $conn = sec4_db();
        try {
            $slotId = $b['slot_id'] !== null ? (int)$b['slot_id'] : null;
            $st = $conn->prepare("INSERT INTO payment (type, total, slot_id, slot_date_id, admin_id, note) VALUES (?, ?, ?, ?, ?, ?)");
            $st->bind_param('sdiiis', $type, $amount, $slotId, $slotDateId, $adminId, $note);
            $st->execute();
            $st->close();
            $conn->close();
        } catch (Throwable $e) {
            $conn->close();
            return [false, 'บันทึกไม่สำเร็จ: ' . $e->getMessage()];
        }
        $label = $type === 'deposit' ? 'มัดจำ' : ($amount < 0 ? 'รับเงินคืนจากโรงแรม' : 'จ่ายจริง');
        return [true, sprintf('%s %s ¥%s (%s) โดย %s', $label, $b['acc_name'], number_format(abs($amount), 2), $note, $admin['name'])];
    }

    /** จ่ายทุกรายการที่ถึงรอบของโรงแรมนี้ (มัดจำที่ถึงรอบ + จ่ายจริงที่ถึงรอบ) */
    public static function payHotel(int $accId, int $adminId, string $asOf): array {
        $todo = array_filter(self::bookings($asOf, 0, $accId), fn($b) => in_array($b['stage'], ['deposit_due', 'final_due'], true));
        if (!$todo) return [false, 'โรงแรมนี้ไม่มีรายการที่ถึงรอบจ่าย'];
        $ok = 0; $sum = 0; $err = [];
        foreach ($todo as $b) {
            $type = $b['stage'] === 'deposit_due' ? 'deposit' : 'remaining_balance';
            [$r, $msg] = self::pay((int)$b['slot_date_id'], $type, $adminId, $asOf);
            if ($r) { $ok++; $sum += $type === 'deposit' ? $b['deposit_due'] : $b['balance']; }
            else $err[] = $msg;
        }
        $name = reset($todo)['acc_name'];
        $msg = sprintf('%s: บันทึกจ่าย %d รายการ รวม ¥%s', $name, $ok, number_format($sum, 2));
        if ($err) $msg .= "\nไม่สำเร็จ " . count($err) . ' รายการ: ' . implode(' / ', array_unique($err));
        return [$ok > 0, $msg];
    }

    public static function history(int $limit = 30): array {
        $conn = sec4_db();
        $st = $conn->prepare("SELECT p.id, p.type, p.total, p.paid_at, p.note, a.name AS acc_name, ad.name AS admin_name
                              FROM payment p
                              LEFT JOIN slotdate sd ON sd.id = p.slot_date_id
                              LEFT JOIN accommodation a ON a.id = sd.accommodation_id
                              LEFT JOIN admin ad ON ad.id = p.admin_id
                              ORDER BY p.id DESC LIMIT ?");
        $st->bind_param('i', $limit);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        $conn->close();
        return $rows;
    }
}
