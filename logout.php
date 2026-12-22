<?php
require_once "includes/app.php";
require_valid_post();

$_SESSION = [];
session_destroy();
redirect("login.php");
