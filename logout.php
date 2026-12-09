<?php
require_once "includes/functions.php";
start_session();
session_destroy();
header("Location: index.php");
exit();
