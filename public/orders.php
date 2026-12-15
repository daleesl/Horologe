<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/sign-in.php');
    exit();
}

$userId = $_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT o.order_id, o.order_date, o.total_amount,
        (SELECT COUNT(*) FROM order_items WHERE order_id = o.order_id) AS line_count,
        (SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = o.order_id) AS pieces_count,
        (SELECT w.image_file FROM order_items oi JOIN watch w ON oi.watch_id = w.watch_id WHERE oi.order_id = o.order_id LIMIT 1) AS thumb,
        (SELECT w.brand FROM order_items oi JOIN watch w ON oi.watch_id = w.watch_id WHERE oi.order_id = o.order_id LIMIT 1) AS lead_brand,
        (SELECT w.model FROM order_items oi JOIN watch w ON oi.watch_id = w.watch_id WHERE oi.order_id = o.order_id LIMIT 1) AS lead_model
     FROM orders o
     WHERE o.user_id = ?
     ORDER BY o.order_date DESC"
);
$stmt->bind_param('s', $userId);
$stmt->execute();
$res = $stmt->get_result();
$orders = [];
while ($row = $res->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();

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

$orderCount = count($orders);
$GLOBALS['hzSiteAssets'] = true;
$hzNavPill = true;
$arrow16 = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M14 7l5 5-5 5"></path></svg>';
$chev16 = '<svg class="or-chev" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"></path></svg>';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order History - Horologe</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;1,6..72,300;1,6..72,400&display=swap">
    <link rel="stylesheet" href="../assets/css/site.css?v=<?= filemtime(__DIR__ . '/../assets/css/site.css') ?>">
    <link rel="stylesheet" href="../assets/css/orders.css?v=<?= filemtime(__DIR__ . '/../assets/css/orders.css') ?>">
</head>

<body class="or-body">

    <?php include __DIR__ . '/../includes/navbar.php'; ?>

    <main class="hz hz-ivory or" id="orPage">
        <div class="hz-wrap or-inner">

            <header class="or-head">
                <div>
                    <h1 class="hz-h1">Order <em>History</em></h1>
                    <p class="or-sub">
                        <?php if ($orderCount === 0) : ?>
                            No orders recorded yet.
                        <?php else : ?>
                            <span class="hz-num"><?= $orderCount ?></span>
                            <?= $orderCount === 1 ? 'order recorded' : 'orders recorded' ?> on your account.
                        <?php endif; ?>
                    </p>
                </div>
                <a class="hz-arrow or-acct-link" href="account.php">
                    Account details
                    <?= $arrow16 ?>
                </a>
            </header>

            <?php if (empty($orders)) : ?>
                <section class="or-empty" aria-label="No orders yet">
                    <h2 class="hz-h2">You have not placed an order yet.</h2>
                    <p class="hz-body">
                        When you acquire a timepiece from Horologe, your order reference, itemized receipt, and
                        provenance record will appear here.
                    </p>
                    <a class="or-btn or-btn-primary" href="collections.php">
                        Explore the Collections
                        <?= $arrow16 ?>
                    </a>
                </section>
            <?php else : ?>
                <ol class="or-list">
                    <?php foreach ($orders as $order) :
                        $orderId = (string) $order['order_id'];
                        $panelId = 'orDetail_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $orderId);
                        $placed = !empty($order['order_date']) ? date('F j, Y', strtotime($order['order_date'])) : 'Date unavailable';
                        $pieces = max((int) ($order['pieces_count'] ?? 0), (int) ($order['line_count'] ?? 0));
                        $otherLines = max(0, ((int) ($order['line_count'] ?? 1)) - 1);
                        $leadHouse = brandName($order['lead_brand'] ?? '');
                        $leadModel = trim((string) ($order['lead_model'] ?? ''));
                        $headline = $leadModel !== ''
                            ? ($leadHouse !== '' ? $leadHouse . ' ' . $leadModel : $leadModel)
                            : 'Order ' . $orderId;
                        $thumbSrc = resolveImg($order['thumb'] ?? '');
                    ?>
                        <li class="or-item" data-order-id="<?= e($orderId) ?>">
                            <div class="or-row">
                                <div class="or-thumb">
                                    <?php if ($thumbSrc !== '') : ?>
                                        <img src="<?= e($thumbSrc) ?>" alt="<?= e($headline) ?>" loading="lazy" decoding="async">
                                    <?php else : ?>
                                        <span class="or-thumb-empty hz-label" aria-hidden="true">HZ</span>
                                    <?php endif; ?>
                                </div>

                                <div class="or-info">
                                    <div class="or-ref-line">
                                        <span class="or-id hz-label hz-num"><?= e($orderId) ?></span>
                                        <span class="or-dot" aria-hidden="true">&middot;</span>
                                        <span class="or-status">Order placed</span>
                                    </div>
                                    <h2 class="or-title">
                                        <?= e($headline) ?>
                                        <?php if ($otherLines > 0) : ?>
                                            <span class="or-more">+ <?= $otherLines ?> <?= $otherLines === 1 ? 'other piece' : 'other pieces' ?></span>
                                        <?php endif; ?>
                                    </h2>
                                    <p class="or-meta hz-num">
                                        Placed <?= e($placed) ?> &middot; <?= $pieces ?> <?= $pieces === 1 ? 'piece' : 'pieces' ?>
                                    </p>
                                </div>

                                <div class="or-end">
                                    <span class="or-total hz-num"><?= formatPrice($order['total_amount']) ?></span>
                                    <button type="button" class="or-toggle view-order-btn"
                                        data-order-id="<?= e($orderId) ?>"
                                        aria-expanded="false"
                                        aria-controls="<?= e($panelId) ?>">
                                        <span class="or-toggle-text">View details</span>
                                        <?= $chev16 ?>
                                    </button>
                                </div>
                            </div>

                            <div class="or-detail" id="<?= e($panelId) ?>" hidden>
                                <div class="or-detail-body" data-detail-body></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <?php include __DIR__ . '/../includes/chatbot.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI"
        crossorigin="anonymous"></script>
    <script src="../assets/js/cart.js?v=<?= filemtime(__DIR__ . '/../assets/js/cart.js') ?>"></script>
    <script src="../assets/js/orders.js?v=<?= filemtime(__DIR__ . '/../assets/js/orders.js') ?>"></script>
</body>

</html>
