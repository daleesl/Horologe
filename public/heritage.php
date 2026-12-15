<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$GLOBALS['hzSiteAssets'] = true;
$hzNavPill = true;

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES);
}

// Minute-track ticks for the chronology dial (same drawing as the home page close).
function hrTicks($r1, $r2, $keep)
{
    $d = '';
    for ($i = 0; $i < 60; $i++) {
        if (!$keep($i)) {
            continue;
        }
        $a = $i * M_PI / 30;
        $d .= sprintf('M%.2f %.2fL%.2f %.2f', 100 + $r1 * sin($a), 100 - $r1 * cos($a), 100 + $r2 * sin($a), 100 - $r2 * cos($a));
    }
    return $d;
}

$arrow16 = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M14 7l5 5-5 5"></path></svg>';

$chapters = [
    [
        'label' => 'Chapter I',
        'read' => '1924',
        'title' => 'A small atelier in Geneva',
        'meta' => '1924 · Geneva',
        'body' => [
            'In 1924, master watchmaker Jean-Pierre Leblanc established a small atelier in Geneva\'s watchmaking district.',
            'One bench, a handful of tools, and the patience to finish every component by hand.',
        ],
        'image' => '../assets/images/products/cartier/prod_6963dd9f2268f5.79902600_cartier1.png',
        'alt' => 'Rectangular rose gold dress watch with Roman numerals and a brown leather strap',
        'caption' => 'A rectangular dress watch in rose gold, from the collection.',
        'plate' => 'bone',
    ],
    [
        'label' => 'Chapter II',
        'read' => 'Decades',
        'title' => 'Built around the movement',
        'meta' => 'The decades that followed',
        'body' => [
            'Over the decades, Horologe grew from a modest workshop into an independent watch house still rooted in the habits of its founding artisans.',
            'Each timepiece represents hundreds of hours of meticulous handiwork. Components are selected, finished, and tested with a collector\'s patience, from the balance wheel to the case profile.',
        ],
        'image' => '../assets/images/watch-machine.jpg',
        'alt' => 'Hand-finished mechanical movement with balance wheel, bridges and jewels',
        'caption' => 'Balance wheel, bridges and jewels, finished by hand.',
        'plate' => 'photo',
    ],
    [
        'label' => 'Chapter III',
        'read' => 'Today',
        'title' => 'Fewer than 500 a year',
        'meta' => 'Today',
        'body' => [
            'Today, Horologe produces fewer than 500 timepieces annually, preserving the intimacy and standard of hand-finished mechanical work.',
            'Chronometric standards, material honesty, and quiet restraint define the house.',
        ],
        'image' => '../assets/images/products/patek_philippe/prod_6963e26b433f28.38845350_patek5.png',
        'alt' => 'Gold dress watch with a cream dial and brown leather strap',
        'caption' => 'A gold dress watch from the current collection.',
        'plate' => 'ink',
    ],
];

$principles = [
    [
        'numeral' => 'I',
        'title' => 'Independence',
        'body' => 'We remain free to build for collectors, preserving standards that do not bend to volume.',
        'image' => '../assets/images/products/rolex/prod_6963e280ee0d37.58108795_rolex2.png',
        'alt' => 'Two-tone Rolex wristwatch from the collection',
    ],
    [
        'numeral' => 'II',
        'title' => 'Innovation',
        'body' => 'We honor tradition while refining materials, tolerances, and finishing for modern wear.',
        'image' => '../assets/images/products/montblac/prod_6963e18933a638.76632347_montblanc1.png',
        'alt' => 'Montblanc wristwatch from the collection',
    ],
    [
        'numeral' => 'III',
        'title' => 'Integrity',
        'body' => 'Every timepiece carries a clear provenance and an uncompromising commitment to craft.',
        'image' => '../assets/images/products/patek_philippe/prod_6963e254beabc4.93907413_patek3.png',
        'alt' => 'Patek Philippe wristwatch from the collection',
    ],
];

$houses = [
    ['Patek Philippe', 'patek-philippe'],
    ['Rolex', 'rolex'],
    ['Cartier', 'cartier'],
    ['Montblanc', 'montblanc'],
];
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Heritage - Horologe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;1,6..72,300;1,6..72,400&display=swap">
    <link rel="stylesheet" href="../assets/css/site.css">
    <link rel="stylesheet" href="../assets/css/heritage.css">
</head>

<body class="hr-body">
    <main class="hz hz-ink hr" id="hrPage">

        <section class="hr-hero" aria-labelledby="hrTitle">
            <div class="hr-stage">
                <div class="hr-navslot">
                    <?php include '../includes/navbar.php'; ?>
                </div>

                <div class="hr-hero-copy">
                    <h1 id="hrTitle" class="hr-h1">
                        <span class="hr-ln"><span style="--i:0">A century</span></span>
                        <span class="hr-ln"><span style="--i:1">of <em>excellence</em></span></span>
                    </h1>
                    <p class="hr-lede">
                        For nearly a century, Horologe has carried the finest traditions of Swiss watchmaking into
                        modern collecting, pairing artisanal patience with exacting precision.
                    </p>
                    <p class="hr-sign hz-label"><span class="hz-num">Geneva &middot; 1924</span></p>
                </div>

                <figure class="hr-hero-fig">
                    <img src="../assets/images/machine-worker.jpg"
                        alt="A watchmaker at the bench assembling a mechanical movement" fetchpriority="high"
                        decoding="async">
                </figure>
            </div>
        </section>

        <section class="hr-chron hz-sec" aria-labelledby="hrChronTitle">
            <div class="hz-wrap">
                <h2 id="hrChronTitle" class="hz-h2 hr-chron-h">From one bench to <em>an independent house</em></h2>

                <div class="hr-chron-grid">
                    <div class="hr-aside" aria-hidden="true">
                        <div class="hr-dial" id="hrDial">
                            <svg viewBox="0 0 200 200" fill="none">
                                <circle cx="100" cy="100" r="98.5" stroke="#39332A" stroke-width=".5"></circle>
                                <path d="<?= hrTicks(97, 94, function ($i) { return $i % 5 !== 0; }) ?>" stroke="#4A443B" stroke-width=".45"></path>
                                <path d="<?= hrTicks(97, 89, function ($i) { return $i % 5 === 0; }) ?>" stroke="#6D6456" stroke-width=".7"></path>
                                <circle class="hr-dial-arc" cx="100" cy="100" r="85" pathLength="100" stroke="#D6BA84" stroke-width=".6" stroke-dasharray="100" stroke-dashoffset="100" transform="rotate(-90 100 100)"></circle>
                                <g class="hr-dial-hand"><path d="M100 1.5V13" stroke="#D6BA84" stroke-width="1.2"></path></g>
                            </svg>
                            <div class="hr-dial-read">
                                <?php foreach ($chapters as $i => $ch) : ?>
                                    <div class="hr-read<?= $i === 0 ? ' is-on' : '' ?>" data-read>
                                        <span class="hz-label"><?= e($ch['label']) ?></span>
                                        <span class="hr-read-v hz-num"><?= e($ch['read']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <ol class="hr-chapters">
                        <?php foreach ($chapters as $ch) : ?>
                            <li class="hr-chapter" data-chapter>
                                <div class="hr-ch-copy">
                                    <h3 class="hr-ch-title"><?= e($ch['title']) ?></h3>
                                    <p class="hr-ch-meta hz-label hz-num"><?= e($ch['meta']) ?></p>
                                    <?php foreach ($ch['body'] as $para) : ?>
                                        <p class="hz-body"><?= e($para) ?></p>
                                    <?php endforeach; ?>
                                </div>
                                <figure class="hr-ch-fig">
                                    <div class="hr-plate hr-plate-<?= e($ch['plate']) ?>">
                                        <img src="<?= e($ch['image']) ?>" alt="<?= e($ch['alt']) ?>" loading="lazy" decoding="async">
                                    </div>
                                    <figcaption class="hz-small"><?= e($ch['caption']) ?></figcaption>
                                </figure>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
            </div>
        </section>

        <section class="hz hz-ivory hr-ledger hz-sec" aria-labelledby="hrPrinciplesTitle">
            <div class="hz-wrap">
                <p class="hr-vision">
                    His vision was simple and ambitious: <em>craft timepieces that could become heirlooms.</em>
                </p>
                <p class="hz-small hr-vision-by">Jean-Pierre Leblanc, founder, 1924</p>

                <div class="hr-pr">
                    <h2 id="hrPrinciplesTitle" class="hz-h2 hr-pr-h">Principles that <em>hold time</em></h2>
                    <ul class="hr-pr-list">
                        <?php foreach ($principles as $p) : ?>
                            <li class="hr-pr-row">
                                <span class="hr-pr-num"><?= e($p['numeral']) ?></span>
                                <h3 class="hr-pr-title"><?= e($p['title']) ?></h3>
                                <p class="hz-body hr-pr-body"><?= e($p['body']) ?></p>
                                <span class="hr-pr-pic"><img src="<?= e($p['image']) ?>" alt="<?= e($p['alt']) ?>" loading="lazy" decoding="async"></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </section>

        <section class="hr-close" aria-labelledby="hrCloseTitle">
            <div class="hz-wrap hr-close-in">
                <div class="hr-close-copy">
                    <h2 id="hrCloseTitle" class="hz-h1">Find your <em>heirloom.</em></h2>
                    <p class="hz-body" style="font-size:16px">Pieces from four houses, every one authenticated before it reaches you.</p>
                    <a class="hz-btn" href="collections.php">Explore the Collections<?= $arrow16 ?></a>
                </div>
                <nav class="hr-houses" aria-label="Browse by house">
                    <?php foreach ($houses as [$name, $slug]) : ?>
                        <a class="hr-house" href="collections.php?brand=<?= e($slug) ?>">
                            <img class="hr-house-logo hr-logo-<?= e($slug) ?>" src="../assets/images/brands/<?= e($slug) ?>.png" alt="<?= e($name) ?>" loading="lazy" decoding="async">
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
        </section>

    </main>

    <?php include '../includes/footer.php'; ?>
    <?php include '../includes/chatbot.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
    <script src="../assets/js/cart.js?v=<?= filemtime(__DIR__ . '/../assets/js/cart.js') ?>"></script>
    <script src="../assets/js/heritage.js"></script>
</body>

</html>
