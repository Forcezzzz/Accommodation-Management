<?php
/**
 * AccommodationConfirmModel — หน้า Accommodation Confirm: โรงแรมกรอกจำนวนห้องที่จะใช้
 * รายชื่อโรงแรมและรายการจองดึงจาก BookingModel
 */
class AccommodationConfirmModel {

    // ------------------------------------------------------------------
    // หน้า Accommodation Confirm: โรงแรมกรอกจำนวนห้อง
    // ------------------------------------------------------------------

    public static function setRooms(int $slotDateId, int $rooms): array {
        if ($rooms < 0 || $rooms > 5000) return [false, 'จำนวนห้องไม่ถูกต้อง'];
        $conn = sec2_db();
        try {
            $conn->begin_transaction();
            $st = $conn->prepare("UPDATE slotdate SET realquantity_room = ? WHERE id = ?");
            $st->bind_param('ii', $rooms, $slotDateId);
            $st->execute();
            $st->close();
            $st = $conn->prepare("UPDATE lockhotel SET quantity_room = ? WHERE slot_date_id = ?");
            $st->bind_param('ii', $rooms, $slotDateId);
            $st->execute();
            $st->close();
            $conn->commit();
            $conn->close();
            return [true, $rooms > 0 ? "ยืนยัน $rooms ห้องแล้ว" : 'ล้างจำนวนห้องแล้ว (กลับเป็นรอยืนยัน)'];
        } catch (Throwable $e) {
            try { $conn->rollback(); } catch (Throwable $ignore) {}
            $conn->close();
            return [false, $e->getMessage()];
        }
    }
}
