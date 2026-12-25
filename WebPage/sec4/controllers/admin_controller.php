<?php
class AdminController {
 
    public function home(){
        $filters = admin::getFilters();
        $admins  = admin::getAdmins();
        $hotels  = admin::getHotels();
        $grouped = admin::getGrouped(
            $_GET['type']    ?? '',
            $_GET['country'] ?? '',
            $_GET['sport']   ?? ''
        );
        require("views/admin/home.php");   // adjust the path to match yours
    }
 
    public function approve(){
        [$ok, $msg] = admin::approve((int)$_POST['id'], (int)($_POST['admin_id'] ?? 0), (int)($_POST['accommodation_id'] ?? 0));

        // Go back to the same page with the same filters
        $q = http_build_query(array_filter([
            'controller' => 'admin',
            'action'     => 'home',
            'type'       => $_POST['type']    ?? '',
            'country'    => $_POST['country'] ?? '',
            'sport'      => $_POST['sport']   ?? '',
        ]));
        sec4_redirect("index.php?$q", $ok, $msg);
    }

    public function edit(){
        [$ok, $msg] = admin::updateRequest((int)($_POST['id'] ?? 0), $_POST);

        // Go back to the same page with the same filters
        $q = http_build_query(array_filter([
            'controller' => 'admin',
            'action'     => 'home',
            'type'       => $_POST['type']    ?? '',
            'country'    => $_POST['country'] ?? '',
            'sport'      => $_POST['sport']   ?? '',
        ]));
        sec4_redirect("index.php?$q", $ok, $msg);
    }

    public function reject(){
        [$ok, $msg] = admin::rejectRequest((int)($_POST['id'] ?? 0), (int)($_POST['admin_id'] ?? 0));

        $q = http_build_query(array_filter([
            'controller' => 'admin',
            'action'     => 'home',
            'type'       => $_POST['type']    ?? '',
            'country'    => $_POST['country'] ?? '',
            'sport'      => $_POST['sport']   ?? '',
        ]));
        sec4_redirect("index.php?$q", $ok, $msg);
    }
}
?>