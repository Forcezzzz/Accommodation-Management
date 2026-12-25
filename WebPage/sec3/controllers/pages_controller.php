<?php
class PagesController {
    public function home(){
        require_once("models/ZoneModel.php");
        require_once("models/ArenaModel.php");
        require_once("models/MemberModel.php");
        require_once("models/HomeModel.php");

        $data = HomeModel::getData();
        extract($data); // ได้ $zoneTree, $grouped, $zoneTotal, $arenaTotal, $memberTotal

        require("views/home.php");
    }
    public function error(){
        require("views/error.php");
    }
}
?>