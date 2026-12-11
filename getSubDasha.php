<?php
session_start();
require_once 'helpers/calculationService.php';
require_once 'helpers/basics.php';
$lord = $_POST['lord'] ?? null;
$start = $_POST['start'] ?? null;
$remaining = json_decode($_POST['remaining'], true);

$calc = new Calculation();

// from session (you already have this)

$sub = $calc->getAntarDashaTimeline(
    $lord,
    $start,
    $remaining
);

// Render rows
foreach ($sub as $s) {
    echo "<tr class='sub-dasha'>
            <td></td>
            <td>".planetName($s['lord'])."</td>
            <td>{$s['start']}</td>
            <td>{$s['end']}</td>
          </tr>";
}
