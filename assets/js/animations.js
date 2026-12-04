// =====================================================================
// animations.js: κινήσεις κατά το scroll
//   1. Κάρτες και γραμμές πινάκων εμφανίζονται απαλά (fade + μικρή άνοδος)
//      τη στιγμή που μπαίνουν στην οθόνη. Όσες φαίνονται μαζί έρχονται η μία μετά την άλλη.
//   2. Οι αριθμοί στις κάρτες της αρχικής "μετράνε" από το 0 μέχρι την τιμή τους.
// Τα γραφήματα έχουν τη δική τους κίνηση στο charts.js.
// Τα εφέ στο hover (κάρτες, κουμπιά, μενού) είναι στο style.css.
// Αν ο χρήστης έχει ζητήσει λιγότερη κίνηση από το σύστημα, δεν γίνεται τίποτα.
// =====================================================================

(function () {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches
        || !('IntersectionObserver' in window) || !document.body.animate) {
        return;
    }

    var EASE = 'cubic-bezier(.22, .9, .3, 1)';

    // ---------- 1. Εμφάνιση κατά το scroll ----------
    // Η κίνηση φτιάχνεται "σε παύση" (το στοιχείο μένει αόρατο) και ξεκινάει όταν φανεί
    var waiting = new Map();

    function prepare(node, frames, duration) {
        var a = node.animate(frames, { duration: duration, easing: EASE, fill: 'backwards' });
        a.pause();
        waiting.set(node, a);
    }

    var io = new IntersectionObserver(function (entries) {
        var k = 0;
        entries.forEach(function (entry) {
            if (!entry.isIntersecting) {
                return;
            }
            var a = waiting.get(entry.target);
            io.unobserve(entry.target);
            waiting.delete(entry.target);
            if (a) {
                // Όσα φάνηκαν μαζί ξεκινούν με μικρή καθυστέρηση το ένα μετά το άλλο
                a.effect.updateTiming({ delay: Math.min(k * 70, 420) });
                a.play();
                k++;
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.content .card').forEach(function (card) {
        prepare(card, [
            { opacity: 0, transform: 'translateY(14px)' },
            { opacity: 1, transform: 'none' }
        ], 550);
        io.observe(card);
    });

    document.querySelectorAll('.content .table tbody tr').forEach(function (row) {
        prepare(row, [
            { opacity: 0, transform: 'translateX(-8px)' },
            { opacity: 1, transform: 'none' }
        ], 400);
        io.observe(row);
    });

    // ---------- 2. Αριθμοί που μετράνε προς τα πάνω ----------
    function countUp(node) {
        var text = node.textContent.trim();
        if (!/^\d[\d.]*$/.test(text)) {
            return;                                   // μόνο ακέραιοι, π.χ. "15" ή "1.250"
        }
        var target = parseInt(text.replace(/\./g, ''), 10);
        var duration = 1100;
        var startTime = null;
        node.style.fontVariantNumeric = 'tabular-nums';   // τα ψηφία δεν "χορεύουν"
        function step(now) {
            if (startTime === null) {
                startTime = now;
            }
            var t = Math.min((now - startTime) / duration, 1);
            var eased = 1 - Math.pow(1 - t, 3);           // γρήγορα στην αρχή, αργά στο τέλος
            node.textContent = Math.round(target * eased).toLocaleString('el-GR');
            if (t < 1) {
                requestAnimationFrame(step);
            } else {
                node.textContent = text;              // ακριβώς η αρχική μορφή
            }
        }
        node.textContent = '0';
        requestAnimationFrame(step);
    }

    var counters = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                counters.unobserve(entry.target);
                countUp(entry.target);
            }
        });
    }, { threshold: 0.5 });

    document.querySelectorAll('.stat-value').forEach(function (node) {
        counters.observe(node);
    });
})();
