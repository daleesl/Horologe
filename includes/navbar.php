<?php
// Default to the floating pill nav across all pages; set $hzNavPill = false before including to opt out.
$hzNavPill = !isset($hzNavPill) ? true : (bool) $hzNavPill;
$hzSignedIn = !empty($_SESSION['user_id']);
$hzCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');

if (empty($GLOBALS['hzSiteAssets'])) {
    $GLOBALS['hzSiteAssets'] = true;
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;1,6..72,300;1,6..72,400&display=swap">' . "\n";
    echo '<link rel="stylesheet" href="../assets/css/site.css">' . "\n";
}

$hzLinks = [
    ['Home', 'index.php'],
    ['Collections', 'collections.php'],
    ['Heritage', 'heritage.php'],
];
$hzIcon = [
    'bag' => '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8.5 6.6 5h10.8L19 8.5"></path><rect x="3.5" y="8.5" width="17" height="10.5"></rect><path d="M3.5 12.5h17M10.5 12.5v2h3v-2"></path></svg>',
    'user' => '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.6"></circle><path d="M5 20c1.2-3.6 3.9-5.5 7-5.5s5.8 1.9 7 5.5"></path></svg>',
    'ledger' => '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3.5" width="14" height="17"></rect><path d="M8.5 8h7M8.5 12h7M8.5 16h4"></path></svg>',
];
?>
<!-- AOS Animation Library (used by the pages that have not been redesigned yet) -->
<script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
    AOS.init({
        duration: 1000,
        easing: 'ease-out-quart',
        offset: 120,
        once: true,
        mirror: false
    });
</script>
<header class="hz hz-ink hz-nav <?= $hzNavPill ? 'hz-nav-pill' : 'hz-nav-bar-variant' ?>" data-signed-in="<?= $hzSignedIn ? '1' : '0' ?>">
    <div class="hz-nav-bar">
        <div style="display:flex;align-items:center">
            <nav class="hz-nav-wide hz-navgroup" aria-label="Main">
                <?php foreach ($hzLinks as [$label, $href]) : ?>
                    <a class="hz-navlink" href="<?= $href ?>"<?= $hzCurrent === $href ? ' aria-current="page"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="hz-nav-narrow" style="align-items:center;margin-left:-12px">
                <button type="button" class="hz-iconbtn" id="hzMenuOpen" aria-label="Open menu" aria-expanded="false" aria-controls="hzSheet">
                    <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9h16M4 15h16"></path></svg>
                </button>
            </div>
        </div>

        <a class="hz-mark" href="index.php" aria-label="Horologe home">Horologe</a>

        <div style="display:flex;align-items:center;justify-content:flex-end;width:100%">
            <div class="hz-nav-wide hz-navgroup<?= $hzSignedIn ? '' : ' hz-navgroup-fill' ?>">
                <?php if ($hzSignedIn) : ?>
                    <a class="hz-navlink" href="orders.php"<?= $hzCurrent === 'orders.php' ? ' aria-current="page"' : '' ?>><?= $hzIcon['ledger'] ?>Orders</a>
                    <a class="hz-navlink" href="cart.php" aria-label="Cart"<?= $hzCurrent === 'cart.php' ? ' aria-current="page"' : '' ?>><?= $hzIcon['bag'] ?>Cart<span id="cartBadge" class="hz-count hz-num" style="display:none"><span id="cartCount">0</span></span></a>
                    <a class="hz-navlink" href="account.php"<?= $hzCurrent === 'account.php' ? ' aria-current="page"' : '' ?>><?= $hzIcon['user'] ?>Account</a>
                <?php else : ?>
                    <a class="hz-navlink hz-nav-signin" href="../auth/sign-in.php"><?= $hzIcon['user'] ?>Sign in</a>
                <?php endif; ?>
            </div>
            <div class="hz-nav-narrow" style="align-items:center;margin-right:-12px">
                <?php if ($hzSignedIn) : ?>
                    <a class="hz-iconbtn" href="cart.php" aria-label="Cart">
                        <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8.5 6.6 5h10.8L19 8.5"></path><rect x="3.5" y="8.5" width="17" height="10.5"></rect><path d="M3.5 12.5h17M10.5 12.5v2h3v-2"></path></svg>
                        <span id="cartBadgeNarrow" class="hz-dot-count hz-num" style="display:none" aria-hidden="true">0</span>
                    </a>
                    <a class="hz-iconbtn" href="account.php" aria-label="Account">
                        <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.6"></circle><path d="M5 20c1.2-3.6 3.9-5.5 7-5.5s5.8 1.9 7 5.5"></path></svg>
                    </a>
                <?php else : ?>
                    <a class="hz-iconbtn" href="../auth/sign-in.php" aria-label="Sign in">
                        <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8.5" r="3.6"></circle><path d="M5 20c1.2-3.6 3.9-5.5 7-5.5s5.8 1.9 7 5.5"></path></svg>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="hz hz-ink hz-sheet" id="hzSheet" role="dialog" aria-modal="true" aria-label="Menu" aria-hidden="true">
        <div class="hz-sheet-head">
            <button type="button" class="hz-iconbtn" id="hzMenuClose" aria-label="Close menu">
                <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6 6 18"></path></svg>
            </button>
            <a class="hz-mark" href="index.php" style="justify-self:center;font-size:18px">Horologe</a>
            <span></span>
        </div>
        <nav class="hz-sheet-nav" aria-label="Main">
            <?php foreach ($hzLinks as [$label, $href]) : ?>
                <a href="<?= $href ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="hz-sheet-sub">
            <?php if ($hzSignedIn) : ?>
                <a href="orders.php"><?= str_replace('width="18" height="18"', 'width="20" height="20"', $hzIcon['ledger']) ?>Orders</a>
                <a href="cart.php"><?= str_replace('width="18" height="18"', 'width="20" height="20"', $hzIcon['bag']) ?>Cart</a>
                <a href="account.php" style="border-bottom:0"><?= str_replace('width="18" height="18"', 'width="20" height="20"', $hzIcon['user']) ?>Account</a>
            <?php else : ?>
                <a href="../auth/sign-in.php" style="border-bottom:0"><?= str_replace('width="18" height="18"', 'width="20" height="20"', $hzIcon['user']) ?>Sign in</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<script src="../assets/js/site-nav.js" defer></script>
