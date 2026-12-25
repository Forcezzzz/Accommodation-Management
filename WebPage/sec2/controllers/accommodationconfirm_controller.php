<?php
// หน้า Accommodation Confirm: โรงแรมเลือกชื่อตัวเอง ดูรายการที่ถูกจอง (จำนวนคน) แล้วกรอกจำนวนห้อง
class AccommodationConfirmController {

    function index() {
        $hotels = BookingModel::getAllHotels();
        $acc_id = (int)($_GET['acc'] ?? 0);
        $hotel = null;
        foreach ($hotels as $h) if ((int)$h['acc_id'] === $acc_id) $hotel = $h;
        $bookings = $hotel ? BookingModel::getBookings(0, $acc_id) : [];
        require("views/accommodationconfirm/index.php");
    }

    function setRooms() {
        $acc = (int)($_POST['acc'] ?? 0);
        [$ok, $msg] = AccommodationConfirmModel::setRooms((int)($_POST['slot_date_id'] ?? 0), (int)($_POST['rooms'] ?? -1));
        sec2_redirect("index.php?controller=accommodationconfirm&action=index&acc=$acc", $ok, $msg);
    }
}
