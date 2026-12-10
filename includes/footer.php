<?php
if (empty($GLOBALS['hzSiteAssets'])) {
    $GLOBALS['hzSiteAssets'] = true;
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600&family=Newsreader:ital,opsz,wght@0,6..72,300;0,6..72,400;1,6..72,300;1,6..72,400&display=swap">' . "\n";
    echo '<link rel="stylesheet" href="../assets/css/site.css">' . "\n";
}
?>
<footer class="hz hz-ink hz-foot">
    <div class="hz-wrap">
        <div class="hz-foot-grid">
            <div class="hz-foot-lede">
                <a class="hz-mark" href="index.php" style="font-size:24px;align-self:flex-start;padding-left:0">Horologe</a>
                <p>Excellence in horology. Providing the world&rsquo;s most distinguished timepieces to discerning collectors since 1924.</p>
                <a class="hz-link" href="mailto:horologeofficial@gmail.com" style="align-self:flex-start;display:inline-flex;align-items:center;gap:10px;min-height:44px;font-size:14px;color:var(--fg2)">
                    <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5.5" width="17" height="13"></rect><path d="M4 6.5l8 6 8-6"></path></svg>horologeofficial@gmail.com
                </a>
            </div>
            <nav class="hz-foot-col" aria-label="Collections">
                <h2 class="hz-label">Collections</h2>
                <a href="collections.php?brand=rolex">Rolex</a>
                <a href="collections.php?brand=cartier">Cartier</a>
                <a href="collections.php?brand=patek-philippe">Patek Philippe</a>
                <a href="collections.php?brand=montblanc">Montblanc</a>
            </nav>
            <nav class="hz-foot-col" aria-label="The house">
                <h2 class="hz-label">The house</h2>
                <a href="index.php">Home</a>
                <a href="heritage.php">Heritage</a>
                <a href="collections.php">All collections</a>
            </nav>
            <nav class="hz-foot-col" aria-label="Your account">
                <h2 class="hz-label">Account</h2>
                <a href="account.php">Account</a>
                <a href="orders.php">Orders</a>
                <a href="cart.php">Your Collection</a>
            </nav>
            <nav class="hz-foot-col" aria-label="Social">
                <h2 class="hz-label">Connect</h2>
                <a href="#">Instagram</a>
                <a href="#">Facebook</a>
                <a href="#">X</a>
                <a href="#">YouTube</a>
            </nav>
        </div>
        <div class="hz-foot-base">
            <p class="hz-small">&copy; 2026 Horologe International. All rights reserved.</p>
            <p class="hz-small">
                <span style="color:var(--acc);display:flex"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10.5"></circle><path d="M12 2.8v1.6M21.2 12h-1.6M12 21.2v-1.6M2.8 12h1.6"></path><path d="M12 12 8.4 8.8M12 12l4.8-2.6" stroke-width="1.5"></path></svg></span>Geneva, since 1924
            </p>
        </div>
    </div>
</footer>
