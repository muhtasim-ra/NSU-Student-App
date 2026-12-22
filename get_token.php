<?php
define("JSON_RESPONSE", true);
require_once "includes/app.php";
require_login();
send_json(["csrf_token" => $_SESSION["csrf_token"]]);
