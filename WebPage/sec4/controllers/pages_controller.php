<?php
Class PagesController {
    // Home: สรุปภาพรวมการจ่ายเงินทั้งหมด
    public function home(){
        $as_of = sec4_date($_GET['as_of'] ?? '') ?? date('Y-m-d');
        $rows = PaymentModel::bookings($as_of);
        $summary = PaymentModel::summary($rows);
        require("views/home.php");
    }
    public function error(){
        require("views/error.php");
    }
}
?>