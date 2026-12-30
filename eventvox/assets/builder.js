/* Shortcode maker on Settings > EventVOX (includes/class-builder.php): builds the chosen shortcode from its fields
   and asks the plugin for a preview of it (admin-ajax), a moment after the last change. */
(function () {
    var cfg = window.eventvoxBuilder;
    var box = document.querySelector('.evx-builder');
    if (!cfg || !box) {
        return;
    }
    var code = document.getElementById('evx-b-code');
    var preview = document.getElementById('evx-b-preview');
    var copy = document.getElementById('evx-b-copy');
    var choice = document.getElementById('evx-b-choice');
    var timer = null;
    var asked = 0;

    // The fields of the chosen shortcode
    function form() {
        return box.querySelector('tbody[data-for="' + choice.value + '"]');
    }

    // The attributes as the fields give them (a checkbox: data-on when ticked, data-off when not)
    function attributes() {
        var atts = {};
        var part = form();
        var fields = part ? part.querySelectorAll('[data-att]') : [];
        for (var i = 0; i < fields.length; i++) {
            var f = fields[i];
            var value = f.type === 'checkbox' ? (f.checked ? f.getAttribute('data-on') : f.getAttribute('data-off')) : f.value;
            atts[f.getAttribute('data-att')] = String(value || '').replace(/["\[\]]/g, '').trim();
        }
        return atts;
    }

    // The same as EventVOX_Builder::shortcode(): only what differs from the default
    function shortcode(atts) {
        var defaults = cfg.shortcodes[choice.value] || {};
        var out = '[' + choice.value;
        for (var key in defaults) {
            if (Object.prototype.hasOwnProperty.call(defaults, key)) {
                var value = atts[key] || '';
                if (value !== '' && value !== defaults[key]) {
                    out += ' ' + key + '="' + value + '"';
                }
            }
        }
        return out + ']';
    }

    function load(atts) {
        var nr = ++asked;
        var body = new FormData();
        body.append('action', cfg.action);
        body.append('nonce', cfg.nonce);
        body.append('code', choice.value);
        for (var key in atts) {
            if (Object.prototype.hasOwnProperty.call(atts, key)) {
                body.append('atts[' + key + ']', atts[key]);
            }
        }
        preview.style.opacity = '0.5';
        fetch(cfg.ajax, { method: 'POST', body: body, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (answer) {
                if (nr !== asked) {
                    return;
                }
                preview.style.opacity = '';
                if (!answer || !answer.success) {
                    throw new Error('preview');
                }
                // The HTML of the plugin's own shortcode, escaped there; its scripts (JSON-LD) are not run here
                preview.innerHTML = answer.data.html;
            })
            .catch(function () {
                if (nr === asked) {
                    preview.style.opacity = '';
                    preview.textContent = cfg.failed;
                }
            });
    }

    function update() {
        var atts = attributes();
        code.value = shortcode(atts);
        clearTimeout(timer);
        timer = setTimeout(function () { load(atts); }, 400);
    }

    // Another shortcode: only its fields
    choice.addEventListener('change', function () {
        var parts = box.querySelectorAll('tbody[data-for]');
        for (var i = 0; i < parts.length; i++) {
            parts[i].hidden = parts[i].getAttribute('data-for') !== choice.value;
        }
    });
    box.addEventListener('input', update);
    box.addEventListener('change', update);
    copy.addEventListener('click', function () {
        code.select();
        var done = function () {
            copy.textContent = cfg.copied;
            setTimeout(function () { copy.textContent = cfg.copy; }, 1500);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(code.value).then(done, function () { document.execCommand('copy'); done(); });
        } else {
            document.execCommand('copy');
            done();
        }
    });
    update();
})();
