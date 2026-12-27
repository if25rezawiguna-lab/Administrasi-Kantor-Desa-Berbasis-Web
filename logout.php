<?php require 'config/App.php'; if (Auth::user()) Auth::logout(); header('Location: ' . url('login.php')); exit;
