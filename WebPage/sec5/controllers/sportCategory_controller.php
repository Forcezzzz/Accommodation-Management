<?php 
Class SportCategoryController {
    public function home(){
        $sports = sportCategory::getAllWithCategories();
        require("views/sportCategory/home.php");
    }

    public function search(){
        $sports = sportCategory::getAllWithCategories($_GET['name'] ?? '');
        require("views/sportCategory/home.php");
    }
    
    public function newCategory(){
        sportCategory::addCategory($_POST['sport_id'], $_POST['name']);
    }

    
    public function editCategory(){
        sportCategory::Update($_POST['id'], $_POST['name']);
        require_once("views/sportCategory/home.php");
    }

    public function deleteCategory(){
        sportCategory::Delete($_POST['id']);
        require_once("views/sportCategory/home.php");
    }
}
?>