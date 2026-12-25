<?php
// หน้า Cube View: เลือกโซน ดูตาราง วันที่ × โรงแรม (จำนวนคนที่จอง / ความจุ)
class CubeController {

    function index() {
        $zones = BookingModel::getZones();
        $zone_id = (int)($_GET['zone'] ?? 0);
        if ($zone_id <= 0 && $zones) {
            // เปิดมาที่โซนแรกที่มีการจอง (ไม่มีเลย = โซนแรก)
            $zone_id = (int)$zones[0]['zone_id'];
            $conn = sec2_db();
            $row = $conn->query("SELECT a.zone_id FROM slotdate sd INNER JOIN accommodation a ON a.id = sd.accommodation_id ORDER BY a.zone_id LIMIT 1")->fetch_assoc();
            $conn->close();
            if ($row) $zone_id = (int)$row['zone_id'];
        }
        $category_id = (int)($_GET['cat'] ?? 0);
        $cube = CubeModel::build($zone_id, $category_id);
        require("views/cube/index.php");
    }
}
