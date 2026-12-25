<?php
class ArenaModel {

    public static function getAll() {
        require("../connection_connect.php");
        $sql = "SELECT arena.*, zone.name AS zone_name FROM arena JOIN zone ON arena.zone_id = zone.id";
        $result = $conn->query($sql);
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");
        return $rows;
    }

    public static function Search()
    {
        $name = $_GET['name'];
        require("../connection_connect.php");
        $sql = "SELECT arena.*, zone.name AS zone_name FROM arena JOIN zone ON arena.zone_id = zone.id WHERE arena.name LIKE '%$name%'";
        $result = $conn->query($sql);
        $rows = $result->fetch_all(MYSQLI_ASSOC); 
        require("../connection_close.php");
        return $rows;
    }

    public static function add($name, $detail, $lng, $lat, $zone_id)
    {
        require("../connection_connect.php");
        $sql = "INSERT INTO arena(name, detail, lng, lat, zone_id) VALUES('$name', '$detail', '$lng', '$lat', '$zone_id')";
        $result = $conn->query($sql);
        require("../connection_close.php");
        header("Location:index.php?controller=arena&action=home");
    }

    public static function Update($id, $name, $detail, $lng, $lat, $zone_id)
    {
        require("../connection_connect.php");
        $sql = "UPDATE arena
        SET name='$name', detail='$detail', lng='$lng', lat='$lat', zone_id='$zone_id'
        WHERE id='$id'";
        $result = $conn->query($sql);
        require("../connection_close.php");
        header("Location:index.php?controller=arena&action=home");
    }

    public static function Delete($id)
    {
        require("../connection_connect.php");
        $sql = "DELETE FROM arena WHERE id = '$id'";
        $result = $conn->query($sql);
        require("../connection_close.php");
        header("Location:index.php?controller=arena&action=home");
    }
}
?>