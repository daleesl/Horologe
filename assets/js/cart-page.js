// Cart page: live selection, stock-capped quantity updates, reversible remove (Undo), and checkout handoff.
(function () {
    const page = document.getElementById('ctPage');
    if (!page) return;

    const isLoggedIn = page.dataset.loggedIn === '1';
    const listEl = document.getElementById('productsContainer');
    const selectAllEl = document.getElementById('ctSelectAll');
    const removeSelectedBtn = document.getElementById('ctRemoveSelected');
    const checkoutBtn = document.getElementById('proceedCheckout');
    const checkoutHint = document.getElementById('ctCheckoutHint');
    const subtotalEl = document.getElementById('subtotal');
    const totalEl = document.getElementById('total');
    const summaryPiecesEl = document.getElementById('ctSummaryPieces');
    const subtitleEl = document.getElementById('ctSubtitle');
    const undoBar = document.getElementById('ctUndoBar');
    const undoText = document.getElementById('ctUndoText');
    const undoBtn = document.getElementById('ctUndoAction');
    const errorBar = document.getElementById('ctErrorBar');

    let lastRemoved = null;
    let undoTimer = null;

    function fmt(amount) {
        return '$' + Number(amount || 0).toLocaleString('en-US', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        });
    }

    function showError(msg) {
        if (!errorBar) return;
        errorBar.textContent = msg;
        errorBar.hidden = !msg;
    }

    async function postForm(url, data) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams(data)
        });
        let json = {};
        try {
            json = await res.json();
        } catch (e) {
            json = {};
        }
        return { ok: res.ok, status: res.status, data: json };
    }

    function getRows() {
        return listEl ? Array.prototype.slice.call(listEl.querySelectorAll('.cart-item')) : [];
    }

    function syncRowStepper(row) {
        const qtyInput = row.querySelector('.item-qty');
        const decBtn = row.querySelector('.btn-decrease');
        const incBtn = row.querySelector('.btn-increase');
        const qty = parseInt(qtyInput ? qtyInput.value : '1', 10) || 1;
        const stock = parseInt(row.dataset.stock || '1', 10) || 1;
        const unit = parseFloat(row.dataset.unitPrice || '0');
        const lineEl = row.querySelector('.item-price');
        const unitNote = row.querySelector('.ct-unit-note');

        if (decBtn) decBtn.disabled = qty <= 1;
        if (incBtn) incBtn.disabled = qty >= stock;
        if (lineEl) lineEl.textContent = fmt(unit * qty);
        if (unitNote) {
            unitNote.textContent = fmt(unit) + ' each';
            unitNote.hidden = qty <= 1;
        }
    }

    function recalcSummary() {
        const rows = getRows();
        let subtotal = 0;
        let selectedPieces = 0;
        let checkedRows = 0;

        rows.forEach(function (row) {
            const box = row.querySelector('.select-item');
            const checked = !!(box && box.checked);
            row.classList.toggle('is-unchecked', !checked);
            if (!checked) return;

            checkedRows += 1;
            const unit = parseFloat(row.dataset.unitPrice || '0');
            const qtyInput = row.querySelector('.item-qty');
            const qty = qtyInput ? parseInt(qtyInput.value, 10) || 0 : 0;
            selectedPieces += qty;
            subtotal += unit * qty;
        });

        if (subtotalEl) subtotalEl.textContent = fmt(subtotal);
        if (totalEl) totalEl.textContent = fmt(subtotal);
        if (summaryPiecesEl) summaryPiecesEl.textContent = String(selectedPieces);

        if (subtitleEl) {
            if (rows.length === 0) {
                subtitleEl.textContent = 'No timepieces selected yet.';
            } else if (selectedPieces === 0) {
                subtitleEl.textContent = 'No pieces selected for checkout.';
            } else {
                subtitleEl.textContent = selectedPieces + (selectedPieces === 1 ? ' piece' : ' pieces') + ' ready for checkout';
            }
        }

        if (selectAllEl) {
            selectAllEl.checked = rows.length > 0 && checkedRows === rows.length;
            selectAllEl.indeterminate = checkedRows > 0 && checkedRows < rows.length;
        }
        if (removeSelectedBtn) {
            removeSelectedBtn.disabled = checkedRows === 0;
        }
        if (checkoutBtn) {
            checkoutBtn.disabled = checkedRows === 0;
        }
        if (checkoutHint) {
            checkoutHint.hidden = checkedRows > 0;
        }
    }

    function syncNavbarBadge() {
        if (typeof updateCartCountDisplay === 'function') {
            updateCartCountDisplay();
        }
    }

    function showUndo(item) {
        if (!undoBar || !undoText) return;
        lastRemoved = item;
        undoText.textContent = 'Removed "' + item.name + '" from your cart.';
        undoBar.hidden = false;
        clearTimeout(undoTimer);
        undoTimer = setTimeout(function () {
            undoBar.hidden = true;
            lastRemoved = null;
        }, 8000);
    }

    async function updateRowQuantity(row, nextQty) {
        const id = row.dataset.productId;
        const msgEl = row.querySelector('.ct-row-msg');
        const qtyInput = row.querySelector('.item-qty');
        if (msgEl) { msgEl.hidden = true; msgEl.textContent = ''; }
        showError('');
        row.classList.add('is-busy');

        try {
            const res = await postForm('../actions/cart/update.php', {
                product_id: id,
                quantity: nextQty
            });
            if (!res.ok || res.data.error) {
                const errText = res.data.error || 'Could not update quantity.';
                if (msgEl) {
                    msgEl.textContent = errText;
                    msgEl.hidden = false;
                } else {
                    showError(errText);
                }
                return;
            }
            if (qtyInput) qtyInput.value = String(nextQty);
            syncRowStepper(row);
            recalcSummary();
            syncNavbarBadge();
        } catch (err) {
            showError('Connection lost while updating quantity. Please try again.');
        } finally {
            row.classList.remove('is-busy');
        }
    }

    async function removeRow(row) {
        const id = row.dataset.productId;
        const name = row.dataset.name || 'Timepiece';
        const qtyInput = row.querySelector('.item-qty');
        const qty = qtyInput ? parseInt(qtyInput.value, 10) || 1 : 1;

        showError('');
        row.classList.add('is-busy');

        try {
            const res = await postForm('../actions/cart/remove.php', { product_id: id });
            if (!res.ok || res.data.error) {
                showError(res.data.error || 'Could not remove item. Please try again.');
                row.classList.remove('is-busy');
                return;
            }
            row.remove();
            syncNavbarBadge();

            if (getRows().length === 0) {
                window.location.reload();
                return;
            }
            recalcSummary();
            showUndo({ id: id, name: name, quantity: qty });
        } catch (err) {
            showError('Connection lost while removing item. Please try again.');
            row.classList.remove('is-busy');
        }
    }

    if (listEl) {
        listEl.addEventListener('click', function (e) {
            const incBtn = e.target.closest('.btn-increase');
            if (incBtn) {
                const row = incBtn.closest('.cart-item');
                const input = row.querySelector('.item-qty');
                const current = parseInt(input.value, 10) || 1;
                const stock = parseInt(row.dataset.stock || '1', 10) || 1;
                if (current < stock) {
                    updateRowQuantity(row, current + 1);
                }
                return;
            }

            const decBtn = e.target.closest('.btn-decrease');
            if (decBtn) {
                const row = decBtn.closest('.cart-item');
                const input = row.querySelector('.item-qty');
                const current = parseInt(input.value, 10) || 1;
                if (current > 1) {
                    updateRowQuantity(row, current - 1);
                }
                return;
            }

            const rmBtn = e.target.closest('.link-remove');
            if (rmBtn) {
                e.preventDefault();
                removeRow(rmBtn.closest('.cart-item'));
            }
        });

        listEl.addEventListener('change', function (e) {
            if (e.target.classList.contains('select-item')) {
                recalcSummary();
            }
        });
    }

    if (selectAllEl) {
        selectAllEl.addEventListener('change', function () {
            const check = selectAllEl.checked;
            getRows().forEach(function (row) {
                const box = row.querySelector('.select-item');
                if (box) box.checked = check;
            });
            recalcSummary();
        });
    }

    if (removeSelectedBtn) {
        removeSelectedBtn.addEventListener('click', async function () {
            const selectedRows = getRows().filter(function (row) {
                const box = row.querySelector('.select-item');
                return box && box.checked;
            });
            if (!selectedRows.length) return;
            const ids = selectedRows.map(function (r) { return r.dataset.productId; });

            showError('');
            removeSelectedBtn.disabled = true;
            try {
                const res = await postForm('../actions/cart/remove_selected.php', {
                    selected_ids: ids.join(',')
                });
                if (!res.ok || res.data.error) {
                    showError(res.data.error || 'Could not remove selected items.');
                    recalcSummary();
                    return;
                }
                window.location.reload();
            } catch (err) {
                showError('Connection lost while removing selected items.');
                recalcSummary();
            }
        });
    }

    if (undoBtn) {
        undoBtn.addEventListener('click', async function () {
            if (!lastRemoved) return;
            const restore = lastRemoved;
            lastRemoved = null;
            undoBtn.disabled = true;
            try {
                const res = await postForm('../actions/cart/add.php', {
                    product_id: restore.id,
                    quantity: restore.quantity
                });
                if (res.status === 401 && res.data.login_url) {
                    window.location.href = res.data.login_url;
                    return;
                }
                window.location.reload();
            } catch (err) {
                showError('Could not restore item. Please add it again from Collections.');
                undoBtn.disabled = false;
            }
        });
    }

    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', async function (e) {
            e.preventDefault();
            if (!isLoggedIn) {
                window.location.href = '../auth/sign-in.php';
                return;
            }
            const selectedIds = getRows()
                .filter(function (row) {
                    const box = row.querySelector('.select-item');
                    return box && box.checked;
                })
                .map(function (row) { return row.dataset.productId; });

            if (!selectedIds.length) {
                recalcSummary();
                return;
            }
            checkoutBtn.disabled = true;
            try {
                const res = await postForm('../actions/cart/select.php', {
                    selected_ids: selectedIds.join(',')
                });
                if (!res.ok || res.data.error) {
                    showError(res.data.error || 'Could not prepare checkout. Please try again.');
                    checkoutBtn.disabled = false;
                    return;
                }
                window.location.href = 'checkout.php';
            } catch (err) {
                showError('Connection lost while starting checkout. Please try again.');
                checkoutBtn.disabled = false;
            }
        });
    }

    getRows().forEach(syncRowStepper);
    recalcSummary();
})();
