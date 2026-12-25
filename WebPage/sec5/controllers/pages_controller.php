<?php 
Class PagesController {
    public function home(){
        require_once("models/dashboard_model.php");
 
        $keyword = trim($_GET['q'] ?? '');
 
        $summary = DashboardModel::getSummary();
        $sports  = DashboardModel::getCompetitionTree($keyword);
 
        require("views/home.php");
    }
    public function error(){
        require("views/error.php");
    }

    
}
?>