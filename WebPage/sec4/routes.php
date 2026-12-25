<?php

$controllers = array(
    'pages'=>['home','error'],
    'country'=> ['home','add','search','update','delete','newCountry','editCountry','deleteCountry'],
    'admin'=>['home','approve','edit','reject','getAdmins'],
    'payment'=>['home','pay','payHotel']
    );

function call($controller, $action)
{
    require("controllers/".$controller."_controller.php");
    
    switch($controller)
    {
        case "pages": 
            // Home page = payment overview
            require_once("helper/util.php");
            require_once("models/HousingModel.php");
            require_once("models/PaymentModel.php");
            $controller_obj = new PagesController();
        break;
        case "country":
            require("models/countryModel.php");
            $controller_obj = new CountryController();
        break;
        case "payment":
            require_once("helper/util.php");
            require_once("models/HousingModel.php");
            require_once("models/adminModel.php");
            require_once("models/PaymentModel.php");
            $controller_obj = new PaymentController();
        break;
        case "admin":
            require_once("helper/util.php");
            require_once("models/HousingModel.php");
            require_once("models/adminModel.php");
            $controller_obj = new AdminController();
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