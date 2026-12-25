<?php
require_once("helper/util.php");

$controllers = array(
    'pages'                => ['home', 'error'],
    'accommodation'        => ['index', 'search', 'newAccommodation', 'editAccommodation', 'deleteAccommodation'],
    'manageslot'           => ['index', 'createSeats', 'deleteSeat', 'deleteEmpty'],
    'booking'              => ['home', 'create', 'buffer', 'cancel'],
    'slotteam'             => ['index', 'assign', 'clear', 'swap', 'win', 'lose', 'deleteSeat', 'keepHotel'],
    'cube'                 => ['index'],
    'accommodationconfirm' => ['index', 'setRooms'],
);

// action ที่แก้ข้อมูล ต้องส่งมาแบบ POST เท่านั้น
$post_only = ['createSeats', 'deleteSeat', 'deleteEmpty', 'keepHotel', 'create', 'buffer', 'cancel', 'assign', 'clear', 'swap', 'win', 'lose', 'setRooms',
              'newAccommodation', 'editAccommodation', 'deleteAccommodation'];

function call($controller, $action)
{
    require("controllers/" . $controller . "_controller.php");
    switch ($controller) {
        case "pages":
            $controller_obj = new PagesController();
            break;
        case "accommodation":
            require("models/AccommodationModel.php");
            require("models/ZoneModel.php");
            $controller_obj = new AccommodationController();
            break;
        case "manageslot":
            require("models/ManageSlotModel.php");
            $controller_obj = new ManageSlotController();
            break;
        case "booking":
            require("models/ManageSlotModel.php");
            require("models/BookingModel.php");
            $controller_obj = new BookingController();
            break;
        case "slotteam":
            require("models/ManageSlotModel.php");
            require("models/BookingModel.php");
            require("models/SlotTeamModel.php");
            $controller_obj = new SlotTeamController();
            break;
        case "cube":
            require("models/BookingModel.php");
            require("models/CubeModel.php");
            $controller_obj = new CubeController();
            break;
        case "accommodationconfirm":
            require("models/BookingModel.php");
            require("models/AccommodationConfirmModel.php");
            $controller_obj = new AccommodationConfirmController();
            break;
    }
    $controller_obj->{$action}();
}

if (array_key_exists($controller, $controllers) && in_array($action, $controllers[$controller])) {
    if (in_array($action, $post_only) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        call('pages', 'error');
    } else {
        call($controller, $action);
    }
} else {
    call('pages', 'error');
}
?>
