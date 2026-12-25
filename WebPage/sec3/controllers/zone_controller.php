<?php
class ZoneController {

     public function home(){
         $rows = ZoneModel::getAll(); 
        require("views/zone/zone.php");

    }
    public function search(){
        $rows = ZoneModel::Search();
        require_once("views/zone/zone.php");
    }
    
    public function newZone(){
         ZoneModel::add($_POST['name'], $_POST['detail']);
        require_once("views/zone/zone.php");
    }

    public function editZone(){
         ZoneModel::Update($_POST['id'], $_POST['name'], $_POST['detail']);
        require_once("views/zone/zone.php");
    }

    public function deleteZone(){
         ZoneModel::Delete($_POST['id']);
        require_once("views/zone/zone.php");
    }

}
?>