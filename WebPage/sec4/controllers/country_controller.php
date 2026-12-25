<?php 
Class CountryController {
    public function home(){
        $rows = Country::getAll(); 
        require("views/country/home.php");
    }

    public function search(){
        $rows = Country::Search();
        require_once("views/country/home.php");
    }
    
    public function newCountry(){
        Country::add($_POST['name']);
        require_once("views/country/home.php");
    }

    public function editCountry(){
        Country::Update($_POST['id'], $_POST['name']);
        require_once("views/country/home.php");
    }

    public function deleteCountry(){
        Country::Delete($_POST['id']);
        require_once("views/country/home.php");
    }
}
?>