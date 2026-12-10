(function () {
    var page = document.getElementById('hxPage');
    var stage = document.getElementById('hxStage');
    if (!page || !stage) return;

    var reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var thumbs = Array.prototype.slice.call(stage.querySelectorAll('.hx-thumb'));
    var plates = stage.querySelectorAll('.hx-plate');
    var wimgs = stage.querySelectorAll('.hx-wimg');
    var overlays = stage.querySelectorAll('.hx-slide');
    var caps = stage.querySelectorAll('.hx-cap');
    var words = document.getElementById('hxWords');
    var capsBox = document.getElementById('hxCaps');
    var pauseBtn = document.getElementById('hxPause');
    var n = thumbs.length;
    var cur = 0;
    var paused = reduced;

    function restart(el, cls) {
        el.classList.remove(cls);
        void el.offsetWidth;
        el.classList.add(cls);
    }

    function syncPause() {
        page.classList.toggle('is-paused', paused);
        capsBox.setAttribute('aria-live', paused ? 'polite' : 'off');
        pauseBtn.setAttribute('aria-label', paused ? 'Play the featured pieces' : 'Pause the featured pieces');
        pauseBtn.querySelector('.hx-i-pause').hidden = paused;
        pauseBtn.querySelector('.hx-i-play').hidden = !paused;
    }

    function go(i) {
        if (!n) return;
        cur = (i + n) % n;
        for (var k = 0; k < n; k++) {
            var on = k === cur;
            if (plates[k]) plates[k].classList.toggle('is-on', on);
            if (wimgs[k]) {
                wimgs[k].classList.toggle('is-on', on);
                if (on) wimgs[k].removeAttribute('aria-hidden'); else wimgs[k].setAttribute('aria-hidden', 'true');
            }
            if (caps[k]) {
                caps[k].classList.toggle('is-on', on);
                if (on) { caps[k].removeAttribute('aria-hidden'); caps[k].removeAttribute('tabindex'); }
                else { caps[k].setAttribute('aria-hidden', 'true'); caps[k].setAttribute('tabindex', '-1'); }
            }
            thumbs[k].setAttribute('aria-current', on ? 'true' : 'false');
            thumbs[k].querySelector('.hx-ring').classList.remove('is-run');
        }
        for (var o = 0; o < overlays.length; o++) {
            overlays[o].classList.toggle('is-on', Number(overlays[o].getAttribute('data-slide')) === cur);
        }
        restart(words, 'is-on');
        if (!paused) {
            void stage.offsetWidth;
            thumbs[cur].querySelector('.hx-ring').classList.add('is-run');
        }
    }

    thumbs.forEach(function (t, i) {
        t.addEventListener('click', function () { go(i); });
        t.querySelector('rect').addEventListener('animationend', function (e) {
            if (e.animationName === 'hxtick' && !paused) go(cur + 1);
        });
    });

    pauseBtn.addEventListener('click', function () {
        paused = !paused;
        syncPause();
        var ring = thumbs[cur] && thumbs[cur].querySelector('.hx-ring');
        if (!paused && ring && !ring.classList.contains('is-run')) ring.classList.add('is-run');
    });

    // swipe
    var tx = null;
    stage.addEventListener('touchstart', function (e) { tx = e.touches[0] ? e.touches[0].clientX : null; }, { passive: true });
    stage.addEventListener('touchend', function (e) {
        if (tx === null) return;
        var t = e.changedTouches[0];
        var dx = t ? t.clientX - tx : 0;
        tx = null;
        if (Math.abs(dx) > 40) go(cur + (dx < 0 ? 1 : -1));
    }, { passive: true });

    // pointer parallax, throttled to one frame
    if (!reduced && window.matchMedia && window.matchMedia('(pointer: fine)').matches) {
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

    // the existing chat launcher lifts clear of the hero's bottom bar while the two would overlap; autoplay holds while the hero is off screen
    var launcher = document.getElementById('chatToggle');
    var bar = stage.querySelector('.hx-bar');
    var heroVisible = false, liftRaf = 0;
    function lift() {
        liftRaf = 0;
        if (!launcher) return;
        var px = 0;
        if (heroVisible) {
            var vh = window.innerHeight, b = bar.getBoundingClientRect(), l = launcher.getBoundingClientRect();
            var natural = { top: l.top + (Number(launcher.dataset.hxLift) || 0), bottom: l.bottom + (Number(launcher.dataset.hxLift) || 0) };
            if (b.bottom > natural.top && b.top < natural.bottom) px = Math.round(natural.bottom - b.top + 12);
        }
        launcher.dataset.hxLift = px;
        launcher.style.translate = px ? '0 ' + (-px) + 'px' : '';
    }
    function queueLift() { if (!liftRaf) liftRaf = requestAnimationFrame(lift); }
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (es) {
            heroVisible = es[0].isIntersecting;
            stage.classList.toggle('is-away', !heroVisible);
            queueLift();
        }, { threshold: [0, 0.05] }).observe(stage);
        window.addEventListener('scroll', queueLift, { passive: true });
        window.addEventListener('resize', queueLift);
    }

    // reveal once on scroll
    var rv = document.querySelectorAll('[data-rv]');
    if (!reduced && 'IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) {
            es.forEach(function (e) {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
        var vh = window.innerHeight || 0;
        Array.prototype.forEach.call(rv, function (el) {
            if (el.getBoundingClientRect().top < vh * 0.92) el.classList.add('is-in'); else io.observe(el);
        });
        page.classList.add('hx-armed');
    }

    // closing band opens the existing concierge chat
    var ask = document.getElementById('hxAskConcierge');
    if (ask) ask.addEventListener('click', function () {
        var t = document.getElementById('chatToggle');
        if (t) t.click();
    });

    syncPause();
    go(0);
}());

// featured collection: house tabs and add to Collection
(function () {
    var root = document.getElementById('fcRoot');
    if (!root) return;

    var reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var list = root.querySelector('[role="tablist"]');
    var tabs = Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
    var panels = tabs.map(function (t) { return document.getElementById(t.getAttribute('aria-controls')); });
    var status = document.getElementById('fcStatus');
    var shown = panels[0];
    var timer = 0;

    function show(p) {
        panels.forEach(function (x) {
            if (x !== p) { x.hidden = true; x.classList.remove('is-out', 'is-in'); }
        });
        p.classList.remove('is-out', 'is-in');
        p.hidden = false;
        shown = p;
        if (!reduced) {
            void p.offsetWidth;
            p.classList.add('is-in');
        }
    }

    function select(i, focus) {
        var next = panels[i];
        tabs.forEach(function (t, k) {
            t.setAttribute('aria-selected', k === i ? 'true' : 'false');
            t.tabIndex = k === i ? 0 : -1;
        });
        if (focus) tabs[i].focus();
        if (next === shown) return;
        clearTimeout(timer);
        if (reduced) {
            show(next);
        } else {
            shown.classList.add('is-out');
            timer = setTimeout(function () { show(next); }, 150);
        }
    }

    if (list) list.hidden = false;
    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { select(i, false); });
        t.addEventListener('keydown', function (e) {
            var to = -1;
            if (e.key === 'ArrowRight' || e.key === 'ArrowDown') to = (i + 1) % tabs.length;
            else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') to = (i - 1 + tabs.length) % tabs.length;
            else if (e.key === 'Home') to = 0;
            else if (e.key === 'End') to = tabs.length - 1;
            if (to < 0) return;
            e.preventDefault();
            select(to, true);
        });
    });

    // add through cart.js so the nav count and notice behave as everywhere else
    root.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.fc-add') : null;
        if (!btn) return;
        e.preventDefault();
        if (btn.dataset.busy || typeof addToCart !== 'function' || typeof buildProductFromDataset !== 'function') return;
        btn.dataset.busy = '1';
        var full = btn.getAttribute('data-full') || '';
        var label = btn.querySelector('.fc-add-t');
        var rest = btn.getAttribute('data-label') || 'Add';
        var restAria = btn.getAttribute('aria-label');
        addToCart(buildProductFromDataset(btn), 1).then(function () {
            label.textContent = 'Added';
            btn.classList.add('is-added');
            btn.setAttribute('aria-label', full + ' added to your Collection');
            if (status) status.textContent = full + ' added to your Collection.';
            setTimeout(function () {
                label.textContent = rest;
                btn.classList.remove('is-added');
                btn.setAttribute('aria-label', restAria);
                delete btn.dataset.busy;
            }, 1600);
        }).catch(function (err) {
            console.error('Add to cart failed', err);
            delete btn.dataset.busy;
            if (typeof showCartNotification === 'function') showCartNotification('Unable to add to cart right now.');
        });
    });
}());
