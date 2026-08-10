<?php
require __DIR__ . '/lib.php';

if (is_logged_in()) {
    header('Location: /upload.php');
} else {
    header('Location: /login.php');
}
exit;
