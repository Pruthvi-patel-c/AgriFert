(function () {
    'use strict';

    var menuToggle = document.querySelector('.menu-toggle');
    var mobileNav = document.getElementById('mobile-nav');

    if (menuToggle && mobileNav) {
        menuToggle.addEventListener('click', function () {
            var open = mobileNav.hasAttribute('hidden');
            if (open) {
                mobileNav.removeAttribute('hidden');
            } else {
                mobileNav.setAttribute('hidden', '');
            }
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            menuToggle.classList.toggle('is-open', open);
        });
    }

    document.addEventListener('click', function (event) {
        document.querySelectorAll('details.lang-menu[open]').forEach(function (details) {
            if (!details.contains(event.target)) {
                details.removeAttribute('open');
            }
        });
    });

    function ensureToastBox() {
        var box = document.getElementById('agrifert-toasts');
        if (!box) {
            box = document.createElement('div');
            box.id = 'agrifert-toasts';
            box.className = 'toast-box';
            box.setAttribute('role', 'status');
            box.setAttribute('aria-live', 'polite');
            document.body.appendChild(box);
        }
        return box;
    }

    function toast(message, type) {
        var box = ensureToastBox();
        var item = document.createElement('div');
        item.className = 'toast toast-' + (type || 'info');
        item.textContent = message;
        box.appendChild(item);
        window.setTimeout(function () {
            item.classList.add('is-leaving');
            window.setTimeout(function () { item.remove(); }, 260);
        }, 3200);
    }

    function updateBadges(count) {
        document.querySelectorAll('.cart-badge').forEach(function (badge) {
            if (count > 0) {
                badge.textContent = count;
                badge.hidden = false;
            } else {
                badge.hidden = true;
            }
        });
        document.querySelectorAll('[data-cart-count]').forEach(function (el) {
            el.textContent = count;
        });
    }

    document.querySelectorAll('form[data-cart-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.fetch) {
                return;
            }
            event.preventDefault();

            var button = form.querySelector('button[type="submit"]');
            var label = button ? button.innerHTML : '';
            if (button) {
                button.disabled = true;
                button.innerHTML = '…';
            }

            fetch('api/cart.php', {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    if (data && data.ok) {
                        updateBadges(Number(data.count || 0));
                        toast(data.message || 'Added to cart.', 'success');
                    } else {
                        toast((data && data.message) || 'Could not add this item.', 'error');
                    }
                })
                .catch(function () {
                    toast('Network error. Please try again.', 'error');
                })
                .finally(function () {
                    if (button) {
                        button.disabled = false;
                        button.innerHTML = label;
                    }
                });
        });
    });

    document.querySelectorAll('[data-qty]').forEach(function (control) {
        var input = control.querySelector('input');
        if (!input) { return; }
        var decrease = control.querySelector('[data-qty-down]');
        var increase = control.querySelector('[data-qty-up]');
        var max = Number(input.getAttribute('max') || 20);

        function setValue(next) {
            var value = Math.min(max, Math.max(1, next));
            input.value = value;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (decrease) {
            decrease.addEventListener('click', function () { setValue(Number(input.value) - 1); });
        }
        if (increase) {
            increase.addEventListener('click', function () { setValue(Number(input.value) + 1); });
        }
    });

    document.querySelectorAll('[data-auto-submit]').forEach(function (input) {
        input.addEventListener('change', function () {
            if (input.form) { input.form.submit(); }
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    window.setTimeout(function () {
        document.querySelectorAll('.flash').forEach(function (flash) {
            flash.classList.add('is-leaving');
            window.setTimeout(function () { flash.remove(); }, 300);
        });
    }, 5200);
})();
