<?php
// หน้า Manage Slot: เลือกประเภทกีฬา แล้วสร้าง slot ทีละรอบ (แอดมินกรอกเอง ระบบเสนอค่าให้)
class ManageSlotController {

    function index() {
        $categories  = ManageSlotModel::getCategories();
        $category_id = (int)($_GET['cat'] ?? 0);
        $category    = $category_id ? ManageSlotModel::getCategory($category_id) : null;
        $stages      = $category ? ManageSlotModel::getStages($category_id) : [];
        require("views/manageslot/index.php");
    }

    function createSeats() {
        $cat = (int)($_POST['cat'] ?? 0);
        [$ok, $msg] = ManageSlotModel::createSeats((int)($_POST['stage_id'] ?? 0), (int)($_POST['zone_id'] ?? 0), (int)($_POST['count'] ?? 0));
        sec2_redirect("index.php?controller=manageslot&action=index&cat=$cat", $ok, $msg);
    }

    function deleteEmpty() {
        $cat = (int)($_POST['cat'] ?? 0);
        [$ok, $msg] = ManageSlotModel::deleteEmptySlots((int)($_POST['stage_id'] ?? 0));
        sec2_redirect("index.php?controller=manageslot&action=index&cat=$cat", $ok, $msg);
    }

    function deleteSeat() {
        $cat = (int)($_POST['cat'] ?? 0);
        [$ok, $msg] = ManageSlotModel::deleteSeat((int)($_POST['slot_id'] ?? 0));
        sec2_redirect("index.php?controller=manageslot&action=index&cat=$cat", $ok, $msg);
    }
}
