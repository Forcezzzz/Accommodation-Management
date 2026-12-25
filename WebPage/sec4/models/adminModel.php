<?php
class admin
{
    // รายการสำหรับ dropdown ตัวกรอง (Country / Sport)
    public static function getFilters()
    {
        require("../connection_connect.php");
        $countries = $conn->query("SELECT id, name FROM country ORDER BY name")
            ->fetch_all(MYSQLI_ASSOC);
        $sports = $conn->query("SELECT id, name FROM sports ORDER BY id")
            ->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");

        return ['countries' => $countries, 'sports' => $sports];
    }

    // ดึงคำร้องทั้งหมด จัดกลุ่มเป็น $grouped[ประเภท][ชื่อประเทศ][ชื่อกีฬา][] = แถว
    public static function getGrouped($type = '', $country = '', $sport = '')
    {
        require("../connection_connect.php");

        $sql = "SELECT rf.id, rf.type, rf.status, rf.fname, rf.lname,
               rf.date_in, rf.date_out, rf.member_id, rf.country_id, rf.sport_id, rf.gender,
               rf.role, rf.passport_id AS rf_passport, rf.housing_done, rf.housing_note,
               c.name AS country_name, s.name AS sport_name,
               m.type AS member_type, m.passport_id,
               m.fname AS member_fname, m.lname AS member_lname,
               h.name AS hotel_name
        FROM requestform rf
        JOIN country c ON c.id = rf.country_id
        JOIN sports  s ON s.id = rf.sport_id
        LEFT JOIN members m ON m.id = rf.member_id
        LEFT JOIN accommodation h ON h.id = rf.accommodation_id";

        $where = [];
        $types = '';
        $params = [];

        if (in_array($type, ['replace_member', 'add_member', 'extend_stay'], true)) {
            $where[] = "rf.type = ?";
            $types .= 's';
            $params[] = $type;
        }
        if ($country !== '') {
            $where[] = "rf.country_id = ?";
            $types .= 'i';
            $params[] = (int) $country;
        }
        if ($sport !== '') {
            $where[] = "rf.sport_id = ?";
            $types .= 'i';
            $params[] = (int) $sport;
        }

        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY c.name, s.id, rf.id";

        $stmt = $conn->prepare($sql);
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        require("../connection_close.php");

        // ข้อมูลประกอบการอนุมัติ (ทีมมีกี่คน / โรงแรมไหนว่างเท่าไร) เฉพาะคำร้องที่รออนุมัติ
        $info = [];
        $pending = array_filter($rows, fn($r) => $r['type'] && $r['status'] === 'pending');
        if ($pending) {
            $c2 = sec4_db();
            foreach ($pending as $r) {
                try { $info[$r['id']] = HousingModel::preview($c2, $r); }
                catch (Throwable $e) { $info[$r['id']] = ['lines' => ['คำนวณข้อมูลที่พักไม่ได้: ' . $e->getMessage()], 'need_hotel' => false, 'hotels' => []]; }
            }
            $c2->close();
        }

        $grouped = [];
        foreach ($rows as $r) {
            if (!$r['type']) {
                continue;
            }   // type เป็น NULL ได้ในตาราง

            $isReplace = ($r['type'] === 'replace_member');
            $isExtend = ($r['type'] === 'extend_stay');

            $grouped[$r['type']][$r['country_name']][$r['sport_name']][] = [
                'id' => $r['id'],
                'member_type' => $r['type'] === 'add_member' ? ($r['role'] ?? '-') : $r['member_type'],
                // extend_stay: ใช้ชื่อของสมาชิกที่เลือกมา ไม่ใช้ชื่อที่พิมพ์ในคำร้อง
                'fname' => $isExtend ? $r['member_fname'] : $r['fname'],
                'lname' => $isExtend ? $r['member_lname'] : $r['lname'],
                // ชื่อเดิมของสมาชิกที่ถูกเปลี่ยนตัว (แสดงเป็นตัวขีดฆ่า)
                'old_fname' => $isReplace ? $r['member_fname'] : null,
                'old_lname' => $isReplace ? $r['member_lname'] : null,
                'passport_id' => $r['rf_passport'] ?: $r['passport_id'],
                'date_in' => $r['date_in'],
                'date_out' => $r['date_out'],
                'status' => $r['status'],
                'hotel'       => $r['hotel_name'],
                'housing_note' => $r['housing_note'],
                'info'        => $info[$r['id']] ?? null,
            ];
        }
        return $grouped;
    }
    public static function getHotels()
    {
        require("../connection_connect.php");
        $hotels = $conn->query("SELECT a.id, a.name, a.capacity, z.name AS zone FROM accommodation a
                                LEFT JOIN zone z ON z.id = a.zone_id ORDER BY z.id, a.name")
                       ->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");
        return $hotels;
    }
    public static function getAdmins()
    {
        require("../connection_connect.php");
        $admins = $conn->query("SELECT id, name FROM admin ORDER BY name")
            ->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");
        return $admins;
    }

    /**
     * อนุมัติ + ปรับรายชื่อและที่พักในครั้งเดียว (ถ้าปรับที่พักไม่ได้ จะไม่อนุมัติ)
     *   replace_member : สร้างสมาชิกใหม่ คัดลอกประเภทที่ลงแข่ง · คนเดิม status='swap' กลับวันที่คนใหม่มาถึง · ใช้เตียงเดิม
     *   add_member     : สร้างสมาชิกใหม่ (เกิน quota = selfPay) · พักโรงแรมที่แอดมินเลือก (ต้องเลือกทุกครั้ง)
     *   extend_stay    : เลื่อนวันกลับ + selfPay · ทีมตกรอบแล้ว → จองต่อท้ายที่โรงแรมที่เลือก (+1 คน)
     * @return array [ok, ข้อความ]
     */
    public static function approve($id, $admin_id, $hotel_id = 0): array
    {
        $conn = sec4_db();
        try {
            $conn->begin_transaction();
            $st = $conn->prepare("SELECT * FROM requestform WHERE id = ? FOR UPDATE");
            $st->bind_param('i', $id);
            $st->execute();
            $rf = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$rf) throw new RuntimeException('ไม่พบคำร้อง');
            if ($rf['status'] !== 'pending') throw new RuntimeException('คำร้องนี้ถูกดำเนินการไปแล้ว');

            $st = $conn->prepare("SELECT name FROM admin WHERE id = ?");
            $st->bind_param('i', $admin_id);
            $st->execute();
            $admin = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$admin) throw new RuntimeException('เลือกแอดมินผู้อนุมัติ');

            // ขออยู่ต่อ / เพิ่มคน ที่ต้องจัดที่พัก: แอดมินต้องเลือกโรงแรมเองทุกครั้ง
            // เพิ่มคน / ขออยู่ต่อ: แอดมินต้องเลือกที่พักทุกครั้ง
            //   (ยกเว้นขออยู่ต่อที่คืนที่ขอมีการจองของทีมรองรับอยู่แล้ว)
            if (in_array($rf['type'], ['extend_stay', 'add_member'], true) && (int)$hotel_id <= 0) {
                $noNeed = false;
                try { $noNeed = !empty(HousingModel::preview($conn, $rf)['no_booking_needed']); } catch (Throwable $e) {}
                if (!$noNeed) throw new RuntimeException('เลือกที่พักที่จะให้คนนี้อยู่ก่อนกดอนุมัติ');
            }
            [$notes, $newMemberId] = self::applyHousing($conn, $rf, (int)$hotel_id);
            $note = implode("\n", $notes);
            $hotel = (in_array($rf['type'], ['extend_stay', 'add_member'], true) && $hotel_id > 0) ? (int)$hotel_id : null;
            $st = $conn->prepare("UPDATE requestform SET status = 'approved', admin_id = ?, accommodation_id = ?,
                                         housing_done = 1, housing_note = ?, new_member_id = ? WHERE id = ?");
            $st->bind_param('iisii', $admin_id, $hotel, $note, $newMemberId, $id);
            $st->execute();
            $st->close();

            $conn->commit();
            $conn->close();
            return [true, "อนุมัติคำร้อง #$id แล้ว (โดย {$admin['name']})\n" . $note];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, 'อนุมัติไม่สำเร็จ: ' . $e->getMessage()];
        }
    }
        /** แก้ไขคำร้อง (เฉพาะที่ยัง pending) @return array [ok, ข้อความ] */
    public static function updateRequest(int $id, array $d): array
    {
        $conn = sec4_db();
        try {
            $conn->begin_transaction();
            $st = $conn->prepare("SELECT id, type, status FROM requestform WHERE id = ? FOR UPDATE");
            $st->bind_param('i', $id);
            $st->execute();
            $rf = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$rf) throw new RuntimeException('ไม่พบคำร้อง');
            if ($rf['status'] !== 'pending') throw new RuntimeException('คำร้องที่อนุมัติแล้วแก้ไขไม่ได้');

            $in  = trim($d['date_in']  ?? '') ?: null;
            $out = trim($d['date_out'] ?? '') ?: null;
            if ($in !== null && $out !== null && $out < $in) {
                throw new RuntimeException('วันกลับต้องไม่ก่อนวันมาถึง');
            }

            if ($rf['type'] === 'extend_stay') {
                if ($out === null) throw new RuntimeException('ต้องระบุวันกลับใหม่');
                $st = $conn->prepare("UPDATE requestform SET date_out = ? WHERE id = ?");
                $st->bind_param('si', $out, $id);
            } else {
                $fname = trim($d['fname'] ?? '');
                $lname = trim($d['lname'] ?? '');
                $pp    = trim($d['passport_id'] ?? '') ?: null;
                if ($fname === '' || $lname === '') throw new RuntimeException('กรอกชื่อและนามสกุล');

                if ($rf['type'] === 'add_member') {
                    $role = trim($d['role'] ?? '');
                    if ($role === '') throw new RuntimeException('กรอก Role');
                    $st = $conn->prepare("UPDATE requestform SET fname = ?, lname = ?, passport_id = ?, role = ?, date_in = ?, date_out = ? WHERE id = ?");
                    $st->bind_param('ssssssi', $fname, $lname, $pp, $role, $in, $out, $id);
                } else { // replace_member
                    $st = $conn->prepare("UPDATE requestform SET fname = ?, lname = ?, passport_id = ?, date_in = ?, date_out = ? WHERE id = ?");
                    $st->bind_param('sssssi', $fname, $lname, $pp, $in, $out, $id);
                }
            }
            $st->execute();
            $st->close();

            $conn->commit();
            $conn->close();
            return [true, "แก้ไขคำร้อง #$id แล้ว"];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, 'แก้ไขไม่สำเร็จ: ' . $e->getMessage()];
        }
    }

    /** ลบคำร้อง (เฉพาะที่ยัง pending) @return array [ok, ข้อความ] */
        /** ปฏิเสธคำร้อง (เฉพาะที่ยัง pending) @return array [ok, ข้อความ] */
    public static function rejectRequest(int $id, int $admin_id): array
    {
        $conn = sec4_db();
        try {
            $conn->begin_transaction();
            $st = $conn->prepare("SELECT status FROM requestform WHERE id = ? FOR UPDATE");
            $st->bind_param('i', $id);
            $st->execute();
            $rf = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$rf) throw new RuntimeException('ไม่พบคำร้อง');
            if ($rf['status'] !== 'pending') throw new RuntimeException('คำร้องนี้ถูกดำเนินการไปแล้ว');

            $st = $conn->prepare("SELECT name FROM admin WHERE id = ?");
            $st->bind_param('i', $admin_id);
            $st->execute();
            $admin = $st->get_result()->fetch_assoc();
            $st->close();
            if (!$admin) throw new RuntimeException('เลือกแอดมินผู้ปฏิเสธ');

            $st = $conn->prepare("UPDATE requestform SET status = 'rejected', admin_id = ? WHERE id = ?");
            $st->bind_param('ii', $admin_id, $id);
            $st->execute();
            $st->close();

            $conn->commit();
            $conn->close();
            return [true, "ปฏิเสธคำร้อง #$id แล้ว (โดย {$admin['name']})"];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, 'ปฏิเสธไม่สำเร็จ: ' . $e->getMessage()];
        }
    }

    private static function findTeam(mysqli $conn, int $countryId, int $sportId): ?int
    {
        $st = $conn->prepare("SELECT id FROM teams WHERE country_id = ? AND sport_id = ?");
        $st->bind_param('ii', $countryId, $sportId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        return $row ? (int)$row['id'] : null;
    }

    private static function getMember(mysqli $conn, int $id): ?array
    {
        $st = $conn->prepare("SELECT * FROM members WHERE id = ? FOR UPDATE");
        $st->bind_param('i', $id);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$row) return null;
        $row['categories'] = [];
        $st = $conn->prepare("SELECT sport_category_id FROM competitionat WHERE member_id = ?");
        $st->bind_param('i', $id);
        $st->execute();
        foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $row['categories'][] = (int)$r['sport_category_id'];
        $st->close();
        return $row;
    }

    /** @return array [ข้อความ[], new_member_id|null] */
    private static function applyHousing(mysqli $conn, array $rf, int $hotelId): array
    {
        $teamId = self::findTeam($conn, (int)$rf['country_id'], (int)$rf['sport_id']);
        if (!$teamId) throw new RuntimeException('ไม่พบทีมของประเทศนี้ในกีฬานี้');
        $notes = [];
        $newMemberId = null;

        if ($rf['type'] === 'replace_member') {
            $old = self::getMember($conn, (int)$rf['member_id']);
            if (!$old) throw new RuntimeException('ไม่พบสมาชิกเดิม');
            $in  = $rf['date_in'] ?? $old['date_in'];
            $out = $rf['date_out'] ?? $old['date_out'];
            $newMemberId = self::insertMember($conn, $rf, $teamId, $old['type'] ?: 'athlete', $old['payment_status'], $in, $out);

            $st = $conn->prepare("INSERT INTO competitionat (sport_category_id, member_id) SELECT sport_category_id, ? FROM competitionat WHERE member_id = ?");
            $st->bind_param('ii', $newMemberId, $old['id']);
            $st->execute(); $st->close();

            $oldOut = $old['date_out'];
            if ($in !== null && $old['date_in'] !== null && ($oldOut === null || $oldOut > $in)) $oldOut = max($old['date_in'], $in);
            $st = $conn->prepare("UPDATE members SET status = 'swap', date_out = ? WHERE id = ?");
            $st->bind_param('si', $oldOut, $old['id']);
            $st->execute(); $st->close();
            // คนเดิมถูกปักหมุดไว้ที่โรงแรมไหน คนใหม่ใช้เตียงนั้นต่อ
            if (!empty($old['stay_slot_date_id'])) HousingModel::pin($conn, $newMemberId, (int)$old['stay_slot_date_id']);

            $notes[] = "{$old['fname']} {$old['lname']} → {$rf['fname']} {$rf['lname']}" . ($in ? " (มาถึง $in)" : ' (ยังไม่มีวันเดินทาง)');
            $notes[] = 'ถ้าคนเดิมเช็กอินอยู่ โรงแรมกดเช็กเอาต์ที่หน้า Check-in ของ sec1 (มีป้าย "ถูกเปลี่ยนตัว")';
            $notes = array_merge($notes, HousingModel::growTeamBookings($conn, $teamId));

        } elseif ($rf['type'] === 'add_member') {
            $st = $conn->prepare("SELECT s.people_count_quota AS quota,
                                         (SELECT COUNT(*) FROM members m WHERE m.team_id = ? AND m.status <> 'swap') AS n
                                  FROM sports s WHERE s.id = ?");
            $st->bind_param('ii', $teamId, $rf['sport_id']);
            $st->execute();
            $q = $st->get_result()->fetch_assoc();
            $st->close();
            $pay = ((int)$q['n'] >= (int)$q['quota']) ? 'selfPay' : 'quota';

            $newMemberId = self::insertMember($conn, $rf, $teamId, $rf['role'] ?: 'athlete', $pay, $rf['date_in'], $rf['date_out']);
            $notes[] = "เพิ่ม {$rf['fname']} {$rf['lname']} ({$rf['date_in']} ถึง {$rf['date_out']})" . ($pay === 'selfPay' ? ' — เกิน quota ตั้งเป็นจ่ายเอง' : '');
            $m = HousingModel::getMembers($conn, [$teamId])[$newMemberId];
            $notes = array_merge($notes, HousingModel::placeMember($conn, $m, $hotelId));

        } elseif ($rf['type'] === 'extend_stay') {
            $m = self::getMember($conn, (int)$rf['member_id']);
            if (!$m) throw new RuntimeException('ไม่พบสมาชิก');
            if ($rf['date_out'] === null) throw new RuntimeException('คำร้องไม่มีวันกลับใหม่');
            $st = $conn->prepare("UPDATE members SET date_out = ?, payment_status = 'selfPay' WHERE id = ?");
            $st->bind_param('si', $rf['date_out'], $m['id']);
            $st->execute(); $st->close();
            $m['date_out'] = $rf['date_out'];
            $notes[] = "{$m['fname']} {$m['lname']} กลับวันที่ {$rf['date_out']} (คืนที่อยู่ต่อจ่ายเอง)";
            $notes[] = HousingModel::extendAfterElimination($conn, $m, $rf['date_out'], $hotelId);
        } else {
            throw new RuntimeException('ประเภทคำร้องไม่ถูกต้อง');
        }
        return [$notes, $newMemberId];
    }

    private static function insertMember(mysqli $conn, array $rf, int $teamId, string $type, string $pay, ?string $in, ?string $out): int
    {
        $passport = $rf['passport_id'] ?: ('NEW-' . $rf['id']);
        $st = $conn->prepare(
            "INSERT INTO members (passport_id, type, payment_status, fname, lname, status, team_id, gender, date_in, date_out)
             VALUES (?, ?, ?, ?, ?, 'active', ?, ?, ?, ?)"
        );
        $st->bind_param('sssssisss', $passport, $type, $pay, $rf['fname'], $rf['lname'], $teamId, $rf['gender'], $in, $out);
        $st->execute();
        $id = $conn->insert_id;
        $st->close();
        return $id;
    }
}
?>