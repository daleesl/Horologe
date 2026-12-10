// Collections: client-side filter, sort and layout over the server-rendered catalogue, masthead scenes, quick view.
(function () {
    var page = document.getElementById('cxPage');
    var grid = document.getElementById('cxGrid');
    var dataEl = document.getElementById('cxData');
    if (!page || !grid || !dataEl) return;

    var data = JSON.parse(dataEl.textContent || '{}');
    var watches = data.watches || {};
    var config = data.config || {};
    var bands = config.bands || {};
    var houses = config.houses || {};
    var total = config.total || 0;
    var reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    var stage = document.getElementById('cxStage');
    var cards = Array.prototype.slice.call(grid.querySelectorAll('.cx-card'));
    var picks = document.getElementById('cxPicks');
    var pills = Array.prototype.slice.call(document.querySelectorAll('.cx-brand'));
    var houseRadios = Array.prototype.slice.call(document.querySelectorAll('input[name="cx-house"]'));
    var priceRadios = Array.prototype.slice.call(document.querySelectorAll('input[name="cx-price"]'));
    var stockBox = document.getElementById('cxStock');
    var sortSel = document.getElementById('cxSort');
    var viewBtns = Array.prototype.slice.call(document.querySelectorAll('.cx-view button'));
    var result = document.getElementById('cxResult');
    var countN = document.getElementById('cxCountN');
    var countW = document.getElementById('cxCountW');
    var active = document.getElementById('cxActive');
    var empty = document.getElementById('cxEmpty');
    var emptyWhy = document.getElementById('cxEmptyWhy');
    var emptyFix = document.getElementById('cxEmptyFix');
    var near = document.getElementById('cxNear');
    var nearList = document.getElementById('cxNearList');
    var houseBtn = document.getElementById('cxHouseBtn');
    var priceBtn = document.getElementById('cxPriceBtn');

    var defaults = { brand: 'all', price: 'any', stock: false, sort: 'featured', view: 'grid' };
    var state = {
        brand: (houseRadios.filter(function (r) { return r.checked; })[0] || {}).value || 'all',
        price: (priceRadios.filter(function (r) { return r.checked; })[0] || {}).value || 'any',
        stock: !!(stockBox && stockBox.checked),
        sort: sortSel ? sortSel.value : 'featured',
        view: grid.classList.contains('is-large') ? 'large' : 'grid'
    };

    function money(n) { return '$' + Number(n).toLocaleString('en-US', { maximumFractionDigits: 0 }); }

    function inBand(price, id) {
        var b = bands[id];
        if (!b) return true;
        if (b.min !== null && b.max !== null) return price > b.min && price < b.max;
        if (b.max !== null) return price <= b.max;
        if (b.min !== null) return price >= b.min;
        return true;
    }

    function info(card) {
        return { brand: card.dataset.brand, price: parseFloat(card.dataset.price), stock: parseInt(card.dataset.stock, 10) || 0, order: parseInt(card.dataset.order, 10) || 0 };
    }

    function matches(card, s, skip) {
        var d = info(card);
        return (skip === 'brand' || s.brand === 'all' || d.brand === s.brand) &&
            (skip === 'price' || inBand(d.price, s.price)) &&
            (skip === 'stock' || !s.stock || d.stock > 0);
    }

    function houseName(slug) { return slug === 'all' ? 'All houses' : (houses[slug] || slug); }

    function columns() {
        var cols = getComputedStyle(grid).gridTemplateColumns.split(' ').filter(Boolean).length;
        return cols || 1;
    }

    function placePicks(visible) {
        if (!picks) return;
        var show = state.brand === 'all' && state.price === 'any' && !state.stock && state.sort === 'featured' && visible.length > 0;
        picks.hidden = !show;
        if (!show) { grid.appendChild(picks); return; }
        var after = visible[Math.min(columns(), visible.length) - 1];
        if (after.nextSibling !== picks) grid.insertBefore(picks, after.nextSibling);
    }

    // masthead: scene, watch, house word, pills
    function setScene(slug) {
        var key = houses[slug] ? slug : 'all';
        Array.prototype.forEach.call(stage.querySelectorAll('[data-scene]'), function (el) {
            var on = el.getAttribute('data-scene') === key;
            el.classList.toggle('is-on', on);
            if (el.classList.contains('cx-wimg')) {
                el.alt = on ? el.getAttribute('data-alt') : '';
                if (on) el.removeAttribute('aria-hidden'); else el.setAttribute('aria-hidden', 'true');
            }
        });
        pills.forEach(function (p) { p.setAttribute('aria-pressed', p.dataset.brand === key ? 'true' : 'false'); });
    }

    function tag(label, aria, onRemove) {
        var t = document.createElement('span');
        t.className = 'cx-tag';
        t.appendChild(document.createTextNode(label));
        var b = document.createElement('button');
        b.type = 'button';
        b.setAttribute('aria-label', aria);
        b.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6 6 18"></path></svg>';
        b.addEventListener('click', function () { onRemove(); (active.querySelector('button') || sortSel).focus(); });
        t.appendChild(b);
        return t;
    }

    function renderActive() {
        active.textContent = '';
        var list = [];
        if (state.brand !== 'all') list.push(tag(houseName(state.brand), 'Remove ' + houseName(state.brand) + ' filter', function () { set({ brand: 'all' }); }));
        if (state.price !== 'any') list.push(tag(bands[state.price].label, 'Remove price filter', function () { set({ price: 'any' }); }));
        if (state.stock) list.push(tag('In stock only', 'Remove in stock filter', function () { set({ stock: false }); }));
        list.forEach(function (t) { active.appendChild(t); });
        if (list.length) {
            var c = document.createElement('button');
            c.type = 'button';
            c.className = 'cx-clear';
            c.textContent = 'Clear all';
            c.addEventListener('click', function () { clearAll(); sortSel.focus(); });
            active.appendChild(c);
        }
        active.hidden = !list.length;
    }

    function renderEmpty(visibleCount) {
        empty.hidden = visibleCount > 0;
        if (visibleCount > 0) return;
        var who = state.brand === 'all' ? 'The collection' : houseName(state.brand);
        var houseRows = cards.filter(function (c) { return matches(c, { brand: state.brand, price: 'any', stock: false }); });
        var stockIsCause = state.stock && cards.some(function (c) { return matches(c, state, 'stock'); });
        var why;
        if (stockIsCause) {
            why = 'Every piece from ' + (state.brand === 'all' ? 'the collection' : who) + ' in ' + (state.price === 'any' ? 'this range' : bands[state.price].label.replace(/^Up to/, 'the range up to')) + ' is sold out.';
            emptyFix.textContent = 'Show sold-out pieces';
            emptyFix.dataset.fix = 'stock';
        } else {
            var prices = houseRows.map(function (c) { return info(c).price; });
            var lo = prices.length ? Math.min.apply(null, prices) : 0;
            var hi = prices.length ? Math.max.apply(null, prices) : 0;
            var b = bands[state.price] || {};
            if (b.max !== null && b.max !== undefined && lo > b.max) why = who + ' starts at ' + money(lo) + ', so nothing falls in the range up to ' + money(b.max) + '.';
            else if (b.min !== null && b.min !== undefined && hi < b.min) why = who + ' tops out at ' + money(hi) + ', so nothing reaches ' + b.label + '.';
            else why = who + ' has no pieces in ' + (b.label || 'this range') + '.';
            emptyFix.textContent = 'Clear price';
            emptyFix.dataset.fix = 'price';
        }
        emptyWhy.textContent = why + ' Remove a filter to see more.';

        // the two pieces closest to the chosen range, from the same house
        nearList.textContent = '';
        var target = bands[state.price] && bands[state.price].max !== null ? bands[state.price].max : (bands[state.price] && bands[state.price].min) || 0;
        houseRows.filter(function (c) { return info(c).stock > 0 || !state.stock; })
            .sort(function (a, z) { return Math.abs(info(a).price - target) - Math.abs(info(z).price - target) || info(a).order - info(z).order; })
            .slice(0, 2)
            .forEach(function (c) {
                var w = watches[c.dataset.id];
                if (!w) return;
                var a = document.createElement('a');
                a.className = 'cx-near-row';
                a.href = w.href;
                var pic = document.createElement('span');
                var img = document.createElement('img');
                img.src = w.image; img.alt = ''; img.loading = 'lazy';
                pic.appendChild(img);
                var t = document.createElement('span');
                t.className = 'cx-near-t';
                [['hz-label', w.brand], ['cx-near-m', w.model], ['hz-small', w.line]].forEach(function (x) {
                    if (!x[1]) return;
                    var s = document.createElement('span');
                    s.className = x[0]; s.textContent = x[1];
                    if (x[0] === 'hz-label') s.style.color = 'var(--mute)';
                    t.appendChild(s);
                });
                var p = document.createElement('span');
                p.className = 'cx-near-p hz-num'; p.textContent = w.priceText;
                a.appendChild(pic); a.appendChild(t); a.appendChild(p);
                nearList.appendChild(a);
            });
        near.hidden = !nearList.children.length;
    }

    function syncControls() {
        houseRadios.forEach(function (r) { r.checked = r.value === state.brand; });
        priceRadios.forEach(function (r) {
            r.checked = r.value === state.price;
            var n = cards.filter(function (c) { return matches(c, { brand: state.brand, price: r.value, stock: state.stock }); }).length;
            var small = r.parentNode.querySelector('[data-count]');
            if (small) small.textContent = n;
            var off = n === 0 && r.value !== state.price;
            r.disabled = off;
            r.parentNode.classList.toggle('is-disabled', off);
        });
        houseBtn.querySelector('.cx-chip-t').textContent = state.brand === 'all' ? 'House' : houseName(state.brand);
        houseBtn.classList.toggle('is-set', state.brand !== 'all');
        priceBtn.querySelector('.cx-chip-t').textContent = state.price === 'any' ? 'Price' : bands[state.price].label;
        priceBtn.classList.toggle('is-set', state.price !== 'any');
        if (stockBox) stockBox.checked = state.stock;
        if (sortSel) sortSel.value = state.sort;
        viewBtns.forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.view === state.view ? 'true' : 'false'); });
        grid.classList.toggle('is-large', state.view === 'large');
    }

    function syncUrl() {
        if (!window.history || !history.replaceState) return;
        var q = new URLSearchParams(window.location.search);
        ['brand', 'price', 'stock', 'sort', 'view'].forEach(function (k) { q.delete(k); });
        if (state.brand !== 'all') q.set('brand', state.brand);
        if (state.price !== 'any') q.set('price', state.price);
        if (state.stock) q.set('stock', '1');
        if (state.sort !== 'featured') q.set('sort', state.sort);
        if (state.view !== 'grid') q.set('view', 'large');
        var s = q.toString();
        history.replaceState(null, '', window.location.pathname + (s ? '?' + s : '') + window.location.hash);
    }

    function render(reorder) {
        var list = cards.slice();
        if (state.sort === 'price-asc') list.sort(function (a, b) { return info(a).price - info(b).price || info(a).order - info(b).order; });
        else if (state.sort === 'price-desc') list.sort(function (a, b) { return info(b).price - info(a).price || info(a).order - info(b).order; });
        else if (state.sort === 'oldest') list.sort(function (a, b) { return info(b).order - info(a).order; });
        else list.sort(function (a, b) { return info(a).order - info(b).order; });

        if (reorder) list.forEach(function (c) { grid.appendChild(c); });
        var visible = [];
        list.forEach(function (c) {
            var on = matches(c, state);
            c.hidden = !on;
            if (on) visible.push(c);
        });
        placePicks(visible);

        var n = visible.length;
        grid.hidden = n === 0;
        result.textContent = n === total ? 'Showing all ' + total + ' pieces' : n + ' of ' + total + ' pieces';
        if (countN.textContent !== String(n)) {
            countN.textContent = n;
            if (!reduced) { countN.classList.remove('is-tick'); void countN.offsetWidth; countN.classList.add('is-tick'); }
        }
        var houseCount = Object.keys(houses).length;
        countW.textContent = (n === 1 ? 'piece' : 'pieces') + ' · ' + (state.brand === 'all' ? (houseCount === 4 ? 'Four houses' : houseCount + ' houses') : houseName(state.brand));
        setScene(state.brand);
        syncControls();
        renderActive();
        renderEmpty(n);
    }

    function set(patch) {
        grid.classList.remove('cx-intro');
        var reorder = 'sort' in patch && patch.sort !== state.sort;
        Object.keys(patch).forEach(function (k) { state[k] = patch[k]; });
        render(reorder);
        syncUrl();
    }

    function clearAll() { set({ brand: 'all', price: 'any', stock: false }); }

    // popovers: House and Price
    var openDd = null;
    function closeDd(focusBtn) {
        if (!openDd) return;
        var btn = openDd.querySelector('.cx-chip');
        openDd.querySelector('.cx-pop').hidden = true;
        btn.setAttribute('aria-expanded', 'false');
        if (focusBtn) btn.focus();
        openDd = null;
    }
    Array.prototype.forEach.call(document.querySelectorAll('.cx-dd'), function (dd) {
        var btn = dd.querySelector('.cx-chip');
        var pop = dd.querySelector('.cx-pop');
        btn.addEventListener('click', function () {
            if (openDd === dd) { closeDd(false); return; }
            closeDd(false);
            pop.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
            openDd = dd;
            var first = pop.querySelector('input:checked') || pop.querySelector('input:not(:disabled)');
            if (first) first.focus();
        });
        dd.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && openDd === dd) { e.stopPropagation(); closeDd(true); }
        });
        pop.addEventListener('click', function (e) {
            // a pointer click on an option closes the list; arrow keys only move the choice
            if (e.target.matches('input') && e.detail > 0) closeDd(true);
        });
        pop.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); closeDd(true); }
        });
    });
    document.addEventListener('click', function (e) {
        if (openDd && !openDd.contains(e.target)) closeDd(false);
    });
    document.addEventListener('focusin', function (e) {
        if (openDd && !openDd.contains(e.target)) closeDd(false);
    });

    houseRadios.forEach(function (r) { r.addEventListener('change', function () { if (r.checked) set({ brand: r.value }); }); });
    priceRadios.forEach(function (r) { r.addEventListener('change', function () { if (r.checked) set({ price: r.value }); }); });
    if (stockBox) stockBox.addEventListener('change', function () { set({ stock: stockBox.checked }); });
    if (sortSel) sortSel.addEventListener('change', function () { set({ sort: sortSel.value }); });
    viewBtns.forEach(function (b) { b.addEventListener('click', function () { set({ view: b.dataset.view }); }); });
    pills.forEach(function (p) { p.addEventListener('click', function () { set({ brand: p.dataset.brand }); }); });
    Array.prototype.forEach.call(document.querySelectorAll('[data-clear-all]'), function (b) {
        b.addEventListener('click', function () { clearAll(); sortSel.focus(); });
    });
    if (emptyFix) emptyFix.addEventListener('click', function () {
        if (emptyFix.dataset.fix === 'stock') set({ stock: false }); else set({ price: 'any' });
        sortSel.focus();
    });

    // the editor's picks follow the first row, so re-place them when the column count changes
    var lastCols = columns(), resizeRaf = 0;
    window.addEventListener('resize', function () {
        if (resizeRaf) return;
        resizeRaf = requestAnimationFrame(function () {
            resizeRaf = 0;
            var c = columns();
            if (c !== lastCols) { lastCols = c; render(false); }
        });
    });

    // pointer parallax on the masthead, throttled to one frame
    if (stage && !reduced && window.matchMedia && window.matchMedia('(pointer: fine)').matches) {
        var raf = 0, mx = 0, my = 0;
        stage.addEventListener('mousemove', function (e) {
            var r = stage.getBoundingClientRect();
            mx = (e.clientX - r.left) / r.width - 0.5;
            my = (e.clientY - r.top) / r.height - 0.5;
            if (!raf) raf = requestAnimationFrame(function () {
                raf = 0;
                stage.style.setProperty('--mx', mx.toFixed(3));
                stage.style.setProperty('--my', my.toFixed(3));
            });
        });
        stage.addEventListener('mouseleave', function () {
            stage.style.setProperty('--mx', '0');
            stage.style.setProperty('--my', '0');
        });
    }

    // quick view
    var qv = document.getElementById('cxQv');
    var qvAdd = document.getElementById('cxQvAdd');
    var lastFocus = null;
    function qvSet(id, text) { var el = document.getElementById(id); if (el) el.textContent = text; }
    function openQuick(id, trigger) {
        var w = watches[id];
        if (!w || !qv) return;
        lastFocus = trigger || document.activeElement;
        qvSet('cxQvId', id);
        qvSet('cxQvBrand', w.brand);
        qvSet('cxQvTitle', w.model);
        qvSet('cxQvLine', w.line);
        qvSet('cxQvPrice', w.priceText);
        qvSet('cxQvDesc', w.desc || 'Premium luxury timepiece crafted with precision and elegance.');
        var img = document.getElementById('cxQvImg');
        img.src = w.image;
        img.alt = w.brand + ' ' + w.model + ' watch';
        var stock = document.getElementById('cxQvStock');
        var key = w.stock <= 0 ? 'out' : (w.stock <= 5 ? 'low' : 'in');
        var card = grid.querySelector('.cx-card[data-id="' + id + '"] .cx-stock svg');
        stock.className = 'cx-stock is-' + key;
        stock.innerHTML = card ? card.outerHTML : '';
        stock.appendChild(document.createTextNode(key === 'out' ? 'Sold out' : (key === 'low' ? 'Only ' + w.stock + ' left' : 'In stock · ' + w.stock + ' available')));
        document.getElementById('cxQvMore').href = w.href;
        qvAdd.dataset.productId = id;
        qvAdd.dataset.productName = w.name;
        qvAdd.dataset.productPrice = w.price;
        qvAdd.dataset.productImage = w.image;
        qvAdd.dataset.productCategory = w.category;
        qvAdd.disabled = w.stock <= 0;
        qvAdd.classList.remove('disabled');
        qvAdd.textContent = w.stock <= 0 ? 'Sold out' : 'Add to Collection';
        qv.hidden = false;
        document.documentElement.style.overflow = 'hidden';
        qv.querySelector('.cx-icon').focus();
    }
    function closeQuick() {
        if (!qv || qv.hidden) return;
        qv.hidden = true;
        document.documentElement.style.overflow = '';
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }
    grid.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('.cx-qv-open') : null;
        if (b) openQuick(b.getAttribute('data-qv'), b);
    });
    if (qv) {
        Array.prototype.forEach.call(qv.querySelectorAll('[data-qv-close]'), function (b) { b.addEventListener('click', closeQuick); });
        qv.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { closeQuick(); return; }
            if (e.key !== 'Tab') return;
            var f = Array.prototype.filter.call(qv.querySelectorAll('button:not([tabindex="-1"]):not(:disabled), a[href]'), function (el) { return el.offsetParent !== null; });
            if (!f.length) return;
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && openDd) closeDd(true);
    });

    // first paint: the server already rendered the right order; fill counts, chips and the empty state
    render(false);
    // the intro stagger plays once
    if (!reduced) setTimeout(function () { grid.classList.remove('cx-intro'); }, 1600);
}());
