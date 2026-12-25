<?php
/**
 * CubeModel — มุมมอง cube ของ 1 โซน
 *   แกน x = วันที่ (คืน), แกน z = โรงแรมในโซน, แกน y = ประเภทกีฬา (ใช้เป็นตัวกรอง)
 *   ค่าในช่อง = จำนวนคนที่จองไว้ในคืนนั้น เทียบกับความจุของโรงแรม
 */
class CubeModel {

    public static function build(int $zoneId, int $categoryId = 0): array {
        $conn = sec2_db();

        $st = $conn->prepare("SELECT id AS acc_id, name AS acc_name, capacity FROM accommodation WHERE zone_id = ? ORDER BY name");
        $st->bind_param('i', $zoneId);
        $st->execute();
        $hotels = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();

        $st = $conn->prepare(
            "SELECT sd.id, sd.accommodation_id AS acc_id, sd.checkin_date, sd.checkout_date, sd.realquantity_person AS people,
                    lh.extend_to_date, lh.ismanlock, st.sport_category_id AS category_id,
                    sp.name AS sport_name, sc.name AS category_name, st.name AS stage_name, s.seat_no, c.name AS country_name
             FROM slotdate sd
             INNER JOIN accommodation a ON a.id = sd.accommodation_id
             LEFT JOIN lockhotel lh ON lh.slot_date_id = sd.id
             LEFT JOIN slot s ON s.id = sd.slot_id
             LEFT JOIN stages st ON st.id = s.stage_id
             LEFT JOIN sportcategory sc ON sc.id = st.sport_category_id
             LEFT JOIN sports sp ON sp.id = sc.sport_id
             LEFT JOIN teams t ON t.id = s.team_id
             LEFT JOIN country c ON c.id = t.country_id
             WHERE a.zone_id = ?"
        );
        $st->bind_param('i', $zoneId);
        $st->execute();
        $bookings = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        $conn->close();

        $cells = [];
        $dates = [];
        $categories = [];
        foreach ($bookings as $b) {
            $isBuffer = !empty($b['ismanlock']) || $b['category_id'] === null;
            $label = $isBuffer ? 'Buffer'
                : $b['sport_name'] . ' ' . $b['category_name'] . ' · ' . $b['stage_name'] . ' #' . $b['seat_no'] . ($b['country_name'] ? ' ' . $b['country_name'] : '');
            if (!$isBuffer) $categories[(int)$b['category_id']] = $b['sport_name'] . ' · ' . $b['category_name'];

            foreach (sec2_nights($b['checkin_date'], sec2_hold_end($b)) as $n) {
                $dates[$n] = true;
                $c =& $cells[(int)$b['acc_id']][$n];
                $c['all']    = ($c['all'] ?? 0) + (int)$b['people'];
                $c['buffer'] = ($c['buffer'] ?? 0) + ($isBuffer ? (int)$b['people'] : 0);
                $c['cat']    = ($c['cat'] ?? 0) + (!$isBuffer && (int)$b['category_id'] === $categoryId ? (int)$b['people'] : 0);
                // ส่วนที่เลยวันเช็กเอาต์ = ล็อกเผื่อรอรอบถัดไป
                $c['hold']   = ($c['hold'] ?? 0) + ($n >= $b['checkout_date'] ? (int)$b['people'] : 0);
                $c['items'][] = $label . ': ' . (int)$b['people'] . ' คน' . ($n >= $b['checkout_date'] ? ' (ล็อกเผื่อ)' : '');
                unset($c);
            }
        }

        // วันที่เรียงต่อเนื่องตั้งแต่คืนแรกถึงคืนสุดท้าย
        $dateList = [];
        if ($dates) {
            ksort($dates);
            $keys = array_keys($dates);
            $dateList = sec2_nights($keys[0], sec2_add_days(end($keys), 1));
        }

        $totals = [];
        $capacity = array_sum(array_map(fn($h) => (int)$h['capacity'], $hotels));
        foreach ($dateList as $d) {
            $sum = 0;
            foreach ($hotels as $h) $sum += $cells[(int)$h['acc_id']][$d]['all'] ?? 0;
            $totals[$d] = $sum;
        }
        asort($categories);

        return [
            'hotels'     => $hotels,
            'dates'      => $dateList,
            'cells'      => $cells,
            'totals'     => $totals,
            'capacity'   => $capacity,
            'categories' => $categories,
        ];
    }
}
