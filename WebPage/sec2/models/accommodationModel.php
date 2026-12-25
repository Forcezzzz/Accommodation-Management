<?php 

class AccommodationModel {
    public static function getAll(){
        require("../connection_connect.php");
        // เชื่อมตารางแบบ 1:M เพื่อนำชื่อโซนมาแสดง
        $sql = "SELECT 
            a.id AS acc_id,
            a.name AS acc_name,
            a.lat,
            a.lng,
            a.gmail,
            a.phone,
            a.price,
            a.bank_account,
            a.account_number,
            a.account_name,
            a.capacity,
            a.zone_id,
            z.name AS zone_name,
            z.detail
        FROM `accommodation` AS a
        INNER JOIN `zone` AS z ON a.zone_id = z.id;";
        $result = $conn->query($sql);
        $rows = $result->fetch_all(MYSQLI_ASSOC); 

        require("../connection_close.php");

        return $rows;

    }

    // ค้นหาตามชื่อ (LIKE) และ/หรือโซน ($zoneid = 'all' คือทุกโซน)
    public static function search($name, $zoneid){
        require("../connection_connect.php");
        $sql = "SELECT 
            a.id AS acc_id,
            a.name AS acc_name,
            a.lat,
            a.lng,
            a.gmail,
            a.phone,
            a.price,
            a.bank_account,
            a.account_number,
            a.account_name,
            a.capacity,
            a.zone_id,
            z.name AS zone_name,
            z.detail
        FROM `accommodation` AS a
        INNER JOIN `zone` AS z ON a.zone_id = z.id
        WHERE 1=1";

        $types  = "";
        $params = [];

        if ($name !== '') {
            $sql .= " AND a.name LIKE ?";
            $types .= "s";
            $params[] = "%" . $name . "%";
        }
        if ($zoneid !== 'all' && $zoneid !== '') {
            $sql .= " AND a.zone_id = ?";
            $types .= "i";
            $params[] = (int)$zoneid;
        }
        $sql .= " ORDER BY a.id";

        $stmt = $conn->prepare($sql);
        if ($types !== "") {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        require("../connection_close.php");
        return $rows;
    }

    public static function add($d){
        require("../connection_connect.php");
        $ok = false;
        try {
            $sql = "INSERT INTO `accommodation`
                (name, lat, lng, gmail, phone, price, bank_account, account_number, account_name, capacity, zone_id)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssdsssii",
                $d['name'], $d['lat'], $d['lng'], $d['gmail'], $d['phone'], $d['price'],
                $d['bank_account'], $d['account_number'], $d['account_name'],
                $d['capacity'], $d['zone_id']);
            $ok = $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            $ok = false;
        }
        require("../connection_close.php");
        return $ok;
    }

    public static function update($id, $d){
        require("../connection_connect.php");
        $ok = false;
        try {
            $sql = "UPDATE `accommodation` SET
                name = ?, lat = ?, lng = ?, gmail = ?, phone = ?, price = ?,
                bank_account = ?, account_number = ?, account_name = ?,
                capacity = ?, zone_id = ?
                WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssdsssiii",
                $d['name'], $d['lat'], $d['lng'], $d['gmail'], $d['phone'], $d['price'],
                $d['bank_account'], $d['account_number'], $d['account_name'],
                $d['capacity'], $d['zone_id'], $id);
            $ok = $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            $ok = false;
        }
        require("../connection_close.php");
        return $ok;
    }

    // คืน false ถ้าลบไม่ได้ (เช่น ถูกอ้างอิงใน slotdate / lockhotel)
    public static function delete($id){
        require("../connection_connect.php");
        $ok = false;
        try {
            $stmt = $conn->prepare("DELETE FROM `accommodation` WHERE id = ?");
            $stmt->bind_param("i", $id);
            $ok = $stmt->execute();
            $stmt->close();
        } catch (Throwable $e) {
            $ok = false;
        }
        require("../connection_close.php");
        return $ok;
    }
}

?>