<?php require 'config/App.php'; redirect(Auth::user() ? 'pages/dashboard.php' : 'login.php');
