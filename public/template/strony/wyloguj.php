<?php
require_once('../config/config.php');

cookies_destroy_session();

header('Location: logowanie.php');
exit;
