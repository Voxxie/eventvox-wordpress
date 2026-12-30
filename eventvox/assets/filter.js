/* Komende events with filter="ja" (includes/class-lists.php, filter_bar): hides the events that do not match the
   search text (name and place, upper and lower case and accents alike), the place and the month. In the browser only.
   Listens on the whole document, so a list that comes later (the preview of a block in the editor) filters too. */
(function () {
    if (window.eventvoxFilter) {
        return;
    }
    window.eventvoxFilter = true;
    function plain(text) {
        text = String(text || '').toLowerCase();
        return text.normalize ? text.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : text;
    }
    function apply(event) {
        var bar = event.target && event.target.closest ? event.target.closest('.eventvox-filter') : null;
        if (!bar) {
            return;
        }
        var box = bar.parentNode;
        var items = box.querySelectorAll('[data-evx-text]');
        var none = box.querySelector('.eventvox-filter-none');
        var text = bar.querySelector('.eventvox-filter-text');
        var place = bar.querySelector('.eventvox-filter-place');
        var month = bar.querySelector('.eventvox-filter-month');
        var words = plain(text ? text.value : '').split(/\s+/).filter(function (w) { return w !== ''; });
        var shown = 0;
        for (var i = 0; i < items.length; i++) {
            var item = items[i];
            var hay = plain(item.getAttribute('data-evx-text'));
            var ok = words.every(function (w) { return hay.indexOf(w) !== -1; })
                && (!place || place.value === '' || item.getAttribute('data-evx-place') === place.value)
                && (!month || month.value === '' || item.getAttribute('data-evx-month') === month.value);
            item.hidden = !ok;
            if (ok) {
                shown++;
            }
        }
        if (none) {
            none.hidden = shown > 0;
        }
    }
    document.addEventListener('input', apply);
    document.addEventListener('change', apply);
})();
