<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'helpers/calculationService.php';

session_start();
$division = (int)($_POST['division'] ?? 1);
    // exit('tftfr'.$division);
$calc = new Calculation();
echo $calc->generateChart($division);
