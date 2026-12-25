<?php 
Class SportController {
    public function home(){
        $rows = Sports::getAll(); 
        require("views/sports/home.php");
    }

    public function search(){
        $rows = Sports::Search();
        require_once("views/sports/home.php");
    }
    
    public function newSport(){
        Sports::add($_POST['name'], $_POST['people_count_quota']);
        require_once("views/sports/home.php");
    }

    public function editSport(){
        Sports::Update($_POST['id'], $_POST['name'], $_POST['people_count_quota']);
        require_once("views/sports/home.php");
    }

    public function deleteSport(){
        Sports::Delete($_POST['id']);
        require_once("views/sports/home.php");
    }
}
?>