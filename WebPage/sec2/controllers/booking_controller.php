<?php
// หน้า Advance Booking: จอง slot ลงโรงแรมเป็นจำนวนคน + กัน buffer + รายการจอง
class BookingController {

    public function home(): void {
        $categories  = ManageSlotModel::getCategories();
        $category_id = (int)($_GET['cat'] ?? 0);
        $category    = $category_id ? ManageSlotModel::getCategory($category_id) : null;
        $stages      = $category ? ManageSlotModel::getStages($category_id) : [];

        $stage_id = (int)($_GET['stage'] ?? 0);
        $stage = null;
        foreach ($stages as $s) {
            if ((int)$s['stage_id'] === $stage_id) $stage = $s;
        }

        $seats = [];
        $hotels = [];
        $prev_hotels = $stage ? BookingModel::previousRoundHotels($stage_id) : [];
        $default_people = $category ? ManageSlotModel::suggestedPeople($category) : 1;
        if ($stage) {
            $seats  = BookingModel::getUnbookedSeats($stage_id);
            $hotels = BookingModel::getHotelsWithFree(array_keys($stage['zones']), $stage['suggest_checkin'], $stage['suggest_lock_to']);
        }

        $filter_zone = (int)($_GET['zone'] ?? 0);
        $zones       = BookingModel::getZones();
        $all_hotels  = BookingModel::getAllHotels();
        $bookings    = BookingModel::getBookings($filter_zone);

        require("views/booking/home.php");
    }

    private function back(): string {
        $q = ['controller' => 'booking', 'action' => 'home'];
        foreach (['cat', 'stage', 'zone'] as $k) {
            if (!empty($_POST[$k])) $q[$k] = (int)$_POST[$k];
        }
        return 'index.php?' . http_build_query($q);
    }

    public function create(): void {
        [$ok, $msg] = BookingModel::createSeatBookings($_POST);
        sec2_redirect($this->back(), $ok, $msg);
    }

    public function buffer(): void {
        [$ok, $msg] = BookingModel::createBuffer($_POST);
        sec2_redirect($this->back(), $ok, $msg);
    }

    public function cancel(): void {
        [$ok, $msg] = BookingModel::cancelBooking((int)($_POST['slot_date_id'] ?? 0));
        sec2_redirect($this->back(), $ok, $msg);
    }
}
