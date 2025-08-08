<?php
require_once '../core/auth.php';
isLoggedIn()
    ? header('Location: /vishva/public/dashboard.php')
    : header('Location: /vishva/web/login.php');
