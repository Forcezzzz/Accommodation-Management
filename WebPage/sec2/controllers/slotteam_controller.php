<?php
// หน้า Manage Slot Teams: ใส่ทีมลง slot, สลับ slot, บันทึกชนะ/ตกรอบ (คืนห้อง)
class SlotTeamController {

    function index() {
        $categories  = ManageSlotModel::getCategories();
        $category_id = (int)($_GET['cat'] ?? 0);
        $category    = $category_id ? ManageSlotModel::getCategory($category_id) : null;
        $stages      = $category ? ManageSlotModel::getStages($category_id) : [];

        $stage_id = (int)($_GET['stage'] ?? 0);
        $stage = null;
        foreach ($stages as $s) {
            if ((int)$s['stage_id'] === $stage_id) $stage = $s;
        }
        $seats = $stage ? SlotTeamModel::getSeats($stage_id) : [];
        $teams = $stage ? SlotTeamModel::getTeamsForStage($stage_id) : [];
        $prev_hotels = $stage ? SlotTeamModel::previousHotels($stage_id) : [];
        require("views/slotteam/index.php");
    }

    private function back() {
        $cat = (int)($_POST['cat'] ?? 0);
        $stage = (int)($_POST['stage'] ?? 0);
        return "index.php?controller=slotteam&action=index&cat=$cat&stage=$stage";
    }

    function assign() {
        [$ok, $msg] = SlotTeamModel::assignTeam((int)($_POST['slot_id'] ?? 0), (int)($_POST['team_id'] ?? 0), !empty($_POST['keep_hotel']));
        sec2_redirect($this->back(), $ok, $msg);
    }

    function clear() {
        [$ok, $msg] = SlotTeamModel::clearTeam((int)($_POST['slot_id'] ?? 0));
        sec2_redirect($this->back(), $ok, $msg);
    }

    function swap() {
        [$ok, $msg] = SlotTeamModel::swapSeats((int)($_POST['slot_id'] ?? 0), (int)($_POST['other_slot_id'] ?? 0));
        sec2_redirect($this->back(), $ok, $msg);
    }

    function keepHotel() {
        [$ok, $msg] = SlotTeamModel::keepHotel((int)($_POST['slot_id'] ?? 0));
        sec2_redirect($this->back(), $ok, $msg);
    }

    function deleteSeat() {
        [$ok, $msg] = ManageSlotModel::deleteSeat((int)($_POST['slot_id'] ?? 0));
        sec2_redirect($this->back(), $ok, $msg);
    }

    function win() {
        [$ok, $msg] = SlotTeamModel::setWin((int)($_POST['slot_id'] ?? 0));
        sec2_redirect($this->back(), $ok, $msg);
    }

    function lose() {
        $checkout = sec2_date($_POST['checkout_date'] ?? '');
        [$ok, $msg] = SlotTeamModel::setLose((int)($_POST['slot_id'] ?? 0), $checkout);
        sec2_redirect($this->back(), $ok, $msg);
    }
}
