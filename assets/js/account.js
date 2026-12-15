// Account page: dirty-state tracking, inline validation, email-change notice, and two-step sign-out.
(function () {
    const form = document.getElementById('accountForm');
    if (!form) return;

    const saveBtn = document.getElementById('saveChangesBtn');
    const discardBtn = document.getElementById('discardChangesBtn');
    const emailInput = document.getElementById('acEmail');
    const emailNote = document.getElementById('acEmailNote');
    const signoutTrigger = document.getElementById('acSignoutTrigger');
    const signoutConfirm = document.getElementById('acSignoutConfirm');
    const signoutNote = document.getElementById('acSignoutNote');
    const signoutCancel = document.getElementById('acSignoutCancel');

    const fields = ['first_name', 'last_name', 'email', 'phone'];
    const initial = {};
    fields.forEach(function (name) {
        const el = form.elements[name];
        initial[name] = el ? el.value : '';
    });
    const initialEmail = (form.dataset.initialEmail || initial.email || '').trim().toLowerCase();

    function isDirty() {
        return fields.some(function (name) {
            const el = form.elements[name];
            return el && el.value.trim() !== initial[name].trim();
        });
    }

    function setFieldError(name, msg) {
        const input = form.elements[name];
        const errEl = form.querySelector('[data-err-for="' + name + '"]');
        if (input) input.classList.toggle('is-invalid', !!msg);
        if (errEl) {
            errEl.textContent = msg || '';
            errEl.hidden = !msg;
        }
    }

    function syncDirtyState() {
        const dirty = isDirty();
        if (saveBtn) saveBtn.disabled = !dirty;
        if (discardBtn) discardBtn.hidden = !dirty;
        if (emailInput && emailNote) {
            const currentEmail = emailInput.value.trim().toLowerCase();
            emailNote.hidden = !currentEmail || currentEmail === initialEmail;
        }
    }

    function validateAll() {
        let valid = true;
        const first = form.elements.first_name.value.trim();
        const last = form.elements.last_name.value.trim();
        const email = form.elements.email.value.trim();
        const phone = form.elements.phone.value.trim();

        if (!first) {
            setFieldError('first_name', 'Enter your first name.');
            valid = false;
        } else {
            setFieldError('first_name', '');
        }

        if (!last) {
            setFieldError('last_name', 'Enter your last name.');
            valid = false;
        } else {
            setFieldError('last_name', '');
        }

        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            setFieldError('email', 'Enter a valid email address.');
            valid = false;
        } else {
            setFieldError('email', '');
        }

        if (phone && !/^[0-9+\-\s()]{7,20}$/.test(phone)) {
            setFieldError('phone', 'Enter a valid phone number (7–20 digits).');
            valid = false;
        } else {
            setFieldError('phone', '');
        }

        return valid;
    }

    fields.forEach(function (name) {
        const el = form.elements[name];
        if (!el) return;
        el.addEventListener('input', function () {
            setFieldError(name, '');
            syncDirtyState();
        });
    });

    if (discardBtn) {
        discardBtn.addEventListener('click', function () {
            fields.forEach(function (name) {
                const el = form.elements[name];
                if (el) el.value = initial[name];
                setFieldError(name, '');
            });
            syncDirtyState();
        });
    }

    form.addEventListener('submit', function (e) {
        if (!validateAll()) {
            e.preventDefault();
            const firstBad = form.querySelector('.is-invalid');
            if (firstBad) firstBad.focus();
            return;
        }
        if (saveBtn) {
            saveBtn.disabled = true;
            saveBtn.textContent = 'Saving…';
        }
    });

    if (signoutTrigger && signoutConfirm) {
        signoutTrigger.addEventListener('click', function () {
            if (signoutNote) {
                signoutNote.textContent = isDirty()
                    ? 'You have unsaved changes. Sign out anyway?'
                    : 'Sign out of your Horologe account on this browser?';
            }
            signoutTrigger.hidden = true;
            signoutConfirm.hidden = false;
        });
    }

    if (signoutCancel && signoutTrigger && signoutConfirm) {
        signoutCancel.addEventListener('click', function () {
            signoutConfirm.hidden = true;
            signoutTrigger.hidden = false;
            signoutTrigger.focus();
        });
    }

    syncDirtyState();
})();
