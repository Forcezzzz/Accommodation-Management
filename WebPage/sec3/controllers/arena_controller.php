<?php
require_once('models/ZoneModel.php');

class ArenaController {

    public function home(){
        $rows = ArenaModel::getAll(); 
        $zones = ZoneModel::getAll(); 
        require("views/arena/arena.php");
    }

    public function search(){
        $rows = ArenaModel::Search();
        $zones = ZoneModel::getAll(); 
        require_once("views/arena/arena.php");
    }
    
    public function newArena(){
        ArenaModel::add($_POST['name'], $_POST['detail'], $_POST['lng'], $_POST['lat'], $_POST['zone_id']);
        require_once("views/arena/arena.php");
    }

    public function editArena(){
        ArenaModel::Update($_POST['id'], $_POST['name'], $_POST['detail'], $_POST['lng'], $_POST['lat'], $_POST['zone_id']);
        require_once("views/arena/arena.php");
    }

    public function deleteArena(){
        ArenaModel::Delete($_POST['id']);
        require_once("views/arena/arena.php");
    }

}
?>