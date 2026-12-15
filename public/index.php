<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../classes/products/ProductService.php';

$productService = new ProductService(new ProductRepository($conn));

function formatPrice($value)
{
    return '$' . number_format((float) $value, 0, '.', ',');
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES);
}

// The catalogue stores "MontBlac"; always display "Montblanc".
function brandName($brand)
{
    return strcasecmp(trim((string) $brand), 'MontBlac') === 0 ? 'Montblanc' : trim((string) $brand);
}

function numberWord($n)
{
    $words = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve',
        'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty'];
    return $words[$n] ?? (string) $n;
}

function stockLine($stock)
{
    if ($stock <= 0) {
        return 'Sold out';
    }
    return $stock <= 5 ? 'Only ' . $stock . ' left' : 'In stock';
}

function minuteTicks($r1, $r2, $keep)
{
    $d = '';
    for ($i = 0; $i < 60; $i++) {
        if (!$keep($i)) {
            continue;
        }
        $a = $i * M_PI / 30;
        $s = sin($a);
        $c = -cos($a);
        $d .= sprintf('M%.2f %.2fL%.2f %.2f', 100 + $r1 * $s, 100 + $r1 * $c, 100 + $r2 * $s, 100 + $r2 * $c);
    }
    return $d;
}

// Only watches that have a photo can be shown on the home page.
$catalogue = array_values(array_filter($productService->getAllProducts(), function ($p) {
    return !empty($p['image']);
}));
$byId = [];
foreach ($catalogue as $p) {
    $byId[$p['id']] = $p;
}

// Hero sequence: callouts and anchors are presentation only; the watch data comes from the database.
$heroSpec = [
    'W020' => ['plate' => 'a', 'a' => ['Case', 'Everose gold'], 'b' => ['Reference', '116655'], 'ax' => 37, 'ay' => 58.5, 'bx' => 65, 'by' => 50],
    'W014' => ['plate' => 'b', 'a' => ['Complication', 'Annual calendar'], 'b' => ['Reference', '5205R-001'], 'ax' => 40, 'ay' => 58, 'bx' => 62.6, 'by' => 50],
    'W009' => ['plate' => 'c', 'a' => ['Case', 'Stainless steel'], 'b' => ['Complication', 'World time'], 'ax' => 37, 'ay' => 58.4, 'bx' => 65, 'by' => 50],
    'W001' => ['plate' => 'd', 'a' => ['Case', 'Rose gold'], 'b' => ['Reference', 'W2607456'], 'ax' => 40.8, 'ay' => 56, 'bx' => 58, 'by' => 50],
];
$plates = ['a', 'b', 'c', 'd'];
$slides = [];
foreach ($heroSpec as $id => $spec) {
    if (isset($byId[$id])) {
        $slides[] = $byId[$id] + ['spec' => $spec];
    }
}
if (!$slides) {
    foreach (array_slice($catalogue, 0, 4) as $i => $p) {
        $slides[] = $p + ['spec' => ['plate' => $plates[$i % 4]]];
    }
}

// Houses
$houseArt = [
    'Rolex' => ['W017', 'a', ''],
    'Cartier' => ['W003', 'd', 'is-narrow'],
    'Montblanc' => ['W006', 'c', 'is-narrow'],
    'Patek Philippe' => ['W013', 'b', ''],
];
$houses = [];
foreach ($houseArt as $name => [$artId, $plate, $cls]) {
    $list = array_values(array_filter($catalogue, function ($p) use ($name) {
        return brandName($p['brand']) === $name;
    }));
    if (!$list) {
        continue;
    }
    $prices = array_map(function ($p) {
        return $p['price'];
    }, $list);
    $art = $byId[$artId] ?? $list[0];
    $houses[] = [
        'name' => $name, 'count' => count($list), 'range' => formatPrice(min($prices)) . ' to ' . formatPrice(max($prices)),
        'art' => $art, 'plate' => $plate, 'cls' => $cls,
        'slug' => strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-')),
    ];
}
$houseCount = count($houses);
$pieceCount = count($catalogue);

// Featured collection: "All" mixes the houses (lead plus four); each house tab shows its own newest five.
$byHouse = [];
foreach ($catalogue as $p) {
    $byHouse[brandName($p['brand'])][] = $p;
}
ksort($byHouse);
$mix = [];
$mixOrder = ['Patek Philippe', 'Cartier', 'Montblanc', 'Rolex'];
for ($round = 0; $round < 5; $round++) {
    foreach ($mixOrder as $h) {
        if (count($mix) < 5 && isset($byHouse[$h][$round])) {
            $mix[] = $byHouse[$h][$round];
        }
    }
}
foreach ($catalogue as $p) {
    if (count($mix) < 5 && !in_array($p, $mix, true)) {
        $mix[] = $p;
    }
}
$featSets = [];
if ($mix) {
    $featSets[] = ['slug' => 'all', 'label' => 'All', 'items' => $mix];
}
foreach ($byHouse as $name => $list) {
    $featSets[] = ['slug' => strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $name), '-')), 'label' => $name, 'items' => array_slice($list, 0, 5)];
}

// First sentence of the description, kept to one short standfirst.
function leadSentence($text, $max = 170)
{
    $text = trim(preg_replace('/\s+/', ' ', (string) $text));
    if ($text === '') {
        return '';
    }
    $first = preg_split('/(?<=[.!?])\s+/', $text, 2)[0];
    if (strlen($first) <= $max) {
        return $first;
    }
    $cut = substr($first, 0, $max);
    $at = strrpos($cut, ',');
    if ($at === false || $at < 60) {
        $at = strrpos($cut, ' ');
    }
    return rtrim(substr($cut, 0, $at), ',;: ') . '.';
}

function fcActions($w, $isLead)
{
    $full = brandName($w['brand']) . ' ' . $w['model'];
    $label = $isLead ? 'Add to Collection' : 'Add';
    ob_start(); ?>
    <a class="fc-btn fc-view" href="viewProduct.php?id=<?= e($w['id']) ?>" aria-label="View <?= e($full) ?>">View<?= $isLead ? ' piece' : '' ?></a>
    <?php if ($w['stock'] > 0) : ?>
        <button type="button" class="fc-btn fc-add" aria-label="Add <?= e($full) ?> to your Collection"
            data-product-id="<?= e($w['id']) ?>"
            data-product-name="<?= e($w['name']) ?>"
            data-product-price="<?= e($w['price']) ?>"
            data-product-image="<?= e($w['image']) ?>"
            data-product-category="<?= e($w['category']) ?>"
            data-full="<?= e($full) ?>"
            data-label="<?= e($label) ?>">
            <svg class="fc-i-bag" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14l-1 12H6L5 8zM9 8V6.5a3 3 0 0 1 6 0V8M12 11.5v4M10 13.5h4"></path></svg>
            <svg class="fc-i-check" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
            <span class="fc-add-t"><?= e($label) ?></span>
        </button>
    <?php else : ?>
        <span class="fc-btn fc-off" aria-disabled="true">Sold out</span>
    <?php endif;
    return ob_get_clean();
}

function fcMedia($w, $full)
{
    ob_start(); ?>
    <span class="fc-code hz-num"><?= e($w['id']) ?></span>
    <span class="fc-house"><?= e(brandName($w['brand'])) ?></span>
    <img class="fc-img" src="<?= e($w['image']) ?>" alt="<?= e($full) ?> watch" loading="lazy" decoding="async">
    <?php return ob_get_clean();
}

function fcLead($w)
{
    $full = brandName($w['brand']) . ' ' . $w['model'];
    $stand = leadSentence($w['description']);
    ob_start(); ?>
    <article class="fc-lead" style="--i:0">
        <div class="fc-media"><?= fcMedia($w, $full) ?></div>
        <div class="fc-body">
            <h3 class="fc-name"><a class="fc-link" href="viewProduct.php?id=<?= e($w['id']) ?>"><?= e($w['model']) ?></a></h3>
            <span class="fc-rule" aria-hidden="true"></span>
            <?php if ($stand !== '') : ?><p class="fc-stand"><?= e($stand) ?></p><?php endif; ?>
            <dl class="fc-specs">
                <div><dt>House</dt><dd><?= e(brandName($w['brand'])) ?></dd></div>
                <div><dt>Availability</dt><dd><?= e(stockLine($w['stock'])) ?></dd></div>
                <div><dt>Provenance</dt><dd>Authenticated</dd></div>
            </dl>
            <p class="fc-price hz-num"><?= formatPrice($w['price']) ?></p>
            <div class="fc-acts"><?= fcActions($w, true) ?></div>
        </div>
    </article>
    <?php return ob_get_clean();
}

function fcTile($w, $i)
{
    $full = brandName($w['brand']) . ' ' . $w['model'];
    ob_start(); ?>
    <article class="fc-tile" style="--i:<?= (int) $i ?>">
        <div class="fc-media">
            <?= fcMedia($w, $full) ?>
            <div class="fc-acts"><?= fcActions($w, false) ?></div>
        </div>
        <div class="fc-body">
            <h3 class="fc-name"><a class="fc-link" href="viewProduct.php?id=<?= e($w['id']) ?>"><?= e($w['model']) ?></a></h3>
            <span class="fc-rule" aria-hidden="true"></span>
            <p class="fc-meta"><span class="fc-price hz-num"><?= formatPrice($w['price']) ?></span><span class="fc-stock"><?= e(stockLine($w['stock'])) ?></span></p>
        </div>
    </article>
    <?php return ob_get_clean();
}

// Close-up crops of pieces in the catalogue (crop via CSS on the same photo).
$macroSpec = [
    ['id' => 'W009', 'title' => 'The dial', 'cls' => 'hx-mc-a', 'pr' => '3%', 'zoom' => 1.9, 'ox' => '50%', 'oy' => '50%',
        'alt' => 'The world-time dial of the Montblanc Star Legacy Orbis Terrarum, close up',
        'text' => 'Montblanc Star Legacy Orbis Terrarum. A world-time dial that reads the hour across all 24 time zones.'],
    ['id' => 'W020', 'title' => 'The crown', 'cls' => 'hx-mc-b', 'pr' => '5%', 'zoom' => 3.2, 'ox' => '79.7%', 'oy' => '53%',
        'alt' => 'The crown and bezel of the Rolex Yacht-Master 40 in Everose gold, close up',
        'text' => 'Rolex Yacht-Master 40, Everose gold.'],
    ['id' => 'W011', 'title' => 'The movement', 'cls' => 'hx-mc-c', 'pr' => '4%', 'zoom' => 2.2, 'ox' => '50%', 'oy' => '48%',
        'alt' => 'The skeletonised dial of the Patek Philippe Grand Complications 5303R-001, close up',
        'text' => 'Patek Philippe Grand Complications 5303R-001, seen through the dial.'],
];
$macros = array_values(array_filter($macroSpec, function ($m) use ($byId) {
    return isset($byId[$m['id']]);
}));

$closeWatch = $byId['W015'] ?? ($catalogue[0] ?? null);

$arrow = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M14 7l5 5-5 5"></path></svg>';
$arrowSm = str_replace('width="18" height="18"', 'width="14" height="14"', $arrow);
$arrow16 = str_replace('width="18" height="18"', 'width="16" height="16"', $arrow);
$hzNavPill = true;
$GLOBALS['hzSiteAssets'] = true; // site.css and fonts are already linked in <head>
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Horologe | Timeless Excellence on Your Wrist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="../assets/css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;1,6..72,300;1,6..72,400&display=swap">
    <link rel="stylesheet" href="../assets/css/site.css">
    <link rel="stylesheet" href="../assets/css/home.css">
</head>

<body>
    <main class="hz hz-ink hx-page" id="hxPage">

        <section class="hx-hero" aria-roledescription="carousel" aria-label="Featured timepieces">
            <div class="hx-stagebox" id="hxStage">
                <div class="hx-scene" aria-hidden="true">
                    <?php foreach ($slides as $i => $s) : ?>
                        <div class="hx-plate pl-<?= e($s['spec']['plate']) ?><?= $i === 0 ? ' is-on' : '' ?>"></div>
                    <?php endforeach; ?>
                </div>
                <div class="hx-vig" aria-hidden="true"></div>

                <h1 class="hz-sr">Timeless Excellence on your wrist</h1>
                <div class="hx-slides" aria-hidden="true">
                    <div class="hx-words is-on" id="hxWords">
                        <p class="hx-word hx-w1"><span class="hx-mask"><span>Timeless</span></span></p>
                        <p class="hx-word hx-w2"><span class="hx-mask"><span><em>Excellence</em></span></span><span class="hx-subl">On your wrist</span></p>
                    </div>
                </div>

                <div class="hx-plane">
                    <div class="hx-float">
                        <div class="hx-watch" id="hxWatch">
                            <?php foreach ($slides as $i => $s) : ?>
                                <img class="hx-wimg<?= $i === 0 ? ' is-on' : '' ?>" src="<?= e($s['image']) ?>"
                                    alt="<?= e(brandName($s['brand']) . ' ' . $s['model']) ?> watch"
                                    <?= $i === 0 ? 'fetchpriority="high"' : 'aria-hidden="true"' ?> decoding="async">
                            <?php endforeach; ?>
                        </div>
                        <?php foreach ($slides as $i => $s) :
                            $sp = $s['spec'];
                            if (!isset($sp['a'])) {
                                continue;
                            }
                            $pathA = 'M' . $sp['ax'] . ' ' . $sp['ay'] . ' C' . ($sp['ax'] - 6) . ' ' . ($sp['ay'] + 1) . ' 28 56 23 56';
                            $pathB = 'M' . $sp['bx'] . ' ' . $sp['by'] . ' C' . ($sp['bx'] + 5) . ' ' . ($sp['by'] - 3) . ' 70 25 75 25';
                        ?>
                            <div class="hx-slide<?= $i === 0 ? ' is-on' : '' ?>" data-slide="<?= $i ?>" aria-hidden="true">
                                <svg class="hx-lines" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true"><path d="<?= e($pathA) ?>" pathLength="1"></path><path d="<?= e($pathB) ?>" pathLength="1"></path></svg>
                                <span class="hx-dot" style="left:<?= $sp['ax'] ?>%;top:<?= $sp['ay'] ?>%"></span>
                                <span class="hx-dot" style="left:<?= $sp['bx'] ?>%;top:<?= $sp['by'] ?>%"></span>
                                <span class="hx-call hx-call-a"><span class="hz-label"><?= e($sp['a'][0]) ?></span><span class="hx-call-v"><?= e($sp['a'][1]) ?></span></span>
                                <span class="hx-call hx-call-b"><span class="hz-label"><?= e($sp['b'][0]) ?></span><span class="hx-call-v"><?= e($sp['b'][1]) ?></span></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <svg class="hx-grain" aria-hidden="true"><filter id="hx-noise"><feTurbulence type="fractalNoise" baseFrequency=".85" numOctaves="2" stitchTiles="stitch"></feTurbulence><feColorMatrix type="saturate" values="0"></feColorMatrix></filter><rect width="100%" height="100%" filter="url(#hx-noise)"></rect></svg>

                <div class="hx-navslot">
                    <?php include '../includes/navbar.php'; ?>
                </div>

                <div class="hx-caps" id="hxCaps" aria-live="off">
                    <?php foreach ($slides as $i => $s) : ?>
                        <a class="hx-cap<?= $i === 0 ? ' is-on' : '' ?>" href="viewProduct.php?id=<?= e($s['id']) ?>"
                            aria-roledescription="slide" aria-label="<?= ($i + 1) . ' of ' . count($slides) . ': ' . e(brandName($s['brand']) . ' ' . $s['model']) ?>"
                            <?= $i === 0 ? '' : 'aria-hidden="true" tabindex="-1"' ?>>
                            <span class="hx-mask"><span class="hz-label" style="color:#D6BA84"><?= e(brandName($s['brand'])) ?></span></span>
                            <span class="hx-mask"><span class="hx-cap-m"><?= e($s['model']) ?></span></span>
                            <span class="hx-mask"><span class="hx-cap-p"><?= formatPrice($s['price']) ?> &middot; View the piece<?= $arrow16 ?></span></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="hx-bar">
                    <div class="hx-thumbs" role="group" aria-label="Choose a featured piece">
                        <button type="button" class="hx-round" id="hxPause" aria-label="Pause the featured pieces">
                            <svg class="hx-i-pause" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M9 6v12M15 6v12"></path></svg>
                            <svg class="hx-i-play" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" hidden><path d="M8 5.5v13l10-6.5z"></path></svg>
                        </button>
                        <?php foreach ($slides as $i => $s) : ?>
                            <button type="button" class="hx-thumb" style="--i:<?= $i ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>"
                                aria-label="Show <?= e(brandName($s['brand']) . ' ' . $s['model']) ?>" data-slide="<?= $i ?>">
                                <img src="<?= e($s['image']) ?>" alt="" loading="lazy">
                                <svg class="hx-ring" viewBox="0 0 96 68" preserveAspectRatio="none" aria-hidden="true"><rect x="1" y="1" width="94" height="66" rx="33" pathLength="1"></rect></svg>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <a class="hx-cta" href="collections.php"><span class="hx-cta-t">Explore the collection</span><span class="hx-cta-o"><?= $arrow ?></span></a>
                </div>
                <a class="hx-scroll" href="#hx-houses">Scroll<i aria-hidden="true"></i></a>
            </div>
        </section>

        <?php if ($houses) : ?>
            <section id="hx-houses" class="hz-sec" aria-labelledby="hx-houses-h">
                <div class="hz-wrap">
                    <div class="hx-head hx-rv" data-rv>
                        <h2 id="hx-houses-h" class="hz-h2">The houses</h2>
                        <p class="hz-body"><?= ucfirst(numberWord($houseCount)) ?> houses, <?= numberWord($pieceCount) ?> references, every one authenticated before it reaches you.</p>
                    </div>
                    <div class="hx-houses hx-rvs" data-rv>
                        <?php foreach ($houses as $i => $h) : ?>
                            <a class="hx-house <?= e($h['cls']) ?>" href="collections.php?brand=<?= e($h['slug']) ?>" style="--i:<?= $i ?>">
                                <span class="hx-house-bg pl-<?= e($h['plate']) ?>" aria-hidden="true"></span>
                                <img class="hx-house-w" src="<?= e($h['art']['image']) ?>" alt="<?= e(brandName($h['art']['brand']) . ' ' . $h['art']['model']) ?> watch" loading="lazy">
                                <span class="hx-house-n"><?= e($h['name']) ?></span>
                                <span class="hx-house-f"><span class="hx-cta-o" aria-hidden="true"><?= $arrow ?></span></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <section id="featured" class="hz-ivory hz-sec fc" aria-labelledby="hx-feat">
            <div class="hz-wrap">
                <div class="hx-head hx-rv" data-rv>
                    <div class="fc-intro">
                        <h2 id="hx-feat" class="hz-h2">The Featured Collection</h2>
                        <p class="hz-body">A restrained edit of sought-after timepieces, chosen for collectors who care about detail.</p>
                    </div>
                    <a class="hz-arrow" href="collections.php">View all <?= $pieceCount ?> pieces<?= $arrow16 ?></a>
                </div>
                <?php if ($featSets) : ?>
                    <div class="fc-stage hx-rv" id="fcRoot" data-rv>
                        <div class="fc-tabs" role="tablist" aria-label="Choose a house" hidden>
                            <?php foreach ($featSets as $k => $set) : ?>
                                <button type="button" class="fc-tab" role="tab" id="fc-tab-<?= e($set['slug']) ?>" aria-controls="fc-panel-<?= e($set['slug']) ?>"
                                    aria-selected="<?= $k === 0 ? 'true' : 'false' ?>"<?= $k === 0 ? '' : ' tabindex="-1"' ?>><?= e($set['label']) ?></button>
                            <?php endforeach; ?>
                        </div>
                        <?php foreach ($featSets as $k => $set) : ?>
                            <div class="fc-panel" role="tabpanel" id="fc-panel-<?= e($set['slug']) ?>" aria-labelledby="fc-tab-<?= e($set['slug']) ?>"<?= $k === 0 ? '' : ' hidden' ?>>
                                <?= fcLead($set['items'][0]) ?>
                                <div class="fc-set">
                                    <?php foreach (array_slice($set['items'], 1, 4) as $j => $w) : ?>
                                        <?= fcTile($w, $j + 1) ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <p class="hz-sr" id="fcStatus" role="status"></p>
                    </div>
                <?php else : ?>
                    <p class="hz-body">Products coming soon.</p>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($houses) : ?>
            <section class="hx-marq" aria-label="Shop by house">
                <div class="hx-track">
                    <?php for ($pass = 0; $pass < 2; $pass++) : ?>
                        <div class="hx-mq"<?= $pass ? ' aria-hidden="true"' : '' ?>>
                            <?php for ($rep = 0; $rep < 3; $rep++) : ?>
                                <?php foreach ($houses as $h) : $dup = ($pass > 0 || $rep > 0); ?>
                                    <a href="collections.php?brand=<?= e($h['slug']) ?>"<?= $dup ? ' tabindex="-1" aria-hidden="true"' : '' ?>><img class="hx-mq-logo" src="../assets/images/brands/<?= e($h['slug']) ?>.png" alt="<?= $dup ? '' : e($h['name']) ?>" onerror="this.outerHTML='<span class=&quot;hx-mq-txt&quot;><?= e($h['name']) ?></span>'"></a>
                                <?php endforeach; ?>
                            <?php endfor; ?>
                        </div>
                    <?php endfor; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (count($macros) === 3) : ?>
            <section class="hz-sec hx-mac-sec" aria-labelledby="hx-mac">
                <div class="hz-wrap">
                    <div class="hx-head hx-rv" data-rv>
                        <h2 id="hx-mac" class="hz-h2" style="max-width:11em">The dial, the crown, <em>the movement.</em></h2>
                        <p class="hz-body">Up close, where the finishing shows. Three details from pieces in the collection.</p>
                    </div>
                    <div class="hx-macro hx-rvs" data-rv>
                        <?php foreach ($macros as $i => $m) : $w = $byId[$m['id']]; ?>
                            <a class="hx-mc <?= e($m['cls']) ?>" href="viewProduct.php?id=<?= e($w['id']) ?>" style="--i:<?= $i ?>">
                                <span class="hx-frame"><span class="hx-zoom"><span class="hx-par" style="--pr:<?= e($m['pr']) ?>"><img src="<?= e($w['image']) ?>" alt="<?= e($m['alt']) ?>" style="--cz:<?= $m['zoom'] ?>;--px:<?= e($m['ox']) ?>;--py:<?= e($m['oy']) ?>" loading="lazy"></span></span></span>
                                <span class="hx-cap-t"><?= e($m['title']) ?></span>
                                <span class="hz-small" style="max-width:34em"><?= e($m['text']) ?></span>
                                <span class="hx-more">View the piece<?= $arrowSm ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <section class="hz-charcoal hz-sec" aria-labelledby="hx-story" style="background:var(--bg)">
            <div class="hz-wrap">
                <p class="hx-facts hx-rv" data-rv>Geneva, since <span class="hz-sr">1924</span><span class="hx-n" aria-hidden="true" style="--to:1924;--from:1880"></span>. Fewer than <span class="hz-sr">500</span><span class="hx-n" aria-hidden="true" style="--to:500;--from:0"></span> timepieces a year. Every one <em>authenticated.</em></p>
                <div class="hx-story">
                    <div class="hx-pics hx-rvs" data-rv>
                        <span class="hx-pic hx-pic-a" style="--i:0"><img class="hx-par" src="../assets/images/watch-machine.jpg" alt="A hand-finished watch movement, balance wheel and jewels" style="--pr:5%" loading="lazy"></span>
                        <span class="hx-pic hx-pic-b" style="--i:2"><img class="hx-par" src="../assets/images/machine-worker.jpg" alt="A watchmaker at the bench assembling a movement" style="--pr:10%" loading="lazy"></span>
                    </div>
                    <div class="hx-story-copy hx-rv" data-rv>
                        <h2 id="hx-story" class="hz-h2">A century of horological mastery</h2>
                        <p class="hz-body" style="font-size:16px">Founded in the heart of the Swiss Alps, Horologe is dedicated to the pursuit of mechanical clarity, enduring materials, and heirloom-grade finishing.</p>
                        <p class="hz-body" style="font-size:16px">Our watchmakers spend hundreds of hours on a single movement, ensuring every tick is a quiet conversation between craft and engineering.</p>
                        <a class="hz-arrow" href="heritage.php" style="margin-top:8px">Read our heritage<?= $arrow16 ?></a>
                    </div>
                </div>
            </div>
        </section>

        <section class="hz-ivory hz-sec" aria-label="From our collectors">
            <div class="hz-wrap">
                <figure class="hx-quote hx-rv" data-rv>
                    <span class="hx-qmark" aria-hidden="true">&ldquo;</span>
                    <div style="display:flex;flex-direction:column;gap:28px">
                        <blockquote class="hx-quote-t">Horologe does not just sell watches; they present legacy pieces. The attention to detail in my Celestial Moonphase is unlike anything else in my collection.</blockquote>
                        <figcaption style="display:flex;flex-direction:column;gap:4px"><span class="hz-label">John Jester</span><span class="hz-small">Collector and enthusiast</span></figcaption>
                    </div>
                </figure>
                <ul class="hx-care hx-rvs" data-rv>
                    <li style="--i:0"><h3 class="hz-title">Express delivery</h3><p class="hz-small">Insured shipping on every piece.</p></li>
                    <li style="--i:1"><h3 class="hz-title">Authenticated</h3><p class="hz-small">Verified origin on every watch we offer.</p></li>
                    <li style="--i:2"><h3 class="hz-title">Lifetime care</h3><p class="hz-small">Service support for as long as you wear it.</p></li>
                </ul>
            </div>
        </section>

        <?php if ($closeWatch) : ?>
            <section class="hz-ink hx-close" aria-labelledby="hx-close-h">
                <div class="hz-wrap hx-close-in">
                    <div class="hx-close-copy hx-rv" data-rv>
                        <h2 id="hx-close-h" class="hz-h1">Find the piece <em>you will keep.</em></h2>
                        <p class="hz-body" style="font-size:16px"><?= ucfirst(numberWord($pieceCount)) ?> references from <?= numberWord($houseCount) ?> houses, every one authenticated before it reaches you.</p>
                        <div style="display:flex;flex-wrap:wrap;gap:12px">
                            <a class="hz-btn" href="collections.php">Explore the Collections</a>
                            <button type="button" class="hz-btn hz-btn-ghost" id="hxAskConcierge">Ask the Concierge</button>
                        </div>
                    </div>
                    <a class="hx-close-stage" href="viewProduct.php?id=<?= e($closeWatch['id']) ?>" aria-label="<?= e(brandName($closeWatch['brand']) . ' ' . $closeWatch['model']) ?>, view the piece">
                        <svg viewBox="0 0 200 200" aria-hidden="true" fill="none">
                            <circle cx="100" cy="100" r="98.5" stroke="#39332A" stroke-width=".5"></circle>
                            <path d="<?= minuteTicks(97, 94, function ($i) { return $i % 5 !== 0; }) ?>" stroke="#4A443B" stroke-width=".45"></path>
                            <path d="<?= minuteTicks(97, 89, function ($i) { return $i % 5 === 0; }) ?>" stroke="#6D6456" stroke-width=".7"></path>
                            <g class="hx-sec"><path d="M100 1.5V12" stroke="#D6BA84" stroke-width="1.1"></path></g>
                        </svg>
                        <img src="<?= e($closeWatch['image']) ?>" alt="" loading="lazy">
                    </a>
                </div>
            </section>
        <?php endif; ?>

    </main>

    <?php include '../includes/footer.php'; ?>

    <?php include '../includes/chatbot.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>

    <script src="../assets/js/cart.js?v=<?= filemtime(__DIR__ . '/../assets/js/cart.js') ?>"></script>
    <script src="../assets/js/home.js"></script>
</body>

</html>
