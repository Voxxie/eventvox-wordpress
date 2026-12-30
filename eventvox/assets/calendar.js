/* Komende events as a calendar (includes/class-lists.php, calendar): the server draws every month, one visible; the
   arrows show the month before or after without loading the page again (and put ?evx_maand= in the address, so a
   reload or a shared link opens that month). Without this script the arrows are plain links to that address.
   Listens on the whole document, so a calendar that comes later (the preview of a block in the editor) works too. */
(function () {
    if (window.eventvoxCalendar) {
        return;
    }
    window.eventvoxCalendar = true;
    document.addEventListener('click', function (event) {
        var link = event.target && event.target.closest ? event.target.closest('.eventvox-calendar a[data-evx-month]') : null;
        if (!link) {
            return;
        }
        var calendar = link.closest('.eventvox-calendar');
        var target = calendar.querySelector('.eventvox-cal-month[data-month="' + link.getAttribute('data-evx-month') + '"]');
        if (!target) {
            return;
        }
        event.preventDefault();
        var months = calendar.querySelectorAll('.eventvox-cal-month');
        for (var i = 0; i < months.length; i++) {
            months[i].hidden = months[i] !== target;
        }
        // On the site the address follows (not in the editor, whose address is not the page's)
        if (window.history && history.replaceState && !document.body.classList.contains('block-editor-iframe__body')
            && !document.body.classList.contains('wp-admin')) {
            try {
                history.replaceState(null, '', link.href.split('#')[0]);
            } catch (e) {
                // Another origin or a sandbox: the address stays
            }
        }
        var focus = target.querySelector('.eventvox-cal-title');
        if (focus) {
            focus.setAttribute('tabindex', '-1');
            focus.focus({ preventScroll: true });
        }
    });
})();
