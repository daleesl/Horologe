// Product detail page: quantity stepper, "More details" scroll, "More from Horologe" tabs.
(function () {
    var qty = document.getElementById('quantityInput');
    var inc = document.getElementById('increaseQty');
    var dec = document.getElementById('decreaseQty');
    var add = document.getElementById('addToCartBtn');

    function maxQty() {
        var m = qty ? parseInt(qty.getAttribute('max'), 10) : NaN;
        return m > 0 ? m : Infinity;
    }

    function current() {
        var v = parseInt(qty.value, 10);
        return isNaN(v) || v < 1 ? 1 : Math.min(v, maxQty());
    }

    // cart.js reads the quantity from this data attribute when the add button is clicked
    function sync() {
        qty.value = current();
        if (add) add.dataset.productQuantity = qty.value;
    }

    if (qty) {
        if (inc) inc.addEventListener('click', function () { qty.value = current() + 1; sync(); });
        if (dec) dec.addEventListener('click', function () { qty.value = Math.max(1, current() - 1); sync(); });
        qty.addEventListener('change', sync);
        if (add) add.addEventListener('click', sync);
    }

    // "More details" scrolls to the specification
    var more = document.getElementById('pdMore');
    var specsHead = document.getElementById('pdSpecsH');
    if (more && specsHead) {
        more.addEventListener('click', function (e) {
            e.preventDefault();
            var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            specsHead.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
            specsHead.focus({ preventScroll: true });
        });
    }

    // tabs: the markup shows the first set without script; script reveals the tab list
    var list = document.getElementById('pdTabs');
    if (!list) return;
    var tabs = Array.prototype.slice.call(list.querySelectorAll('[role="tab"]'));
    list.hidden = false;

    function select(i, focus) {
        tabs.forEach(function (t, k) {
            var on = k === i;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            var panel = document.getElementById(t.getAttribute('aria-controls'));
            if (!panel) return;
            panel.hidden = !on;
            panel.classList.remove('is-in');
            if (on) {
                void panel.offsetWidth;
                panel.classList.add('is-in');
            }
        });
        if (focus) tabs[i].focus();
    }

    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { select(i, false); });
        t.addEventListener('keydown', function (e) {
            var n = tabs.length;
            var to = -1;
            if (e.key === 'ArrowRight') to = (i + 1) % n;
            else if (e.key === 'ArrowLeft') to = (i - 1 + n) % n;
            else if (e.key === 'Home') to = 0;
            else if (e.key === 'End') to = n - 1;
            if (to < 0) return;
            e.preventDefault();
            select(to, true);
        });
    });
}());
