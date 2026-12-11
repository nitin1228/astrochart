<?php
class Calculation
{
    const DASHA_YEARS = [
        'Ke' => 7,
        'Ve' => 20,
        'Su' => 6,
        'Mo' => 10,
        'Ma' => 7,
        'Ra' => 18,
        'Ju' => 16,
        'Sa' => 19,
        'Me' => 17
    ];

    const LORDS = ['Ke', 'Ve', 'Su', 'Mo', 'Ma', 'Ra', 'Ju', 'Sa', 'Me'];

    public function calculateStartDasha($moonDegrees)
    {
        $moonMinutes = fmod($moonDegrees * 60 + 360 * 60, 360 * 60);
        $nakshatraSize = 800;

        $nakshatraIndex = (int) floor($moonMinutes / $nakshatraSize);
        $elapsed = $moonMinutes - ($nakshatraIndex * $nakshatraSize);
        $remainingFraction = ($nakshatraSize - $elapsed) / $nakshatraSize;

        $lord = self::LORDS[$nakshatraIndex % 9];
        $remainingYearsExact = self::DASHA_YEARS[$lord] * $remainingFraction;

        $years  = (int) floor($remainingYearsExact);
        $monthsExact = ($remainingYearsExact - $years) * 12;
        $months = (int) floor($monthsExact);
        $days   = (int) round(($monthsExact - $months) * 30);

        return [
            'lord' => $lord,
            'remaining' => [
                'years'  => $years,
                'months' => $months,
                'days'   => $days
            ]
        ];
    }

    public function getMahadashaTimeline($startLord, $birthDate, $remaining)
    {
        $timeline = [];

        $startDate = new DateTime($birthDate);
        $index = array_search($startLord, self::LORDS, true);

        /**
         * 1️⃣ First (partial) Mahadasha
         */
        $endDate = $this->addRemainingToDate($birthDate, $remaining);

        $timeline[] = [
            'lord' => $startLord,
            'start' => $startDate->format('Y-m-d'),
            'end' => $endDate->format('Y-m-d'),

            // numeric values (important)
            'remaining' => [
                'years'  => (int)$remaining['years'],
                'months' => (int)$remaining['months'],
                'days'   => (int)$remaining['days'],
            ],

            // optional display string
            'label' =>
            $remaining['years'] . ' years ' .
                $remaining['months'] . ' months ' .
                $remaining['days'] . ' days'
        ];

        $currentDate = clone $endDate;

        /**
         * 2️⃣ Remaining full Mahadashas
         */
        for ($i = 1; $i < 9; $i++) {
            $index = ($index + 1) % 9;
            $lord = self::LORDS[$index];

            $years = self::DASHA_YEARS[$lord];

            $end = (clone $currentDate)->modify("+{$years} years");

            $timeline[] = [
                'lord' => $lord,
                'start' => $currentDate->format('Y-m-d'),
                'end' => $end->format('Y-m-d'),

                // keep consistent structure
                'remaining' => [
                    'years'  => $years,
                    'months' => 0,
                    'days'   => 0,
                ],
                'label' => $years . ' years'
            ];

            $currentDate = $end;
        }

        return $timeline;
    }


    private function addRemainingToDate($date, $remaining)
    {
        $dt = new DateTime($date);

        if (!empty($remaining['years'])) {
            $dt->modify('+' . (int)$remaining['years'] . ' years');
        }
        if (!empty($remaining['months'])) {
            $dt->modify('+' . (int)$remaining['months'] . ' months');
        }
        if (!empty($remaining['days'])) {
            $dt->modify('+' . (int)$remaining['days'] . ' days');
        }

        return $dt;
    }
    public function generateChart(int $division = 1): string
    {
        if (empty($_SESSION['planets'])) {
            exit('no planets');
            return '';
        }

        $svg = file_get_contents('img.svg');

        $fullHouseSize = 30 * 60 * 60;   // arc-seconds
        $divisionSize  = $fullHouseSize / $division;
        $planets = $_SESSION['planets'];

        // Initialize houses 1–12
        $house = array_fill(1, 12, []);

        /* ----------------------------
     * Ascendant (assumed index 0)
     * ---------------------------- */
        if ($division == 10) {

            $d10data = $this->getD10Data();

            $h1    = $d10data['h1'];
            $house = $d10data['house'];
        } else if ($division == 9) {
            $d9data = $this->getD9Data();
            $h1     = $d9data['h1'];
            $house  = $d9data['house'];
        } else {
            $asc = $planets[0];

            $ascShift = (int)(($asc['degree'] * 60 * 60) / $divisionSize);
            $h1 = $asc['sign'] + $ascShift;
            $h1 = $h1 > 12 ? $h1 - 12 : $h1;

            // Place ascendant in house 1
            $house[1][] = [
                'body' => 'asc',
                'r'    => false
            ];


            /* ----------------------------
     * Planets
     * ---------------------------- */
            foreach ($planets as $i => $pl) {
                if ($i === 0) continue; // skip asc
                $shift = (int)(($pl['degree'] * 60 * 60) / $divisionSize);
                $rashi = ($pl['sign'] + $shift - 1) % 12 + 1;
                $h = ($rashi - $h1 + 12) % 12 + 1;
                $house[$h][] = [
                    'body' => $pl['planet'],
                    'r'    => $pl['retro']
                ];
            }
        }
        /* ----------------------------
     * Colors
     * ---------------------------- */
        $plColor = [
            'Su'  => '#d8423a', // Sun – strong cosmic red
            'Mo'  => '#8c6f63', // Moon – soft warm grey (not cold grey)
            'Ma'  => '#9c2f1e', // Mars – deep burnt red
            'Me'  => '#5a7d4d', // Mercury – muted olive green
            'Ju'  => '#b35228', // Jupiter – rich burnt orange (wisdom, expansion)
            'Ve'  => '#f30246', // Venus – warm rose
            'Sa'  => '#4e342e', // Saturn – earthy dark brown (karma, weight)
            'Ra'  => '#6d4c41', // Rahu – smoky brown
            'Ke'  => '#7b5e57', // Ketu – dusty mystical brown
            'asc' => '#f5a329'  // Ascendant – golden highlight
        ];

        // Fill rashi numbers
        for ($j = 1; $j <= 12; $j++) {
            $target = 'id="r' . $j . '"';
            $filler = $h1 + $j - 1;
            $filler = $filler > 12 ? $filler - 12 : $filler;
            $svg = $this->alterImage($svg, $target, $filler);
        }

        /* ----------------------------
     * Render planets
     * ---------------------------- */

        foreach ($house as $num => $home) {
            foreach ($home as $p => $pl) {
                $target = 'id="h' . $num . 't' . ($p + 1) . '"';
                $label  = ($pl['r'] == true ? '-' : '') . $pl['body'];
                $color  = $plColor[$pl['body']] ?? '#000';

                $svg = $this->alterImage($svg, $target, $label, $color);
            }
        }

        return $svg;
    }


    function alterImage($svg, $target, $filler, $newFill = null)
    {
        if ($svg && strpos($svg, $target) !== false) {
            $x = strpos($svg, $target); // position of the ID like id="h1t1"

            // Find the start and end of the tag
            $startTagStart = strrpos(substr($svg, 0, $x), '<'); // opening tag's '<'
            $startTagEnd = strpos($svg, '>', $x); // end of opening tag '>'
            $endTagStart = strpos($svg, '<', $startTagEnd + 1); // start of closing tag

            // Grab the full opening tag
            $fullOpeningTag = substr($svg, $startTagStart, $startTagEnd - $startTagStart + 1);

            // Modify the fill attribute if needed
            if ($newFill !== null) {
                if (strpos($fullOpeningTag, 'fill=') !== false) {
                    // Replace existing fill
                    $fullOpeningTag = preg_replace('/fill="[^"]*"/', 'fill="' . $newFill . '"', $fullOpeningTag);
                } else {
                    // Add fill attribute
                    $fullOpeningTag = rtrim($fullOpeningTag, '>') . ' fill="' . $newFill . '">';
                }
            }

            // Build final SVG with new text and modified tag
            $before = substr($svg, 0, $startTagStart);
            $after = substr($svg, $endTagStart);
            $svg = $before . $fullOpeningTag . $filler . $after;
        }

        return $svg;
    }

    public function getD10Data(): array
    {
        $planets = $_SESSION['planets'];

        // Init houses
        $house = array_fill(1, 12, []);

        /* ----------------------------
     * ASCENDANT (D10 Lagna)
     * ---------------------------- */
        $asc = $planets[0];

        $part = (int) floor($asc['degree'] / 3); // 0–9
        $sign = $asc['sign'];

        if ($sign % 2 === 1) {
            // odd sign
            $h1 = ($sign + $part - 1) % 12 + 1;
        } else {
            // even sign
            $h1 = ($sign + 8 + $part - 1) % 12 + 1;
        }

        // Place ascendant
        $house[1][] = [
            'body' => 'asc',
            'r'    => false
        ];

        /* ----------------------------
     * PLANETS
     * ---------------------------- */
        foreach ($planets as $i => $pl) {

            if ($i === 0) continue;

            $part = (int) floor($pl['degree'] / 3);
            $sign = $pl['sign'];

            if ($sign % 2 === 1) {
                $rashi = ($sign + $part - 1) % 12 + 1;
            } else {
                $rashi = ($sign + 8 + $part - 1) % 12 + 1;
            }

            // Convert rashi → house
            $h = ($rashi - $h1 + 12) % 12 + 1;

            $house[$h][] = [
                'body' => $pl['planet'],
                'r'    => $pl['retro']
            ];
        }

        return [
            'h1'    => $h1,
            'house' => $house
        ];
    }

    private function getNavamsaStart(int $sign): int
    {
        // Movable signs
        if (in_array($sign, [1, 4, 7, 10])) {
            return $sign;
        }

        // Fixed signs → 9th from it
        if (in_array($sign, [2, 5, 8, 11])) {
            return (($sign + 8 - 1) % 12) + 1;
        }

        // Dual signs → 5th from it
        return (($sign + 4 - 1) % 12) + 1;
    }

    public function getD9Data(): array
    {
        if (empty($_SESSION['planets'])) {
            return ['h1' => 1, 'house' => []];
        }

        $planets = $_SESSION['planets'];
        $NAVAMSA_SIZE = 30 / 9;

        $house = array_fill(1, 12, []);

        /* ----------------------------
     * Ascendant (planet[0])
     * ---------------------------- */
        $asc = $planets[0];

        $navIndex = (int) floor($asc['degree'] / $NAVAMSA_SIZE);
        if ($navIndex > 8) $navIndex = 8;

        $start = $this->getNavamsaStart($asc['sign']);
        $h1 = (($start + $navIndex - 1) % 12) + 1;

        // Place Ascendant
        $house[1][] = [
            'body' => 'asc',
            'r'    => false
        ];

        /* ----------------------------
     * Planets
     * ---------------------------- */
        foreach ($planets as $i => $pl) {
            if ($i === 0) continue;

            $navIndex = (int) floor($pl['degree'] / $NAVAMSA_SIZE);
            if ($navIndex > 8) $navIndex = 8;

            $start = $this->getNavamsaStart($pl['sign']);
            $navSign = (($start + $navIndex - 1) % 12) + 1;

            // House relative to Nav Lagna
            $h = ($navSign - $h1 + 12) % 12 + 1;

            $house[$h][] = [
                'body' => $pl['planet'],
                'r'    => $pl['retro']
            ];
        }

        return [
            'h1'    => $h1,
            'house' => $house
        ];
    }
    public function getAntardashaTimeline($mahaLord, $startDate, $remaining)
    {
        $timeline = [];

        $mahaYears = self::DASHA_YEARS[$mahaLord];
        $mahaDays  = round($mahaYears * 365.25);

        $remainingDays = $this->remainingToDays($remaining);

        // Calculate actual Mahadasha start date
        $mahaStartTs = strtotime($startDate) - (($mahaDays - $remainingDays) * 86400);

        $index = array_search($mahaLord, self::LORDS, true);
        $currentTs = $mahaStartTs;

        for ($i = 0; $i < 9; $i++) {
            $lord = self::LORDS[($index + $i) % 9];

            // 🔑 Correct Antardasha duration
            $antarYears = ($mahaYears * self::DASHA_YEARS[$lord]) / 120;
            $antarDays  = round($antarYears * 365.25);

            $endTs = $currentTs + ($antarDays * 86400);

            // Skip fully expired Antardashas
            if ($endTs <= strtotime($startDate)) {
                $currentTs = $endTs;
                continue;
            }

            // Clamp start to current Mahadasha pointer
            $start = max($currentTs, strtotime($startDate));

            $timeline[] = [
                'lord'  => $lord,
                'start' => date('Y-m-d', $start),
                'end'   => date('Y-m-d', $endTs),
                'days'  => $antarDays
            ];

            $currentTs = $endTs;
        }

        return $timeline;
    }

    private function remainingToDays(array $r): int
    {
        return ($r['years']  ?? 0) * 365 +
            ($r['months'] ?? 0) * 30 +
            ($r['days']   ?? 0);
    }

    public function addKarakFieldInPlanets(): array
    {
        if (empty($_SESSION['planets'])) {
            return [];
        }

        $karakaMap = ['AK', 'AmK', 'BK', 'MK', 'PiK', 'PK', 'GK', 'DK'];

        $planets = $_SESSION['planets'];

        $usable = array_filter($planets, function ($pl) {
            return in_array($pl['planet'], ['Su', 'Mo', 'Ma', 'Me', 'Ju', 'Ve', 'Sa', 'Ra']);
        });

        foreach ($usable as &$pl) {
            if ($pl['planet'] === 'Ra') {
                $pl['karaka_degree'] = 30 - $pl['degree']; // 🔥 Rahu rule
            } else {
                $pl['karaka_degree'] = $pl['degree'];
            }
        }
        unset($pl);

        usort($usable, function ($a, $b) {
            return $b['karaka_degree'] <=> $a['karaka_degree'];
        });

        foreach ($usable as $i => $pl) {
            foreach ($planets as $j => $planet) {
                if ($pl['planet'] == $planet['planet']) {
                    $planets[$j]['karak'] = $karakaMap[$i];
                    break;
                }
            }
        }

        return $planets;
    }
}
