<?php

$controllers = array(
    'pages'=>['home','error'],
    'zone'=> ['home','add','search','update','delete','addForm','newZone','editZone','deleteZone'],
    'arena'=> ['home','add','search','update','delete','addForm','newArena','editArena','deleteArena'],
    'member'=> ['home','add','search','update','delete','addForm','newMember','editMember','deleteMember']
    );

function call($controller, $action)
{
    
    require("controllers/".$controller."_controller.php");
    switch($controller)
    {
        case "pages": 
            $controller_obj = new PagesController();
        break;
        case "zone":
            require("models/ZoneModel.php");
            $controller_obj = new ZoneController();
       
        break;
        case "arena":
            require("models/ArenaModel.php");
            $controller_obj = new ArenaController();
       
        break;
        case "member":
            require("models/MemberModel.php");
            $controller_obj = new MemberController();
       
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