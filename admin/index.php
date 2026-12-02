<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
redirect(emp() ? 'admin/dashboard.php' : 'admin/login.php');
