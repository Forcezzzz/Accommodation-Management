<?php
class ZoneModel {

    public static function getAll() {
        
        require("../connection_connect.php");
        $sql = "SELECT * FROM zone";
        $result = $conn->query($sql);
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        require("../connection_close.php");
        return $rows;
    }

    public static function Search()
    {
        $name = $_GET['name'];
        require("../connection_connect.php");
        $sql = "SELECT * FROM zone WHERE name LIKE '%$name%'";
        $result = $conn->query($sql);
        $rows = $result->fetch_all(MYSQLI_ASSOC); 
        require("../connection_close.php");
        return $rows;

    }

    public static function add($name,$detail)
    {
        require("../connection_connect.php");
        $sql = "INSERT INTO zone(name, detail) VALUES('$name', '$detail')";
        $result = $conn->query($sql);
        require("../connection_close.php");
        header("Location:index.php?controller=zone&action=home");
    }
    public static function Update($id, $name,$detail)
    {
        $id = $_POST['id'];
        $name = $_POST['name'];
        $detail = $_POST['detail'];

        require("../connection_connect.php");
        $sql = "UPDATE zone
        SET name='$name', detail='$detail'
        WHERE id='$id'";
        $result = $conn->query($sql);

        require("../connection_close.php");
        header("Location:index.php?controller=zone&action=home");
    }
    public static function Delete($id)
    {
        $id = $_POST['id'];


        require("../connection_connect.php");
        $sql = "DELETE FROM zone WHERE id = '$id'";
        $result = $conn->query($sql);

        require("../connection_close.php");
        header("Location:index.php?controller=zone&action=home");
    }
}
?>