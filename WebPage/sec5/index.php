<?php
if (isset($_POST["controller"])) $controller = $_POST["controller"];
else $controller = $_GET["controller"];
if (isset($_POST["action"])) $action = $_POST["action"];
else $action = $_GET["action"];
if($controller == "" || $action == ""){
    $controller = 'pages';
    $action = 'home';
} ?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Housing Hub</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../main.css">
    <link rel="icon" type="image/png" href="../asianGameLogo.png">
</head>


<body class="bg-gray-200 p-5 text-xl relative ">
    <?php 
    require("../components.php");
    render_header([
        [
        'name' => 'home',
        'href' => 'index.php?controller=pages&action=home'
    ],
        [
        'name' => 'Sport',
        'href' => 'index.php?controller=sport&action=home'
    ],
        [
        'name' => 'SportCategory',
        'href' => 'index.php?controller=sportCategory&action=home'
    ],
        [
        'name' => 'Stage',
        'href' => 'index.php?controller=stage&action=home'
    ],
    ]);

    ?>
    <!-- <?php echo "controller = $controller, action = $action<br>"; ?> -->
    <?php require("routes.php"); ?>
</body>

</html>