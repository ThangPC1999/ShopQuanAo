<?php
require __DIR__ . '/../app/bootstrap.php';
if (is_post()) { check_csrf(); $_SESSION = []; session_destroy(); }
redirect('admin/login.php');
