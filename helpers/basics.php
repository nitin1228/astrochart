<?php

function rashiName($n)
{
    return [
        1 => 'Aries',
        2 => 'Taurus',
        3 => 'Gemini',
        4 => 'Cancer',
        5 => 'Leo',
        6 => 'Virgo',
        7 => 'Libra',
        8 => 'Scorpio',
        9 => 'Sagittarius',
        10 => 'Capricorn',
        11 => 'Aquarius',
        12 => 'Pisces'
    ][$n];
}

function nakshatraName($degree)
{
    $index = floor(($degree * 60) / 800);
    $list = [
        'Ashwini',
        'Bharani',
        'Krittika',
        'Rohini',
        'Mrigashira',
        'Ardra',
        'Punarvasu',
        'Pushya',
        'Ashlesha',
        'Magha',
        'Purva Phalguni',
        'Uttara Phalguni',
        'Hasta',
        'Chitra',
        'Swati',
        'Vishakha',
        'Anuradha',
        'Jyeshtha',
        'Mula',
        'Purva Ashadha',
        'Uttara Ashadha',
        'Shravana',
        'Dhanishta',
        'Shatabhisha',
        'Purva Bhadrapada',
        'Uttara Bhadrapada',
        'Revati'
    ];
    return $list[$index % 27];
}

function houseLord($h)
{
    return [
        1 => 'Mars',
        2 => 'Venus',
        3 => 'Mercury',
        4 => 'Moon',
        5 => 'Sun',
        6 => 'Mercury',
        7 => 'Venus',
        8 => 'Mars',
        9 => 'Jupiter',
        10 => 'Saturn',
        11 => 'Saturn',
        12 => 'Jupiter'
    ][$h];
}

function planetName($code)
{
    $planets = [
        'su' => 'Sun',
        'mo' => 'Moon',
        'ma' => 'Mars',
        'me' => 'Mercury',
        'ju' => 'Jupiter',
        've' => 'Venus',
        'sa' => 'Saturn',
        'ra' => 'Rahu',
        'ke' => 'Ketu',
    ];
    return $planets[strtolower($code)] ?? $code;
}
