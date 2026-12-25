<?php
class StageController {
    public function home(){
        $sports = Stage::getAllNested();
        $arenas = Stage::getAllArenas();
        require("views/stage/home.php");
    }

    public function search(){
        $sports = Stage::getAllNested($_GET['name'] ?? '');
        $arenas = Stage::getAllArenas();
        require("views/stage/home.php");
    }

    public function newStage(){
        Stage::add($_POST['category_id'], $_POST['name'], $_POST['start_date'],
                   $_POST['end_date'], (int)$_POST['count_team'], $_POST['arena_ids'] ?? []);
    }

    public function editStage(){
        Stage::edit($_POST['id'], $_POST['name'], $_POST['start_date'],
                    $_POST['end_date'], (int)$_POST['count_team'], $_POST['arena_ids'] ?? []);
    }

    public function deleteStage(){
        Stage::remove($_POST['id']);
    }
}
?>