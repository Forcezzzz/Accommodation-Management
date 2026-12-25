<?php 

class ZoneModel {
    public static function getAll(){
     require("../connection_connect.php");
        // เชื่อมตารางแบบ 1:M เพื่อนำชื่อโรงพยาบาลมาแสดง
        $sql = "SELECT * FROM zone;";
        $result = $conn->query($sql);
        $rows = $result->fetch_all(MYSQLI_ASSOC); 

        require("../connection_close.php");
        //  $count = $result->num_rows;
        // echo "พบข้อมูลทั้งหมด: " . $count . " รายการ";

        return $rows;
    }
}


?>