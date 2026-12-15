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

function brandSlug($name)
{
    return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', brandName($name)), '-'));
}

function stockState($stock)
{
    return $stock <= 0 ? 'out' : ($stock <= 5 ? 'low' : 'in');
}

function stockLine($stock)
{
    if ($stock <= 0) {
        return 'Sold out';
    }
    return $stock <= 5 ? 'Only ' . $stock . ' left' : 'In stock';
}

// Only watches that have a photo can be shown in the catalogue (same rule as the home page).
$catalogue = array_values(array_filter($productService->getAllProducts(), function ($p) {
    return !empty($p['image']);
}));
$total = count($catalogue);
$byId = [];
foreach ($catalogue as $i => $p) {
    $byId[$p['id']] = $p;
}

// One short spec line per piece, using only words from the model name or description. Presentation only.
$specLines = [
    'W001' => 'Ref. W2607456 · Rose gold', 'W002' => 'Ref. 2405 · White dial', 'W003' => 'Ref. 110000R · Two-tone yellow gold',
    'W004' => 'Ref. W6700355 · Yellow gold · 2021', 'W005' => 'Ref. 2480 · Yellow gold', 'W006' => '42 mm · Limited edition chronograph',
    'W007' => 'Automatic · Date · 0 Oxygen', 'W008' => '36 mm · Small seconds', 'W009' => 'World time · Stainless steel',
    'W010' => '40 mm · Automatic · Date', 'W011' => 'Ref. 5303R-001 · Skeletonised dial', 'W012' => 'Ref. 5738R-001 · Rose gold',
    'W013' => 'Ref. 5303R-001 · Annual calendar', 'W014' => 'Ref. 5205R-001 · Annual calendar', 'W015' => 'Ref. 5227J-001 · Calatrava',
    'W016' => 'Ref. 14270 · 36 mm · 1996', 'W017' => '26 mm · Champagne dial', 'W018' => 'Ref. 116900 · Oystersteel · 2018',
    'W019' => '28 mm · White Roman dial', 'W020' => 'Ref. 116655 · Everose · Black dial',
];
function specLine($w)
{
    global $specLines;
    return $specLines[$w['id']] ?? '';
}

// Houses present in the catalogue, in a fixed order; masthead art is presentation only.
$houseArt = [
    'Cartier' => ['W001', 'd', 'Tank, Panthère, Ronde and Basculante, in gold and steel.'],
    'Montblanc' => ['W009', 'c', 'Star Legacy, Iced Sea and Tradition, from world time to chronograph.'],
    'Patek Philippe' => ['W014', 'b', 'Calatrava, Golden Ellipse and the Complications.'],
    'Rolex' => ['W020', 'a', 'Explorer, Datejust, Air-King and Yacht-Master.'],
];
$present = [];
foreach ($catalogue as $p) {
    $present[brandName($p['brand'])] = true;
}
$houses = [];
foreach ($houseArt as $name => [$artId, $plate, $lede]) {
    if (empty($present[$name])) {
        continue;
    }
    $art = $byId[$artId] ?? null;
    if (!$art) {
        foreach ($catalogue as $p) {
            if (brandName($p['brand']) === $name) {
                $art = $p;
                break;
            }
        }
    }
    $houses[brandSlug($name)] = ['name' => $name, 'art' => $art, 'plate' => $plate, 'lede' => $lede];
}
foreach (array_keys($present) as $name) {
    if (!isset($houses[brandSlug($name)])) {
        foreach ($catalogue as $p) {
            if (brandName($p['brand']) === $name) {
                $houses[brandSlug($name)] = ['name' => $name, 'art' => $p, 'plate' => 'b', 'lede' => ''];
                break;
            }
        }
    }
}
$houseCount = count($houses);
$scenes = ['all' => [
    'name' => $houseCount === 1 ? 'One house' : ucfirst(['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight'][$houseCount] ?? (string) $houseCount) . ' houses',
    'art' => $byId['W013'] ?? ($catalogue[0] ?? null), 'plate' => 'b',
    'lede' => 'Explore exceptional timepieces from timeless dress watches to bold modern complications.',
]] + $houses;

// Filters: read from the URL so links like collections.php?brand=rolex arrive pre-filtered.
$bands = [
    'any' => ['label' => 'All prices', 'min' => null, 'max' => null],
    'lt8' => ['label' => 'Up to $8,000', 'min' => null, 'max' => 8000],
    'mid' => ['label' => '$8,000 to $9,500', 'min' => 8000, 'max' => 9500],
    'top' => ['label' => '$9,500 and above', 'min' => 9500, 'max' => null],
];
function inBand($price, $band)
{
    if ($band['min'] !== null && $band['max'] !== null) {
        return $price > $band['min'] && $price < $band['max'];
    }
    if ($band['max'] !== null) {
        return $price <= $band['max'];
    }
    if ($band['min'] !== null) {
        return $price >= $band['min'];
    }
    return true;
}
$sorts = ['featured' => 'Featured', 'price-asc' => 'Price: Low to High', 'price-desc' => 'Price: High to Low', 'oldest' => 'Oldest'];

$brandParam = strtolower(preg_replace('/[^a-z0-9]/i', '', (string) ($_GET['brand'] ?? '')));
$brand = 'all';
foreach ($houses as $slug => $h) {
    if ($brandParam !== '' && ($brandParam === str_replace('-', '', $slug) || ($brandParam === 'montblac' && $slug === 'montblanc'))) {
        $brand = $slug;
    }
}
$band = isset($bands[$_GET['price'] ?? '']) ? $_GET['price'] : 'any';
$stockOnly = ($_GET['stock'] ?? '') === '1';
$sort = isset($sorts[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'featured';
$view = ($_GET['view'] ?? '') === 'large' ? 'large' : 'grid';

// The repository returns newest first: that order is "Featured".
$ordered = $catalogue;
foreach ($ordered as $i => $p) {
    $ordered[$i]['order'] = $i;
}
if ($sort === 'price-asc' || $sort === 'price-desc') {
    usort($ordered, function ($a, $b) use ($sort) {
        $d = $sort === 'price-asc' ? $a['price'] <=> $b['price'] : $b['price'] <=> $a['price'];
        return $d ?: $a['order'] <=> $b['order'];
    });
} elseif ($sort === 'oldest') {
    $ordered = array_reverse($ordered);
}
$shown = 0;
foreach ($ordered as $i => $p) {
    $match = ($brand === 'all' || brandSlug($p['brand']) === $brand) && inBand($p['price'], $bands[$band]) && (!$stockOnly || $p['stock'] > 0);
    $ordered[$i]['match'] = $match;
    $shown += $match ? 1 : 0;
}
$hasFilters = $brand !== 'all' || $band !== 'any' || $stockOnly;
$showPicks = !$hasFilters && $sort === 'featured';
$picksAfter = $view === 'large' ? 2 : 4;

$picks = [];
foreach ([['W006', 'a'], ['W012', 'd'], ['W017', 'b']] as [$id, $plate]) {
    if (isset($byId[$id])) {
        $picks[] = $byId[$id] + ['plate' => $plate];
    }
}

// Data for quick view and the empty state; rendered as JSON for collections.js.
$jsData = [];
foreach ($catalogue as $p) {
    $jsData[$p['id']] = [
        'brand' => brandName($p['brand']), 'model' => $p['model'], 'name' => $p['name'], 'line' => specLine($p),
        'price' => (float) $p['price'], 'priceText' => formatPrice($p['price']), 'stock' => (int) $p['stock'],
        'desc' => trim((string) ($p['description'] ?? '')), 'image' => $p['image'], 'category' => $p['category'],
        'href' => 'viewProduct.php?id=' . rawurlencode($p['id']),
    ];
}
$jsConfig = [
    'total' => $total,
    'houses' => array_map(function ($h) {
        return $h['name'];
    }, $houses),
    'bands' => $bands,
    'sorts' => $sorts,
];

$icon = [
    'down' => '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10l5 5 5-5"></path></svg>',
    'arrow' => '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M14 7l5 5-5 5"></path></svg>',
    'arrow16' => '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M14 7l5 5-5 5"></path></svg>',
    'zoom' => '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><circle cx="10.5" cy="10.5" r="6"></circle><path d="M15 15l5 5M10.5 8v5M8 10.5h5"></path></svg>',
    'close' => '<svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6 6 18"></path></svg>',
    'dial' => '<svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="#D6BA84" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10.5"></circle><path d="M12 2.8v1.6M21.2 12h-1.6M12 21.2v-1.6M2.8 12h1.6"></path><path d="M12 12 8.4 8.8M12 12l4.8-2.6" stroke-width="1.5"></path></svg>',
];

function stockMark($state)
{
    if ($state === 'in') {
        return '<svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true"><circle cx="5" cy="5" r="4" fill="currentColor"></circle></svg>';
    }
    if ($state === 'low') {
        return '<svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true"><circle cx="5" cy="5" r="3.9" fill="none" stroke="currentColor" stroke-width="1.2"></circle><path d="M5 1.1a3.9 3.9 0 0 1 0 7.8z" fill="currentColor"></path></svg>';
    }
    return '<svg width="10" height="10" viewBox="0 0 10 10" aria-hidden="true"><circle cx="5" cy="5" r="3.9" fill="none" stroke="currentColor" stroke-width="1.2"></circle></svg>';
}

function cxCard($w, $i)
{
    global $icon;
    $brand = brandName($w['brand']);
    $full = $brand . ' ' . $w['model'];
    $stock = (int) $w['stock'];
    $state = stockState($stock);
    $href = 'viewProduct.php?id=' . rawurlencode($w['id']);
    ob_start(); ?>
    <article class="cx-card<?= $state === 'out' ? ' is-out' : '' ?>" style="--i:<?= min($i, 8) ?>"
        data-id="<?= e($w['id']) ?>" data-brand="<?= e(brandSlug($w['brand'])) ?>" data-price="<?= e((float) $w['price']) ?>"
        data-stock="<?= $stock ?>" data-order="<?= (int) $w['order'] ?>"<?= $w['match'] ? '' : ' hidden' ?>>
        <div class="cx-card-top">
            <span class="cx-code hz-num"><?= e($w['id']) ?></span>
            <span class="cx-stock is-<?= $state ?>"><?= stockMark($state) ?><?= e(stockLine($stock)) ?></span>
        </div>
        <div class="cx-card-media">
            <img class="cx-card-img" src="<?= e($w['image']) ?>" alt="<?= e($full) ?> watch" loading="lazy" decoding="async">
            <button type="button" class="cx-qv-open" data-qv="<?= e($w['id']) ?>" aria-label="Quick view: <?= e($full) ?>"><?= $icon['zoom'] ?></button>
        </div>
        <p class="cx-card-brand"><?= e($brand) ?></p>
        <h3 class="cx-card-title"><a class="cx-card-link" href="<?= e($href) ?>"><?= e($w['model']) ?></a></h3>
        <p class="cx-card-line"><?= e(specLine($w)) ?></p>
        <p class="cx-card-price hz-num"><?= formatPrice($w['price']) ?></p>
        <div class="cx-card-actions">
            <a class="cx-btn cx-btn-ghost" href="<?= e($href) ?>" aria-label="View <?= e($full) ?>">View</a>
            <button type="button" class="cx-btn cx-btn-solid add-to-cart-btn"
                aria-label="<?= $stock > 0 ? 'Add ' . e($full) . ' to your Collection' : e($full) . ' is sold out' ?>"
                data-product-id="<?= e($w['id']) ?>"
                data-product-name="<?= e($w['name']) ?>"
                data-product-price="<?= e($w['price']) ?>"
                data-product-image="<?= e($w['image']) ?>"
                data-product-category="<?= e($w['category']) ?>"
                data-restore-label="Add"
                <?= $stock > 0 ? '' : 'disabled' ?>><?= $stock > 0 ? 'Add' : 'Sold out' ?></button>
        </div>
    </article>
    <?php return ob_get_clean();
}

function cxPicks($picks)
{
    global $icon;
    ob_start(); ?>
    <section class="cx-picks" id="cxPicks" aria-labelledby="cxPicksH">
        <div class="cx-picks-head">
            <h2 id="cxPicksH" class="hz-h2">Where to begin</h2>
            <p class="hz-body">Three pieces we would put in front of a new collector first.</p>
        </div>
        <div class="cx-picks-grid">
            <?php foreach ($picks as $k => $p) : $full = brandName($p['brand']) . ' ' . $p['model']; ?>
                <a class="cx-pick<?= $k === 0 ? ' cx-pick-lead' : '' ?>" href="viewProduct.php?id=<?= e(rawurlencode($p['id'])) ?>">
                    <span class="cx-pick-bg cx-pl-<?= e($p['plate']) ?>" aria-hidden="true"></span>
                    <span class="cx-pick-media"><img src="<?= e($p['image']) ?>" alt="<?= e($full) ?> watch" loading="lazy" decoding="async"></span>
                    <span class="cx-pick-text">
                        <span class="hz-label cx-pick-b"><?= e(brandName($p['brand'])) ?></span>
                        <span class="cx-pick-m"><?= e($p['model']) ?></span>
                        <?php if (specLine($p) !== '') : ?><span class="cx-pick-l"><?= e(specLine($p)) ?></span><?php endif; ?>
                        <span class="cx-pick-f hz-num"><span class="cx-pick-o" aria-hidden="true"><?= $icon['arrow'] ?></span><?= formatPrice($p['price']) ?></span>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php return ob_get_clean();
}

$resultLabel = $shown === $total ? 'Showing all ' . $total . ' pieces' : $shown . ' of ' . $total . ' pieces';
$hzNavPill = true;
$GLOBALS['hzSiteAssets'] = true; // site.css and fonts are linked in <head>
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>The Collections - Horologe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;1,6..72,300;1,6..72,400&display=swap">
    <link rel="stylesheet" href="../assets/css/site.css">
    <link rel="stylesheet" href="../assets/css/collections.css">
</head>

<body class="cx-body">
    <main class="hz hz-ivory cx" id="cxPage">

        <section class="cx-hero" aria-labelledby="cxTitle">
            <div class="cx-stage" id="cxStage">
                <div class="cx-scene" aria-hidden="true">
                    <?php foreach ($scenes as $slug => $s) : ?>
                        <div class="cx-plate cx-pl-<?= e($s['plate']) ?><?= $slug === $brand ? ' is-on' : '' ?>" data-scene="<?= e($slug) ?>"></div>
                    <?php endforeach; ?>
                </div>
                <div class="cx-vig" aria-hidden="true"></div>

                <div class="cx-watch">
                    <?php foreach ($scenes as $slug => $s) : if (!$s['art']) continue; $on = $slug === $brand; ?>
                        <img class="cx-wimg<?= $on ? ' is-on' : '' ?>" data-scene="<?= e($slug) ?>" src="<?= e($s['art']['image']) ?>"
                            alt="<?= $on ? e(brandName($s['art']['brand']) . ' ' . $s['art']['model']) . ' watch' : '' ?>"
                            data-alt="<?= e(brandName($s['art']['brand']) . ' ' . $s['art']['model']) ?> watch"
                            <?= $on ? 'fetchpriority="high"' : 'aria-hidden="true"' ?> decoding="async">
                    <?php endforeach; ?>
                </div>

                <div class="cx-left">
                <div class="cx-house" aria-hidden="true">
                    <?php foreach ($scenes as $slug => $s) : ?>
                        <div class="cx-hw<?= $slug === $brand ? ' is-on' : '' ?>" data-scene="<?= e($slug) ?>">
                            <span class="cx-mask"><span class="cx-hw-n"><?= e($s['name']) ?></span></span>
                            <?php if ($s['lede'] !== '') : ?><span class="cx-mask"><span class="cx-hw-l"><?= e($s['lede']) ?></span></span><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                    <p class="cx-count" aria-hidden="true"><span class="cx-count-n hz-num" id="cxCountN"><?= $shown ?></span><span class="hz-label" id="cxCountW"><?= $shown === 1 ? 'piece' : 'pieces' ?> &middot; <?= $brand === 'all' ? e($scenes['all']['name']) : e($houses[$brand]['name']) ?></span></p>
                </div>

                <h1 id="cxTitle" class="cx-title"><span class="cx-mask"><span class="cx-the">The</span></span><span class="cx-mask"><span class="cx-big">Collections</span></span></h1>
                <p class="hz-sr">Explore exceptional timepieces from timeless dress watches to bold modern complications.</p>

                <svg class="cx-grain" aria-hidden="true"><filter id="cx-noise"><feTurbulence type="fractalNoise" baseFrequency=".85" numOctaves="2" stitchTiles="stitch"></feTurbulence><feColorMatrix type="saturate" values="0"></feColorMatrix></filter><rect width="100%" height="100%" filter="url(#cx-noise)"></rect></svg>

                <div class="cx-navslot">
                    <?php include '../includes/navbar.php'; ?>
                </div>


                <div class="cx-brands" role="group" aria-label="Filter by house">
                    <?php foreach ($scenes as $slug => $s) : ?>
                        <button type="button" class="cx-brand" style="--i:<?= array_search($slug, array_keys($scenes), true) ?>" data-brand="<?= e($slug) ?>" aria-pressed="<?= $slug === $brand ? 'true' : 'false' ?>">
                            <span class="cx-brand-t">
                                <?php if ($slug === 'all' || !$s['art']) : ?><?= $icon['dial'] ?><?php else : ?><img src="<?= e($s['art']['image']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
                            </span>
                            <span class="cx-brand-n"><?= $slug === 'all' ? 'All' : e($s['name']) ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <div class="hz-wrap cx-main">
            <div class="cx-bar" id="cxBar">
                <p class="cx-result hz-num" id="cxResult" role="status"><?= e($resultLabel) ?></p>
                <div class="cx-tools" id="cxTools">
                    <div class="cx-dd" data-dd="house">
                        <button type="button" class="cx-chip<?= $brand !== 'all' ? ' is-set' : '' ?>" aria-expanded="false" aria-controls="cxHousePop" id="cxHouseBtn">
                            <span class="cx-chip-t"><?= $brand === 'all' ? 'House' : e($houses[$brand]['name']) ?></span><?= $icon['down'] ?>
                        </button>
                        <fieldset id="cxHousePop" class="cx-pop" hidden>
                            <legend class="hz-sr">House</legend>
                            <?php foreach ($scenes as $slug => $s) : ?>
                                <label class="cx-opt"><input type="radio" name="cx-house" value="<?= e($slug) ?>"<?= $slug === $brand ? ' checked' : '' ?>><?= $slug === 'all' ? 'All houses' : e($s['name']) ?></label>
                            <?php endforeach; ?>
                        </fieldset>
                    </div>
                    <div class="cx-dd" data-dd="price">
                        <button type="button" class="cx-chip<?= $band !== 'any' ? ' is-set' : '' ?>" aria-expanded="false" aria-controls="cxPricePop" id="cxPriceBtn">
                            <span class="cx-chip-t"><?= $band === 'any' ? 'Price' : e($bands[$band]['label']) ?></span><?= $icon['down'] ?>
                        </button>
                        <fieldset id="cxPricePop" class="cx-pop" hidden>
                            <legend class="hz-sr">Price</legend>
                            <?php foreach ($bands as $id => $b) : ?>
                                <label class="cx-opt"><input type="radio" name="cx-price" value="<?= e($id) ?>"<?= $id === $band ? ' checked' : '' ?>><?= e($b['label']) ?><small class="hz-num" data-count="<?= e($id) ?>"></small></label>
                            <?php endforeach; ?>
                        </fieldset>
                    </div>
                    <label class="cx-check"><input type="checkbox" id="cxStock"<?= $stockOnly ? ' checked' : '' ?>>In stock only</label>
                    <label class="hz-sr" for="cxSort">Sort</label>
                    <span class="cx-selectwrap">
                        <select id="cxSort" class="cx-select">
                            <?php foreach ($sorts as $id => $label) : ?>
                                <option value="<?= e($id) ?>"<?= $id === $sort ? ' selected' : '' ?>><?= $id === 'featured' ? 'Sort: Featured' : e($label) ?></option>
                            <?php endforeach; ?>
                        </select><?= $icon['down'] ?>
                    </span>
                    <div class="cx-view" role="group" aria-label="Layout">
                        <button type="button" data-view="grid" aria-pressed="<?= $view === 'grid' ? 'true' : 'false' ?>" aria-label="Grid">
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25"><rect x="4" y="4" width="6.5" height="6.5"></rect><rect x="13.5" y="4" width="6.5" height="6.5"></rect><rect x="4" y="13.5" width="6.5" height="6.5"></rect><rect x="13.5" y="13.5" width="6.5" height="6.5"></rect></svg>
                        </button>
                        <button type="button" data-view="large" aria-pressed="<?= $view === 'large' ? 'true' : 'false' ?>" aria-label="Large pictures">
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25"><rect x="4" y="4" width="16" height="16"></rect></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="cx-active" id="cxActive" aria-label="Active filters" hidden></div>

            <?php if ($catalogue) : ?>
                <div class="cx-grid cx-intro<?= $view === 'large' ? ' is-large' : '' ?>" id="cxGrid">
                    <?php $n = 0;
                    foreach ($ordered as $w) :
                        echo cxCard($w, $n);
                        if ($w['match']) {
                            $n++;
                            if ($picks && $showPicks && $n === $picksAfter) {
                                echo cxPicks($picks);
                            }
                        }
                    endforeach;
                    if ($picks && (!$showPicks || $n < $picksAfter)) {
                        echo str_replace('<section class="cx-picks"', '<section class="cx-picks" hidden', cxPicks($picks));
                    } ?>
                </div>
            <?php endif; ?>

            <div class="cx-empty" id="cxEmpty"<?= $shown === 0 ? '' : ' hidden' ?>>
                <div class="cx-empty-copy">
                    <h2 class="hz-h2"><?= $catalogue ? 'Nothing matches these filters' : 'Products coming soon' ?></h2>
                    <p class="hz-body" id="cxEmptyWhy"><?= $catalogue ? 'Remove a filter to see more.' : 'The catalogue is being prepared. Please check back soon.' ?></p>
                    <?php if ($catalogue) : ?>
                        <div class="cx-empty-acts">
                            <button type="button" class="cx-btn cx-btn-solid" id="cxEmptyFix">Clear price</button>
                            <button type="button" class="cx-btn cx-btn-ghost" data-clear-all>Clear all filters</button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="cx-near" id="cxNear" hidden>
                    <p class="hz-label cx-near-h">Closest to your range</p>
                    <div id="cxNearList"></div>
                </div>
            </div>
        </div>

        <div class="cx-qv" id="cxQv" role="dialog" aria-modal="true" aria-labelledby="cxQvTitle" hidden>
            <button type="button" class="cx-qv-scrim" tabindex="-1" aria-label="Close quick view" data-qv-close></button>
            <aside class="cx-qv-panel">
                <div class="cx-qv-head">
                    <span class="hz-label">Quick view &middot; <span class="hz-num" id="cxQvId"></span></span>
                    <button type="button" class="cx-icon" aria-label="Close quick view" data-qv-close><?= $icon['close'] ?></button>
                </div>
                <div class="cx-qv-body">
                    <div class="cx-qv-media"><img id="cxQvImg" src="data:," alt=""></div>
                    <div class="cx-qv-names">
                        <span class="hz-label cx-qv-brand" id="cxQvBrand"></span>
                        <h2 id="cxQvTitle" class="cx-qv-title"></h2>
                        <p class="hz-small" id="cxQvLine"></p>
                    </div>
                    <div class="cx-qv-row">
                        <span class="cx-qv-price hz-num" id="cxQvPrice"></span>
                        <span class="cx-stock" id="cxQvStock"></span>
                    </div>
                    <p class="cx-qv-desc" id="cxQvDesc"></p>
                </div>
                <div class="cx-qv-foot">
                    <button type="button" class="cx-btn cx-btn-solid cx-btn-block add-to-cart-btn" id="cxQvAdd"
                        data-product-id="" data-product-name="" data-product-price="" data-product-image="" data-product-category=""
                        data-restore-label="Add to Collection">Add to Collection</button>
                    <a class="cx-more" id="cxQvMore" href="collections.php">View full details<?= $icon['arrow16'] ?></a>
                </div>
            </aside>
        </div>
    </main>

    <?php include '../includes/footer.php'; ?>

    <script type="application/json" id="cxData"><?= json_encode(['watches' => $jsData, 'config' => $jsConfig], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>

    <script src="../assets/js/cart.js?v=<?= filemtime(__DIR__ . '/../assets/js/cart.js') ?>"></script>
    <script src="../assets/js/collections.js"></script>
</body>

</html>
