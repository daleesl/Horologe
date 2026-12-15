<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/connect.php';
require_once __DIR__ . '/../classes/cart/CartService.php';
require_once __DIR__ . '/../classes/products/ProductRepository.php';
require_once __DIR__ . '/../classes/products/ProductService.php';

$cartService = new CartService();
$productService = new ProductService(new ProductRepository($conn));
$cartItems = $cartService->getItems();
$cartSummary = $cartService->getSummary();

// Enrich cart items with live stock so the stepper caps accurately before hitting the server.
$stockById = [];
foreach ($cartItems as $item) {
    $prod = $productService->getProduct($item['id']);
    $stockById[$item['id']] = $prod && isset($prod['stock']) ? (int) $prod['stock'] : max(1, (int) $item['quantity']);
}

// Pick 3 distinct houses with photos for the empty-cart curation so all 3 columns balance.
$suggestedPieces = [];
if (empty($cartItems)) {
    $seenHouses = [];
    foreach ($productService->getAllProducts() as $p) {
        if (empty($p['image'])) {
            continue;
        }
        $houseKey = strtolower(brandName($p['brand'] ?? ''));
        if (isset($seenHouses[$houseKey])) {
            continue;
        }
        $seenHouses[$houseKey] = true;
        $suggestedPieces[] = $p;
        if (count($suggestedPieces) === 3) {
            break;
        }
    }
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES);
}

function brandName($brand)
{
    return strcasecmp(trim((string) $brand), 'MontBlac') === 0 ? 'Montblanc' : trim((string) $brand);
}

function formatPrice($value)
{
    return '$' . number_format((float) $value, 0, '.', ',');
}

function resolveImg($imgPath)
{
    $imgPath = (string) $imgPath;
    if ($imgPath !== '' && strpos($imgPath, 'http') !== 0 && strpos($imgPath, '../') !== 0) {
        return '../' . ltrim($imgPath, '/');
    }
    return $imgPath;
}

$totalPieces = 0;
foreach ($cartItems as $item) {
    $totalPieces += (int) $item['quantity'];
}

$GLOBALS['hzSiteAssets'] = true;
$hzNavPill = true;
$isLoggedIn = !empty($_SESSION['user_id']);
$arrow16 = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M14 7l5 5-5 5"></path></svg>';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Cart - Horologe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;1,6..72,300;1,6..72,400&display=swap">
    <link rel="stylesheet" href="../assets/css/site.css?v=<?= filemtime(__DIR__ . '/../assets/css/site.css') ?>">
    <link rel="stylesheet" href="../assets/css/cart.css?v=<?= filemtime(__DIR__ . '/../assets/css/cart.css') ?>">
</head>

<body class="ct-body">

    <?php include '../includes/navbar.php'; ?>

    <main class="hz hz-ivory ct" id="ctPage" data-logged-in="<?= $isLoggedIn ? '1' : '0' ?>">
        <div class="hz-wrap ct-inner">

            <header class="ct-head">
                <div>
                    <h1 class="hz-h1">Your <em>Cart</em></h1>
                    <?php if (!empty($cartItems)) : ?>
                        <p class="ct-sub" id="ctSubtitle" aria-live="polite">
                            <span class="hz-num" id="ctSelectedCount"><?= $totalPieces ?></span>
                            <?= $totalPieces === 1 ? 'piece' : 'pieces' ?> ready for checkout
                        </p>
                    <?php endif; ?>
                </div>
                <a class="hz-arrow ct-continue" href="collections.php">
                    Continue browsing
                    <?= $arrow16 ?>
                </a>
            </header>

            <div class="ct-undo" id="ctUndoBar" role="status" aria-live="polite" hidden>
                <span id="ctUndoText"></span>
                <button type="button" class="ct-undo-btn" id="ctUndoAction">Undo</button>
            </div>

            <div class="ct-error" id="ctErrorBar" role="alert" hidden></div>

            <?php if (empty($cartItems)) : ?>
                <section class="ct-empty" aria-label="Empty cart">
                    <div class="ct-empty-copy">
                        <h2 class="hz-h2">Your cart is empty.</h2>
                        <p class="hz-body">
                            Explore authenticated timepieces from Patek Philippe, Rolex, Cartier, and Montblanc.
                        </p>
                        <a class="ct-btn ct-btn-primary" href="collections.php">
                            Explore the Collections
                            <?= $arrow16 ?>
                        </a>
                    </div>

                    <?php if (!empty($suggestedPieces)) : ?>
                        <div class="ct-picks">
                            <h3 class="hz-label ct-picks-label">From the collection</h3>
                            <div class="ct-picks-grid">
                                <?php foreach ($suggestedPieces as $piece) : ?>
                                    <a class="ct-pick" href="viewProduct.php?id=<?= e($piece['id']) ?>">
                                        <span class="ct-pick-frame">
                                            <img src="<?= e(resolveImg($piece['image'])) ?>"
                                                alt="<?= e(brandName($piece['brand']) . ' ' . $piece['model']) ?>"
                                                loading="lazy" decoding="async">
                                        </span>
                                        <span class="ct-pick-house hz-label"><?= e(brandName($piece['brand'])) ?></span>
                                        <span class="ct-pick-name"><?= e($piece['model']) ?></span>
                                        <span class="ct-pick-price hz-num"><?= formatPrice($piece['price']) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>
            <?php else : ?>
                <div class="ct-layout" id="ctLayout">

                    <section class="ct-ledger" aria-label="Selected timepieces">
                        <div class="ct-bar">
                            <label class="ct-check-wrap ct-select-all">
                                <input type="checkbox" id="ctSelectAll" class="ct-check" checked>
                                <span class="ct-check-box" aria-hidden="true"></span>
                                <span class="hz-label">Select all</span>
                            </label>
                            <button type="button" class="ct-remove-selected" id="ctRemoveSelected">
                                Remove selected
                            </button>
                        </div>

                        <ul class="ct-list" id="productsContainer">
                            <?php foreach ($cartItems as $item) :
                                $id = (string) $item['id'];
                                $qty = max(1, (int) $item['quantity']);
                                $unitPrice = (float) $item['price'];
                                $lineTotal = $unitPrice * $qty;
                                $stock = $stockById[$id] ?? $qty;
                                $house = brandName($item['category'] ?? '');
                                $imgPath = resolveImg($item['image'] ?? '');
                                $stockNote = $stock <= 0 ? 'Out of stock' : ($stock <= 5 ? 'Only ' . $stock . ' available' : 'In stock');
                            ?>
                                <li class="ct-row cart-item"
                                    data-product-id="<?= e($id) ?>"
                                    data-unit-price="<?= e($unitPrice) ?>"
                                    data-stock="<?= $stock ?>"
                                    data-name="<?= e($item['name']) ?>">

                                    <label class="ct-check-wrap ct-row-check">
                                        <input type="checkbox" class="ct-check select-item" checked
                                            data-product-id="<?= e($id) ?>"
                                            aria-label="Select <?= e($item['name']) ?>">
                                        <span class="ct-check-box" aria-hidden="true"></span>
                                    </label>

                                    <a class="ct-thumb" href="viewProduct.php?id=<?= e($id) ?>" aria-label="View <?= e($item['name']) ?>">
                                        <img src="<?= e($imgPath) ?>" alt="<?= e($item['name']) ?>" loading="lazy" decoding="async">
                                    </a>

                                    <div class="ct-meta">
                                        <span class="ct-house hz-label"><?= e($house) ?></span>
                                        <h2 class="ct-name">
                                            <a href="viewProduct.php?id=<?= e($id) ?>"><?= e($item['name']) ?></a>
                                        </h2>
                                        <p class="ct-stock<?= $stock <= 5 ? ' is-low' : '' ?>"><?= e($stockNote) ?></p>
                                        <p class="ct-row-msg" role="status" aria-live="polite" hidden></p>
                                    </div>

                                    <div class="ct-qty-col">
                                        <div class="ct-stepper" role="group" aria-label="Quantity for <?= e($item['name']) ?>">
                                            <button type="button" class="ct-step btn-decrease"
                                                data-product-id="<?= e($id) ?>"
                                                aria-label="Decrease quantity of <?= e($item['name']) ?>"
                                                <?= $qty <= 1 ? 'disabled' : '' ?>>
                                                <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 12h14"></path></svg>
                                            </button>
                                            <input type="number" class="ct-qty-input item-qty hz-num"
                                                value="<?= $qty ?>" min="1" max="<?= max(1, $stock) ?>"
                                                aria-label="Quantity" readonly>
                                            <button type="button" class="ct-step btn-increase"
                                                data-product-id="<?= e($id) ?>"
                                                aria-label="Increase quantity of <?= e($item['name']) ?>"
                                                <?= $qty >= $stock ? 'disabled' : '' ?>>
                                                <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 5v14M5 12h14"></path></svg>
                                            </button>
                                        </div>
                                        <button type="button" class="ct-remove link-remove" data-product-id="<?= e($id) ?>">
                                            Remove
                                        </button>
                                    </div>

                                    <div class="ct-price-col">
                                        <span class="ct-line-total item-price hz-num" data-raw-price="<?= e($unitPrice) ?>">
                                            <?= formatPrice($lineTotal) ?>
                                        </span>
                                        <span class="ct-unit-note hz-num"<?= $qty > 1 ? '' : ' hidden' ?>>
                                            <?= formatPrice($unitPrice) ?> each
                                        </span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>

                    <aside class="ct-aside" aria-label="Order summary">
                        <div class="ct-summary">
                            <h2 class="ct-sum-title">Order summary</h2>

                            <dl class="ct-sum-rows">
                                <div class="ct-sum-row">
                                    <dt>Selected pieces</dt>
                                    <dd class="hz-num" id="ctSummaryPieces"><?= $totalPieces ?></dd>
                                </div>
                                <div class="ct-sum-row">
                                    <dt>Subtotal</dt>
                                    <dd class="hz-num" id="subtotal"><?= formatPrice($cartSummary['subtotal']) ?></dd>
                                </div>
                                <div class="ct-sum-row">
                                    <dt>Insured shipping</dt>
                                    <dd id="shipping">Complimentary</dd>
                                </div>
                            </dl>

                            <div class="ct-sum-total">
                                <span>Total</span>
                                <span class="ct-total-val hz-num" id="total"><?= formatPrice($cartSummary['subtotal']) ?></span>
                            </div>

                            <p class="ct-sum-hint" id="ctCheckoutHint" role="status" aria-live="polite" hidden>
                                Select at least one piece above to proceed.
                            </p>

                            <button type="button" id="proceedCheckout" class="ct-btn ct-btn-primary ct-checkout-btn">
                                Proceed to Checkout
                                <?= $arrow16 ?>
                            </button>

                            <ul class="ct-assurances">
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3.5V12c0 4.6-3.2 7.8-7 9-3.8-1.2-7-4.4-7-9V6.5L12 3z"></path><path d="M9.2 12.2l2 2 3.8-4"></path></svg>
                                    <span>Authenticated provenance on every reference</span>
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="12"></rect><path d="M3 10h18"></path></svg>
                                    <span>Secure checkout via PayPal</span>
                                </li>
                                <li>
                                    <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7"></path><circle cx="7.5" cy="17.5" r="1.5"></circle><circle cx="17.5" cy="17.5" r="1.5"></circle></svg>
                                    <span>Complimentary insured express delivery</span>
                                </li>
                            </ul>
                        </div>
                    </aside>

                </div>
            <?php endif; ?>

        </div>
    </main>

    <?php include '../includes/footer.php'; ?>
    <?php include '../includes/chatbot.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
    <script src="../assets/js/cart.js?v=<?= filemtime(__DIR__ . '/../assets/js/cart.js') ?>"></script>
    <script src="../assets/js/cart-page.js?v=<?= filemtime(__DIR__ . '/../assets/js/cart-page.js') ?>"></script>
</body>

</html>
