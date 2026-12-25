<?php 

Class PagesController{
    // หน้า Home ของ sec2 = Cube View
    public function home(){
        header('Location: index.php?controller=cube&action=index');
        exit;
    }
    public function error(){
        require("views/error.php");
    }
}

?>