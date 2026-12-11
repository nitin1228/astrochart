<?php
include __DIR__ . '/../config/keys.php';
include  __DIR__ . '/../config/addresses.php';
class location
{
    public function locatePlace($city, $country)
    {
        $address = $city . ', ' . $country;
        $api = locationAddress
            . '?q=' . urlencode($address)
            . '&api_key=' . locationKey;
        $json = file_get_contents($api);
        $response = json_decode($json);
        /* echo "<pre>";
        print_r($response);
        echo "</pre>";
        exit; */
        return ['lat' => $response[0]->lat, 'long' => $response[0]->lon];
    }
}
