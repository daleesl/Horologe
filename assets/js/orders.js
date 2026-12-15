// Order History: inline expandable receipts built with DOM nodes (no innerHTML) and cached per order.
(function () {
    const page = document.getElementById('orPage');
    if (!page) return;

    const cache = {};

    function fmt(amount) {
        return '$' + Number(amount || 0).toLocaleString('en-US', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    }

    function resolveImg(path) {
        if (!path) return '';
        if (path.indexOf('http') === 0 || path.indexOf('../') === 0) return path;
        return '../' + path.replace(/^\/+/, '');
    }

    function renderReceipt(container, data) {
        container.textContent = '';
        const products = Array.isArray(data.products) ? data.products : [];
        const order = data.order || {};

        if (!products.length) {
            const empty = document.createElement('p');
            empty.className = 'or-detail-loading';
            empty.textContent = 'No line items found for this order.';
            container.appendChild(empty);
            return;
        }

        const ul = document.createElement('ul');
        ul.className = 'or-lines';
        let computedTotal = 0;

        products.forEach(function (p) {
            const qty = parseInt(p.quantity, 10) || 1;
            const unit = parseFloat(p.price) || 0;
            const sub = qty * unit;
            computedTotal += sub;

            const li = document.createElement('li');
            li.className = 'or-line';

            const thumb = document.createElement('div');
            thumb.className = 'or-line-thumb';
            const src = resolveImg(p.image);
            if (src) {
                const img = document.createElement('img');
                img.src = src;
                img.alt = p.product_name || 'Timepiece';
                img.loading = 'lazy';
                thumb.appendChild(img);
            }

            const mid = document.createElement('div');
            const name = document.createElement('p');
            name.className = 'or-line-name';
            name.textContent = p.product_name || 'Horologe timepiece';
            const meta = document.createElement('p');
            meta.className = 'or-line-qty hz-num';
            meta.textContent = qty + ' × ' + fmt(unit);
            mid.appendChild(name);
            mid.appendChild(meta);

            const price = document.createElement('span');
            price.className = 'or-line-sub hz-num';
            price.textContent = fmt(sub);

            li.appendChild(thumb);
            li.appendChild(mid);
            li.appendChild(price);
            ul.appendChild(li);
        });

        container.appendChild(ul);

        const foot = document.createElement('div');
        foot.className = 'or-receipt-foot';

        const shipRow = document.createElement('div');
        shipRow.className = 'or-receipt-row';
        const shipLbl = document.createElement('span');
        shipLbl.textContent = 'Insured shipping';
        const shipVal = document.createElement('span');
        shipVal.textContent = 'Complimentary';
        shipRow.appendChild(shipLbl);
        shipRow.appendChild(shipVal);

        const totRow = document.createElement('div');
        totRow.className = 'or-receipt-row is-total';
        const totLbl = document.createElement('span');
        totLbl.textContent = 'Total paid';
        const totVal = document.createElement('span');
        totVal.className = 'hz-num';
        totVal.textContent = fmt(order.total_amount !== undefined ? order.total_amount : computedTotal);
        totRow.appendChild(totLbl);
        totRow.appendChild(totVal);

        foot.appendChild(shipRow);
        foot.appendChild(totRow);
        container.appendChild(foot);
    }

    function renderError(container, orderId, msg) {
        container.textContent = '';
        const wrap = document.createElement('div');
        wrap.className = 'or-detail-err';

        const text = document.createElement('span');
        text.textContent = msg;

        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'or-retry';
        retry.textContent = 'Try again';
        retry.addEventListener('click', function () {
            loadOrder(orderId, container);
        });

        wrap.appendChild(text);
        wrap.appendChild(retry);
        container.appendChild(wrap);
    }

    async function loadOrder(orderId, container) {
        if (cache[orderId]) {
            renderReceipt(container, cache[orderId]);
            return;
        }

        container.textContent = '';
        const loading = document.createElement('p');
        loading.className = 'or-detail-loading';
        loading.textContent = 'Loading order receipt…';
        container.appendChild(loading);

        try {
            const res = await fetch('../actions/order_details_api.php?order_id=' + encodeURIComponent(orderId));
            const data = await res.json();
            if (!res.ok || !data || data.error) {
                renderError(container, orderId, (data && data.error) ? data.error : 'Order details could not be loaded.');
                return;
            }
            cache[orderId] = data;
            renderReceipt(container, data);
        } catch (err) {
            renderError(container, orderId, 'Connection lost while loading order details.');
        }
    }

    page.addEventListener('click', function (e) {
        const btn = e.target.closest('.view-order-btn');
        if (!btn) return;

        const orderId = btn.dataset.orderId;
        const panelId = btn.getAttribute('aria-controls');
        const panel = panelId ? document.getElementById(panelId) : null;
        if (!panel) return;

        const isOpen = btn.getAttribute('aria-expanded') === 'true';
        const nextOpen = !isOpen;
        btn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
        const label = btn.querySelector('.or-toggle-text');
        if (label) label.textContent = nextOpen ? 'Hide details' : 'View details';
        panel.hidden = !nextOpen;

        if (nextOpen) {
            const body = panel.querySelector('[data-detail-body]');
            if (body) loadOrder(orderId, body);
        }
    });
})();
