<?php
$pageTitle = "Analysis";
include __DIR__ . '/../layout/header.php';
?>
<style>
    table {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        margin-top: 10px;
    }

    th,
    td {
        padding: 10px;
        text-align: center;
    }

    th {
        background-color: #0d6efd;
        color: #fff;
        font-weight: 500;
    }

    tr:nth-child(even) {
        background-color: #00000019;
    }

    /* .svg-container {
            display: flex;
            justify-content: center;
            /* centers SVG horizontally *
            align-items: center;
            padding: 20px 10px;
        }

        /* Default (tablet & small laptops) /
        .svg-container svg {
            width: 80%;
            height: auto;
            display: block;
        } */

    .planet-table td,
    .dasha-table td {
        font-weight: 500;
    }

    .chart-card {
        padding: 15px;
    }

    /* Default: stacked (mobile first) */
    .chart-layout {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 15px;
    }

    /* SVG sizing */
    .chart-svg svg {
        width: 90%;
        height: auto;
        display: block;
    }

    /* Chart selector style */
    .chart-tabs {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        gap: 10px;
        background-color: transparent;
    }

    .chart-tabs li {
        cursor: pointer;
        padding: 6px 12px;
        border-radius: 6px;
        background-color: transparent;
        font-weight: 600;
        border: 2px solid #bb5f29;
    }
{}
    .chart-tabs li.active {
        background: #bb5f29;
        color: #fff;
    }



    tr.sub-dasha {
        border-left: 3px solid #f4c29a;
    }

    @media (min-width: 992px) {
        .chart-layout {
            flex-direction: row;
            align-items: center;
            justify-content: center;
        }

        .chart-svg {
            flex: 0 0 60%;
            display: flex;
            justify-content: center;
        }

        .chart-svg svg {
            width: 100%;
            max-width: 500px;
            /* prevents over-scaling */
        }

        .chart-tabs {
            flex-direction: column;
            margin-left: 25px;
        }
    }
</style>
<div class="row row-cols-responsive mt-2">
    <!-- SVG Card -->
    <div class="col-12">
        <div class="card chart-card">
            <div class="chart-layout">
                <div class="chart-svg" id="chartContainer">
                    <?= $viewData['svg'] ?>
                </div>

                <ul id="chartSelector" class="chart-tabs">
                    <li data-div="1" class="active">D1</li>
                    <li data-div="9">D9</li>
                    <li data-div="10">D10</li>
                    <li data-div="12">D12</li>
                </ul>
            </div>
        </div>
    </div>

</div>

<!-- Planet Table Card -->
<div class="row row-cols responsive mt-2">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-title">
                <h3>Planetary Details</h3>
            </div>
            <div class="card-body">
                <table class="planet-table table table-hover">
                    <thead>
                        <tr>
                            <th>Planet</th>
                            <th>Char Karak</th>
                            <th>Rashi</th>
                            <th>House</th>
                            <th>House Lord</th>
                            <th>Degree</th>
                            <th>Nakshatra</th>
                            <th>Retro</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($viewData['planets'] as $p): ?>
                            <tr>
                                <td><?= planetName($p['planet']) ?></td>
                                <td><?= $p['karak'] ?? '' ?></td>
                                <td><?= $p['rashi'] ?></td>
                                <td><?= $p['house'] ?></td>
                                <td><?= planetName($p['houseLord']) ?></td>
                                <td><?= $p['degree'] ?>°</td>
                                <td><?= $p['nakshatra'] ?></td>
                                <td><?= $p['retro'] ? 'R' : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Mahadasha Table Card -->
<div class="row mt-2">
    <div class="col-12">
        <div class="card">
            <div class="card-title">
                <h3>Mahadasha</h3>
            </div>
            <div class="card-body">
                <table class="dasha-table table table-hover">
                    <thead>
                        <tr>
                            <th>Lord</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Duration</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($viewData['dashas'] as $d): ?>
                            <tr class="md-row"
                                data-index="<?= $i ?>"
                                data-loaded="0"
                                data-lord="<?= $d['lord'] ?>"
                                data-start="<?= $d['start'] ?>"
                                data-remaining='<?= htmlspecialchars(json_encode($d["remaining"]), ENT_QUOTES, "UTF-8") ?>'><!-- data-years=" </?/=$d['years_numeric'] ?>-->
                                <td><?= planetName($d['lord']) ?></td>
                                <td><?= $d['start'] ?></td>
                                <td><?= $d['end'] ?></td>
                                <td><?= $d['label'] ?></td>
                                <td class=" toggle">▼</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('#chartSelector li').forEach(item => {
        item.addEventListener('click', function() {

            // active UI
            document.querySelectorAll('#chartSelector li')
                .forEach(li => li.classList.remove('active'));
            this.classList.add('active');

            const division = this.dataset.div;

            fetch('getChart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: 'division=' + division
                })
                .then(res => res.text())
                .then(svg => {
                    document.getElementById('chartContainer').innerHTML = svg;
                });
        });
    });

    document.addEventListener('click', async function(e) {
        if (!e.target.classList.contains('toggle')) return;

        const mdRow = e.target.closest('.md-row');
        const isOpen = e.target.classList.toggle('open');

        // Toggle arrow
        e.target.textContent = isOpen ? '▲' : '▼';

        const loaded = mdRow.dataset.loaded === "1";

        // Already loaded → just toggle visibility
        if (loaded) {
            let next = mdRow.nextElementSibling;
            while (next && next.classList.contains('sub-dasha')) {
                next.style.display = isOpen ? 'table-row' : 'none';
                next = next.nextElementSibling;
            }
            return;
        }

        // First time → fetch + insert
        if (isOpen) {

            const formData = new FormData();
            formData.append('lord', mdRow.dataset.lord);
            formData.append('start', mdRow.dataset.start);
            formData.append('remaining', mdRow.dataset.remaining);

            const res = await fetch('getSubDasha.php', {
                method: 'POST',
                body: formData
            });

            const html = await res.text();

            mdRow.insertAdjacentHTML('afterend', html);

            // Mark as loaded
            mdRow.dataset.loaded = "1";

            // Show rows
            let next = mdRow.nextElementSibling;
            while (next && next.classList.contains('sub-dasha')) {
                next.style.display = 'table-row';
                next = next.nextElementSibling;
            }
        }
    });
</script>


<?php include __DIR__ . '/../layout/footer.php'; ?>