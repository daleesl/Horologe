<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../classes/products/ProductService.php';

$productService = new ProductService(new ProductRepository($conn));
$productId = isset($_GET['id']) ? trim((string) $_GET['id']) : '';
$product = $productService->getProduct($productId);

function formatPrice($value)
{
    return '$' . number_format((float)$value, 0, '.', ',');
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

function stockLine($stock)
{
    if ($stock <= 0) {
        return 'Sold out';
    }
    return $stock <= 5 ? 'Only ' . $stock . ' left' : 'In stock';
}

// Round-robin across brands so a long run of one house does not fill the grid.
function pdMix(array $list)
{
    $groups = [];
    foreach ($list as $p) {
        $groups[brandName($p['brand'])][] = $p;
    }
    $mixed = [];
    $round = 0;
    do {
        $added = false;
        foreach ($groups as $g) {
            if (isset($g[$round])) {
                $mixed[] = $g[$round];
                $added = true;
            }
        }
        $round++;
    } while ($added);
    return $mixed;
}

function pdCard($w)
{
    $brand = brandName($w['brand']);
    $stock = (int) ($w['stock'] ?? 0);
    $tag = $stock <= 0 ? 'Sold out' : ($stock <= 5 ? 'Last pieces' : '');
    ob_start(); ?>
    <a class="pd-card" href="viewProduct.php?id=<?= e(rawurlencode($w['id'])) ?>">
        <span class="pd-card-media">
            <?php if ($tag !== '') : ?><span class="pd-card-tag"><?= e($tag) ?></span><?php endif; ?>
            <img src="<?= e($w['image']) ?>" alt="" loading="lazy" decoding="async">
        </span>
        <span class="pd-card-brand"><?= e($brand) ?></span>
        <span class="pd-card-name"><?= e($w['model']) ?></span>
        <span class="pd-card-rule" aria-hidden="true"></span>
        <span class="pd-card-price hz-num"><?= formatPrice($w['price']) ?></span>
    </a>
    <?php return ob_get_clean();
}

$moreSets = [];
if ($product) {
    $same = [];
    $other = [];
    foreach ($productService->getAllProducts() as $p) {
        if ($p['id'] === $product['id'] || empty($p['image'])) {
            continue;
        }
        if (strcasecmp(trim($p['brand']), trim($product['brand'])) === 0) {
            $same[] = $p;
        } else {
            $other[] = $p;
        }
    }
    $otherMix = pdMix($other);
    $all = array_slice(array_merge(array_slice($same, 0, 4), $otherMix), 0, 8);
    if ($all) {
        $moreSets[] = ['slug' => 'all', 'label' => 'All', 'items' => $all];
        if ($same && $other) {
            $moreSets[] = ['slug' => 'same', 'label' => brandName($product['brand']), 'items' => array_slice($same, 0, 8)];
            $moreSets[] = ['slug' => 'other', 'label' => 'Other houses', 'items' => array_slice($otherMix, 0, 8)];
        }
    }
}

$houseLogos = [
    ['Cartier', 'cartier'],
    ['Montblanc', 'montblanc'],
    ['Patek Philippe', 'patek-philippe'],
    ['Rolex', 'rolex'],
];

$arrowRight = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M14 7l5 5-5 5"></path></svg>';
$arrowLeft = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M10 7l-5 5 5 5"></path></svg>';
$arrowDown = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M7 14l5 5 5-5"></path></svg>';

$GLOBALS['hzSiteAssets'] = true; // site.css and fonts are linked in <head>
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $product ? e(brandName($product['brand']) . ' ' . $product['model']) . ' - Horologe' : 'Product Details - Horologe' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;0,6..72,500;1,6..72,300;1,6..72,400&display=swap">
    <link rel="stylesheet" href="../assets/css/site.css">
    <link rel="stylesheet" href="../assets/css/product.css">
</head>

<body class="pd-body">

    <?php include '../includes/navbar.php'; ?>

    <main class="hz hz-ivory pd" id="pdPage">
        <?php if (!$product) : ?>
            <section class="pd-missing">
                <div class="hz-wrap">
                    <h1 class="hz-h1">Product not found</h1>
                    <p class="hz-body">We could not find that piece. It may have left the collection.</p>
                    <a href="collections.php" class="pd-btn pd-btn-primary">Back to Collections</a>
                </div>
            </section>
        <?php else : ?>
            <?php
            $stock = (int) ($product['stock'] ?? 0);
            $inStock = $stock > 0;
            $brand = brandName($product['brand']);
            $fullName = $brand . ' ' . $product['model'];
            $description = trim((string) ($product['description'] ?? ''));
            if ($description === '') {
                $description = 'Premium luxury timepiece crafted with precision and elegance.';
            }
            ?>
            <section class="pd-band" aria-label="<?= e($fullName) ?>">
                <div class="pd-media" id="productImageContainer">
                    <img id="productImage" class="pd-photo" src="<?= e($product['image']) ?>" alt="<?= e($fullName) ?> watch" decoding="async" fetchpriority="high">
                </div>

                <div class="pd-info">
                    <a href="collections.php" class="pd-back pd-in" style="--i:0"><?= $arrowLeft ?><span>Back to collections</span></a>

                    <p class="pd-meta pd-in" style="--i:1">
                        <span class="hz-num"><?= e($product['id']) ?></span>
                        <span class="pd-stock<?= $stock <= 0 ? ' is-out' : ($stock <= 5 ? ' is-low' : '') ?>"><?= e(stockLine($stock)) ?></span>
                    </p>

                    <h1 id="productName" class="pd-title">
                        <span class="pd-mask"><span class="pd-brand"><?= e($brand) ?></span></span>
                        <span class="pd-mask"><span class="pd-model"><?= e($product['model']) ?></span></span>
                    </h1>

                    <p id="productDescription" class="pd-desc pd-in" style="--i:2"><?= e($description) ?></p>

                    <ul class="pd-facts pd-in" style="--i:3">
                        <li>
                            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10l8-6 8 6v10M9 20v-6h6v6"></path></svg>
                            <span class="pd-fact-l">Maison</span>
                            <span class="pd-fact-v"><?= e($brand) ?></span>
                        </li>
                        <li>
                            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8l8-4 8 4-8 4-8-4zM4 8v8l8 4 8-4V8M12 12v8"></path></svg>
                            <span class="pd-fact-l">Available</span>
                            <span class="pd-fact-v hz-num product-stock" data-product-id="<?= e($product['id']) ?>"><span class="stock-count"><?= $stock ?></span> <?= $stock === 1 ? 'piece' : 'pieces' ?></span>
                        </li>
                        <li>
                            <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6l7-3zM9 12l2 2 4-4"></path></svg>
                            <span class="pd-fact-l">Provenance</span>
                            <span class="pd-fact-v">Authenticated</span>
                        </li>
                    </ul>

                    <div class="pd-buy pd-in" style="--i:4">
                        <div class="pd-buy-row">
                            <p id="productPrice" class="pd-price hz-num"><?= formatPrice($product['price']) ?></p>
                            <div class="pd-qty-wrap">
                                <label for="quantityInput" class="pd-qty-label hz-label">Quantity</label>
                                <div class="pd-qty">
                                    <button class="pd-step" type="button" id="decreaseQty" aria-label="Decrease quantity"<?= $inStock ? '' : ' disabled' ?>>
                                        <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 12h12"></path></svg>
                                    </button>
                                    <input type="number" id="quantityInput" class="pd-qty-input hz-num" value="1" min="1"<?= $inStock ? ' max="' . $stock . '"' : ' disabled' ?> inputmode="numeric">
                                    <button class="pd-step" type="button" id="increaseQty" aria-label="Increase quantity"<?= $inStock ? '' : ' disabled' ?>>
                                        <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M6 12h12M12 6v12"></path></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pd-actions">
                            <button type="button" class="pd-btn pd-btn-primary add-to-cart-btn" id="addToCartBtn"
                                data-product-id="<?= e($product['id']) ?>"
                                data-product-name="<?= e($product['name']) ?>"
                                data-product-price="<?= e($product['price']) ?>"
                                data-product-image="<?= e($product['image']) ?>"
                                data-product-category="<?= e($product['category']) ?>"
                                data-restore-label="Add to Collection"
                                <?= $inStock ? '' : 'disabled' ?>>
                                <?= $inStock ? 'Add to Collection' : 'Out of Stock' ?>
                            </button>
                            <a href="#pdSpecs" class="pd-btn pd-btn-ghost" id="pdMore">More details<?= $arrowDown ?></a>
                        </div>

                        <ul class="pd-assure">
                            <li>
                                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6.5h11v9H3zM14 9.5h4l3 3v3h-7M7 18.5a1.6 1.6 0 1 0 0-.01M17 18.5a1.6 1.6 0 1 0 0-.01"></path></svg>
                                Express delivery, fully insured
                            </li>
                            <li>
                                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12a8 8 0 1 1-2.6-5.9M20 4v4h-4"></path></svg>
                                Lifetime care and service support
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="pd-specs" aria-labelledby="pdSpecsH">
                <div class="hz-wrap pd-specs-in">
                    <h2 id="pdSpecsH" class="hz-h2" tabindex="-1">Specification</h2>
                    <dl class="pd-list" id="pdSpecs" tabindex="-1">
                        <div><dt>Maison</dt><dd><?= e($brand) ?></dd></div>
                        <div><dt>Model</dt><dd><?= e($product['model']) ?></dd></div>
                        <div><dt>Catalogue code</dt><dd class="hz-num"><?= e($product['id']) ?></dd></div>
                        <div><dt>Price</dt><dd class="hz-num"><?= formatPrice($product['price']) ?></dd></div>
                        <div><dt>Availability</dt><dd class="hz-num"><?= e(stockLine($stock)) ?><?= $stock > 0 ? ', ' . $stock . ' ' . ($stock === 1 ? 'piece' : 'pieces') : '' ?></dd></div>
                        <div><dt>Provenance</dt><dd>Authenticated</dd></div>
                    </dl>
                </div>
            </section>

            <?php if ($moreSets) : ?>
                <section class="pd-more" aria-labelledby="pdMoreH">
                    <div class="hz-wrap">
                        <div class="pd-more-head">
                            <h2 id="pdMoreH" class="hz-h2">More from Horologe</h2>
                            <a class="hz-arrow" href="collections.php">View all<?= $arrowRight ?></a>
                        </div>

                        <?php if (count($moreSets) > 1) : ?>
                            <div class="pd-tabs" id="pdTabs" role="tablist" aria-label="More from Horologe" hidden>
                                <?php foreach ($moreSets as $i => $set) : ?>
                                    <button type="button" class="pd-tab" role="tab" id="pdTab-<?= e($set['slug']) ?>" aria-controls="pdPanel-<?= e($set['slug']) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i === 0 ? '' : ' tabindex="-1"' ?>><?= e($set['label']) ?></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php foreach ($moreSets as $i => $set) : ?>
                            <div class="pd-panel" id="pdPanel-<?= e($set['slug']) ?>"<?= count($moreSets) > 1 ? ' role="tabpanel" aria-labelledby="pdTab-' . e($set['slug']) . '"' : '' ?><?= $i === 0 ? '' : ' hidden' ?>>
                                <div class="pd-grid">
                                    <?php foreach ($set['items'] as $w) : ?>
                                        <?= pdCard($w) ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="hz-ink pd-houses" aria-label="Shop by house">
                <div class="hz-wrap pd-houses-in">
                    <?php foreach ($houseLogos as [$name, $slug]) : ?>
                        <a href="collections.php?brand=<?= e($slug) ?>"><img class="pd-logo" src="../assets/images/brands/<?= e($slug) ?>.png" alt="<?= e($name) ?>" onerror="this.outerHTML='<span class=&quot;pd-logo-txt&quot;><?= e($name) ?></span>'"></a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>

    <script src="../assets/js/product.js"></script>
    <script src="../assets/js/cart.js?v=<?= filemtime(__DIR__ . '/../assets/js/cart.js') ?>"></script>
</body>

</html>
