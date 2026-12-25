<?php
ob_start(); // ให้ redirect หลังบันทึกฟอร์มทำงานได้ แม้จะพิมพ์ HTML ไปแล้ว

$controller = $_POST["controller"] ?? ($_GET["controller"] ?? "");
$action     = $_POST["action"] ?? ($_GET["action"] ?? "");
if ($controller == "" || $action == "") {
    $controller = 'cube';   // หน้าแรก = Cube View
    $action = 'index';
} ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Housing Hub Sec2</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="icon" type="image/png" href="../asianGameLogo.png">
</head>


<body class="bg-gray-200 p-5">
    <?php
    require("../components.php");
    render_header([
        ['name' => 'Home',              'href' => 'index.php?controller=cube&action=index'],
        ['name' => 'Accommodation',     'href' => 'index.php?controller=accommodation&action=index'],
        ['name' => 'Manage Slot',       'href' => 'index.php?controller=manageslot&action=index'],
        ['name' => 'Advance Booking',   'href' => 'index.php?controller=booking&action=home'],
        ['name' => 'Manage Slot Teams', 'href' => 'index.php?controller=slotteam&action=index'],
        ['name' => 'Accommodation Confirm', 'href' => 'index.php?controller=accommodationconfirm&action=index'],
    ]);
    ?>
    <?php require("routes.php"); ?>

</body>

</html>
