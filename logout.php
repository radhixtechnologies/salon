<?php
require_once __DIR__ . '/config/app.php';
unset($_SESSION['customer_id']);
flash('info', 'You have been logged out.');
redirect('index.php');
