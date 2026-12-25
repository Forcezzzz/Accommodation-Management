<?php

$controllers = array(
    'pages'=>['home','error'],
    'sport'=> ['home','add','search','update','delete','newSport','editSport','deleteSport'],
    'sportCategory'=>['home','search','update','delete','editCategory','deleteCategory','newCategory'],
    'stage'=>['home','deleteStage','search','newStage','editStage']
    );

function call($controller, $action)
{
    require("controllers/".$controller."_controller.php");
    switch($controller)
    {
        case "pages": 
            require("models/dashboard_model.php");
            $controller_obj = new PagesController();
        break;
        case "sport":
            require("models/sportModel.php");
            $controller_obj = new SportController();
        break;
        case "sportCategory":
            require("models/sportCategoryModel.php");
            $controller_obj = new SportCategoryController();
        break;
        case "stage":
            require("models/stageModel.php");
            $controller_obj = new StageController();
        break;

    }
    $controller_obj->{$action}();
}

if(array_key_exists($controller, $controllers))
{
    if(in_array($action, $controllers[$controller]))
    {   
        call($controller, $action);
    }
    else
    {
        call('pages', 'error');
    }
}
else
{
    call('pages', 'error');
}
?>