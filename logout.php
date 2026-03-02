<?php
require_once 'config/config.php';
$user = new User();
$user->logout();
redirect('login.php');
