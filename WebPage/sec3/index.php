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
    <title>Housing Hub Sec3</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="icon" type="image/png" href="../asianGameLogo.png">
</head>


<body class="bg-gray-200 p-5">
     <?php 
    require("../components.php");
    render_header([
        [
        'name' => 'Home',
        'href' => 'index.php?controller=pages&action=home'
    ],
        [
        'name' => 'Zone',
        'href' =>  'index.php?controller=zone&action=home'
    ],
        [
        'name' => 'Arena',
        'href' => 'index.php?controller=arena&action=home'
    ],
    [
        'name' => 'Member',
        'href' => 'index.php?controller=member&action=home'
    ],
        
    
    ]);


    
    ?>
    <div class="mt-4">
    <?php 
   
    require_once("routes.php"); 
    ?>

</div>
  


</body>

</html>