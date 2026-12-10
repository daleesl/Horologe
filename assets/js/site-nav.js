(function () {
    var openBtn = document.getElementById('hzMenuOpen');
    var closeBtn = document.getElementById('hzMenuClose');
    var sheet = document.getElementById('hzSheet');
    if (!openBtn || !sheet) return;

    // Move the sheet out of the header so position:fixed is never trapped by a transformed ancestor.
    document.body.appendChild(sheet);

    function setOpen(open) {
        sheet.classList.toggle('is-open', open);
        sheet.setAttribute('aria-hidden', open ? 'false' : 'true');
        openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.documentElement.style.overflow = open ? 'hidden' : '';
        (open ? closeBtn : openBtn).focus();
    }

    openBtn.addEventListener('click', function () { setOpen(true); });
    closeBtn.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sheet.classList.contains('is-open')) setOpen(false);
    });
    sheet.addEventListener('click', function (e) {
        if (e.target.closest('a')) document.documentElement.style.overflow = '';
    });

    // Mirror the cart badge that cart.js maintains onto the narrow-screen bag icon.
    var badge = document.getElementById('cartBadge');
    var count = document.getElementById('cartCount');
    var narrow = document.getElementById('cartBadgeNarrow');
    if (badge && count && narrow) {
        var sync = function () {
            narrow.textContent = count.textContent;
            narrow.style.display = badge.style.display === 'none' ? 'none' : 'block';
        };
        new MutationObserver(sync).observe(badge, { attributes: true, childList: true, subtree: true, characterData: true });
        sync();
    }
}());
