<?php

include_once 'config.php';
include_once 'auth.php';

logout_user();
header('Location: ' . SITE_URL . '/');
exit;
