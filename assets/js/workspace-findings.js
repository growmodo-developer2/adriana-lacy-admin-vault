/**
 * Brief workspace — findings cards cloning.
 */
(function () {
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-add-finding-row]');
        if (!btn) {
            return;
        }
        const list = document.querySelector('[data-findings-table]');
        if (!list) {
            return;
        }
        const cards = list.querySelectorAll('.tav-finding-card');
        const last = cards[cards.length - 1];
        if (!last) {
            return;
        }
        const clone = last.cloneNode(true);
        const idx = cards.length;
        clone.querySelectorAll('[name]').forEach(function (el) {
            el.name = el.name.replace(/\[\d+\]/, '[' + idx + ']');
            if (el.type === 'checkbox') {
                el.checked = false;
            } else if (el.type === 'hidden' && el.name.indexOf('finding_id') !== -1) {
                el.value = '';
            } else {
                el.value = '';
            }
            el.disabled = false;
        });
        list.appendChild(clone);
    });
})();
