<?php
/* echo "<pre>";
print_r($_POST);
echo "</pre>"; */
include 'apis/location.php'; // Adjust path if needed
include 'helpers/calculationService.php';
include 'helpers/basics.php';
include 'helpers/cacheService.php';
session_start();
$dateTime = $_POST['datetime'];
$city = $_POST['city'];
list($date, $time)  = explode('T', $dateTime);
list($year, $month, $day) = explode('-', $date);
list($hour, $minute) = explode(':', $time);
/* echo "<pre>";
print_r($date.'<br>');
print_r($time.'<br>');
print_r($year.'<br>');
print_r($month.'<br>');
print_r($day.'<br>');
print_r($hour.'<br>');
print_r($minute.'<br>');
echo "</pre>"; */

$loc = new location(); // Create an instance
$located = $loc->locatePlace($city, 'India'); // Call the method
/* echo "<pre>";
print_r($located);
echo "</pre>"; */

$data = [
    "year" => (int)$year,
    "month" => (int)$month,
    "date" => (int)$day,
    "hours" => (int)$hour,
    "minutes" => (int)$minute,
    "seconds" => 0,
    "latitude" => (int)$located['lat'],
    "longitude" => (int)$located['long'],
    "timezone" => 5.5,
    "settings" => [
        "observation_point" => "topocentric",
        "ayanamsha" => "lahiri"
    ]
];

$jsonPayload = json_encode($data);
$cache = new CacheService(__DIR__ . '/cache', 86400);
$cacheKey = 'planet_' . md5($jsonPayload);

$response = $cache->get($cacheKey);

if ($response === null) {
    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => planetAddress,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $jsonPayload,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'x-api-key: ' . planetKey
        ),
    ));

    $response = curl_exec($curl);

    curl_close($curl);

    if ($response === false) {
        throw new Exception('Planet API failed: ' . curl_error($curl));
    }

    $cache->set($cacheKey, $response);
}

// exit($jsonPayload);

$output = json_decode($response)->output[1];
$asc = $output->Ascendant;
$moon = $output->Moon;
$moonDegree = $moon->fullDegree;
$h1 = $asc->current_sign;
$h1Deg = $asc->normDegree;
unset($output->Ascendant, $output->Uranus, $output->Neptune, $output->Pluto);
$house = [];

$planets = [];
foreach ($output as $i => $pl) {
    $sign = $pl->current_sign;
    $plh = $sign - $h1 + 1;
    if ($plh < 1) {
        $plh += 12;
    }
    /* echo "<pre>";
        var_dump($pl);
        echo "</pre>";
        exit; */
    // array_push($house[$plh], ['body' => substr($i, 0, 2), 'deg' => $pl->normDegree, 'r' => $pl->isRetro]);
    $planets[] = [
        'planet' => substr($i, 0, 2),
        'rashi' => rashiName($sign),
        'sign' => $sign,
        'house' => $plh,
        'houseLord' => houseLord($plh),
        'degree' => round($pl->normDegree, 2),
        'nakshatra' => nakshatraName($pl->fullDegree),
        'retro' => $pl->isRetro === 'true'
    ];
}
$ascDegree = $asc->normDegree;   // whatever variable you already have
$ascSign   = $asc->current_sign;    // Pisces, Aries, etc.
$ascNak    = nakshatraName($asc->fullDegree);
$ascLord   = houseLord($ascSign);
$ascRow = [
    'planet'     => 'Asc',
    'sign' => $ascSign,
    'rashi'      => rashiName($ascSign),
    'house'      => 1,
    'houseLord' => $ascLord,
    'degree'     => round($ascDegree, 2),
    'nakshatra'  => $ascNak,
    'retro'      => false
];
array_unshift($planets, $ascRow);
$_SESSION['planets'] = $planets;

$calc = new Calculation();

$svg = $calc->generateChart();
$planets = $calc->addKarakFieldInPlanets();
/* echo "<pre>";
        print_r($planets);
        echo "</pre>"; */
$startDasha = $calc->calculateStartDasha($moonDegree);
$lord = $startDasha['lord'];
$remaining = $startDasha['remaining'];
$startTime = date('Y-m-d', strtotime("$year-$month-$day"));
$dashaSequence = $calc->getMahadashaTimeline($lord, $startTime, $remaining);

$viewData = [
    'svg'       => $svg,
    'planets'   => $planets,        // prepare once (shown below)
    'dashas'    => $dashaSequence
];
require __DIR__ . '/views/chartplus.php';
exit;
