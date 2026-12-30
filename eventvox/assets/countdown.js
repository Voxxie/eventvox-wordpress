/* EventVOX aftellen (includes/class-countdown.php): keeps the tiles running each second, from the moment in data-until
   (so a cached page counts right too). At that moment: the text for then (Nu bezig, De kaartverkoop is begonnen) and,
   for a sale, the button; after data-over (the end of the event) that text goes away. It looks for the boxes on every
   tick, so a box that comes later (the preview of a block in the editor, the shortcode maker) runs too. */
(function () {
    if (window.eventvoxCountdown) {
        return;
    }
    window.eventvoxCountdown = true;
    function tick() {
        var now = Date.now();
        var boxes = document.querySelectorAll('.eventvox-countdown-box[data-until]');
        for (var i = 0; i < boxes.length; i++) {
            var box = boxes[i];
            var until = Date.parse(box.getAttribute('data-until'));
            if (isNaN(until)) {
                continue;
            }
            var left = Math.max(0, Math.floor((until - now) / 1000));
            var parts = { d: Math.floor(left / 86400), h: Math.floor(left % 86400 / 3600), m: Math.floor(left % 3600 / 60), s: left % 60 };
            var values = box.querySelectorAll('[data-unit]');
            for (var j = 0; j < values.length; j++) {
                var value = parts[values[j].getAttribute('data-unit')];
                if (values[j].textContent !== String(value)) {
                    values[j].textContent = String(value);
                    var unit = values[j].nextElementSibling;
                    if (unit) {
                        unit.textContent = unit.getAttribute(value === 1 ? 'data-one' : 'data-many');
                    }
                }
            }
            var done = left === 0;
            var tiles = box.querySelector('.eventvox-countdown-tiles');
            var text = box.querySelector('.eventvox-countdown-done');
            var over = Date.parse(box.getAttribute('data-over') || '');
            if (tiles) {
                tiles.hidden = done;
            }
            if (text) {
                text.hidden = !done || (!isNaN(over) && now >= over);
            }
            var later = box.querySelector('.eventvox-countdown-later');
            if (later && done) {
                later.hidden = false;
            }
        }
    }
    tick();
    setInterval(tick, 1000);
})();
