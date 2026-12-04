// =====================================================================
// charts.js: γραφήματα σε στυλ "Filament" χωρίς βιβλιοθήκη (SVG)
// Κάθε <div class="chart" data-chart="..." data-labels='[...]' data-values='[...]'>
// γίνεται γράφημα. Τύποι: line, bar, doughnut, spark-line, spark-bar.
// Τα χρώματα έρχονται από το CSS (μεταβλητές), οπότε αλλάζουν μαζί με το θέμα.
// Τα γραφήματα ξανασχεδιάζονται όταν αλλάζει το πλάτος τους.
// =====================================================================

(function () {
    var NS = 'http://www.w3.org/2000/svg';

    function fmt(n) {
        return Number(n).toLocaleString('el-GR');
    }

    function svgEl(name, attrs, parent) {
        var node = document.createElementNS(NS, name);
        Object.keys(attrs).forEach(function (k) { node.setAttribute(k, attrs[k]); });
        if (parent) {
            parent.appendChild(node);
        }
        return node;
    }

    // "Στρογγυλό" μέγιστο για τον άξονα Y: 4 διαστήματα με βήμα 1, 2 ή 5 × 10^k
    function niceScale(max) {
        if (max <= 0) {
            return { max: 4, step: 1 };
        }
        var raw = max / 4;
        var pow = Math.pow(10, Math.floor(Math.log10(raw)));
        var step = [1, 2, 5, 10].map(function (m) { return m * pow; })
            .filter(function (s) { return s >= raw; })[0];
        step = Math.max(1, step);
        return { max: Math.ceil(max / step) * step, step: step };
    }

    // Αν ο χρήστης έχει ζητήσει λιγότερη κίνηση (ρύθμιση συστήματος), δεν κάνουμε animation
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var EASE = 'cubic-bezier(.22, .9, .3, 1)';

    function shorten(text, max) {
        return text.length > max ? text.slice(0, max - 1) + '…' : text;
    }

    function setup(el) {
        var type = el.getAttribute('data-chart');
        var allLabels = JSON.parse(el.getAttribute('data-labels') || '[]');
        var allValues = JSON.parse(el.getAttribute('data-values') || '[]');
        var unit = el.getAttribute('data-unit') || '';

        var tip = document.createElement('div');
        tip.className = 'chart-tooltip';
        tip.hidden = true;

        function showTip(x, y, label, value) {
            tip.innerHTML = '';
            var l = document.createElement('span');
            l.className = 'chart-tooltip-label';
            l.textContent = label;
            var v = document.createElement('strong');
            v.textContent = fmt(value) + (unit ? ' ' + unit : '');
            tip.appendChild(l);
            tip.appendChild(v);
            tip.style.left = x + 'px';
            tip.style.top = y + 'px';
            tip.hidden = false;
        }

        function hideTip() {
            tip.hidden = true;
        }

        // ---------- Animation ----------
        // Κάθε κίνηση φτιάχνεται "σε παύση" και ξεκινάει όταν το γράφημα φανεί στην οθόνη
        // (κατά το scroll). Στην αλλαγή μεγέθους δεν ξαναπαίζει, μόνο στην αλλαγή περιόδου.
        var animating = true;      // η πρώτη σχεδίαση έχει animation
        var seen = false;          // έχει φανεί ήδη στην οθόνη;
        var pending = [];

        function anim(node, frames, opts) {
            if (!animating || reduceMotion || !node.animate) {
                return;
            }
            opts.fill = 'backwards';
            opts.easing = opts.easing || EASE;
            var a = node.animate(frames, opts);
            if (!seen) {
                a.pause();          // περιμένει να φανεί το γράφημα
                pending.push(a);
            }
        }

        function draw(withAnimation) {
            animating = withAnimation === true;
            var range = Number(el.getAttribute('data-range')) || allValues.length;
            var labels = allLabels.slice(-range);
            var values = allValues.slice(-range);
            el.innerHTML = '';
            el.appendChild(tip);
            hideTip();
            if (type === 'doughnut') {
                drawDoughnut(labels, values);
            } else {
                drawCartesian(labels, values);
            }
        }

        // ---------- Γραμμή / στήλες (και τα μικρά "spark" στις κάρτες) ----------
        function drawCartesian(labels, values) {
            var spark = type.indexOf('spark') === 0;
            var isLine = type === 'line' || type === 'spark-line';
            var w = Math.max(el.clientWidth, 120);
            var h = spark ? 56 : 260;
            var pad = spark ? { t: 4, r: 0, b: 0, l: 0 } : { t: 12, r: 12, b: 30, l: 40 };
            var pw = w - pad.l - pad.r;
            var ph = h - pad.t - pad.b;
            var n = values.length;
            var scale = niceScale(Math.max.apply(null, values.concat([0])));

            var svg = svgEl('svg', { width: w, height: h, viewBox: '0 0 ' + w + ' ' + h, 'class': 'chart-svg', role: 'img' });
            var y = function (v) { return pad.t + ph - (v / scale.max) * ph; };

            if (!spark) {
                // Οριζόντιες γραμμές πλέγματος και τιμές του άξονα Y
                for (var t = 0; t <= scale.max; t += scale.step) {
                    svgEl('line', { x1: pad.l, x2: w - pad.r, y1: y(t), y2: y(t), 'class': 'chart-grid-line' }, svg);
                    var yl = svgEl('text', { x: pad.l - 8, y: y(t) + 4, 'text-anchor': 'end', 'class': 'chart-axis' }, svg);
                    yl.textContent = fmt(t);
                }
            }

            var points = [];
            var band = pw / Math.max(n, 1);
            for (var i = 0; i < n; i++) {
                var x = isLine
                    ? pad.l + (n > 1 ? i * pw / (n - 1) : pw / 2)
                    : pad.l + band * i + band / 2;
                points.push({ x: x, y: y(values[i]), label: labels[i], value: values[i] });
            }

            var marks = [];
            if (isLine) {
                // Ομαλή καμπύλη: σημεία ελέγχου στο μέσο κάθε διαστήματος (δεν "ξεφεύγει" κάτω από το 0)
                var d = points.map(function (p, k) {
                    if (!k) {
                        return 'M' + p.x.toFixed(1) + ' ' + p.y.toFixed(1);
                    }
                    var prev = points[k - 1];
                    var mx = ((prev.x + p.x) / 2).toFixed(1);
                    return 'C' + mx + ' ' + prev.y.toFixed(1) + ' ' + mx + ' ' + p.y.toFixed(1) + ' '
                        + p.x.toFixed(1) + ' ' + p.y.toFixed(1);
                }).join(' ');
                if (n) {
                    var base = pad.t + ph;
                    svgEl('path', { d: d + ' L' + points[n - 1].x + ' ' + base + ' L' + points[0].x + ' ' + base + ' Z', 'class': 'chart-area' }, svg);
                    svgEl('path', { d: d, 'class': 'chart-line' }, svg);
                }
            } else {
                var bw = Math.min(band * (spark ? .7 : .6), spark ? 18 : 48);
                points.forEach(function (p) {
                    var bh = Math.max(pad.t + ph - p.y, p.value > 0 ? 2 : 0);
                    marks.push(svgEl('rect', {
                        x: p.x - bw / 2, y: pad.t + ph - bh, width: bw, height: bh,
                        rx: Math.min(4, bw / 4), 'class': 'chart-bar'
                    }, svg));
                });
            }

            if (!spark) {
                // Ετικέτες στον άξονα X: όσες χωράνε χωρίς να πέφτουν η μία πάνω στην άλλη
                // (στις στήλες γράφεται κάθε ετικέτα, κομμένη με … αν δεν χωράει)
                var every = isLine ? Math.max(1, Math.ceil(n / Math.max(1, Math.floor(pw / 64)))) : 1;
                var maxChars = Math.max(4, Math.floor(band / 6.5));
                for (var j = 0; j < n; j += every) {
                    var xl = svgEl('text', { x: points[j].x, y: h - 8, 'text-anchor': 'middle', 'class': 'chart-axis' }, svg);
                    xl.textContent = isLine ? labels[j].slice(0, 5) : shorten(labels[j], maxChars);
                }
            }

            // Hover: κάθετη γραμμή, κουκκίδα και tooltip στο πιο κοντινό σημείο
            var guide = isLine ? svgEl('line', { y1: pad.t, y2: pad.t + ph, 'class': 'chart-guide', visibility: 'hidden' }, svg) : null;
            var dot = isLine ? svgEl('circle', { r: 4, 'class': 'chart-dot', visibility: 'hidden' }, svg) : null;

            svg.addEventListener('mousemove', function (ev) {
                if (!n) {
                    return;
                }
                var box = svg.getBoundingClientRect();
                var mx = ev.clientX - box.left;
                var idx = isLine
                    ? Math.round((mx - pad.l) / (n > 1 ? pw / (n - 1) : 1))
                    : Math.floor((mx - pad.l) / band);
                idx = Math.min(n - 1, Math.max(0, idx));
                var p = points[idx];
                if (isLine) {
                    guide.setAttribute('x1', p.x);
                    guide.setAttribute('x2', p.x);
                    guide.setAttribute('visibility', 'visible');
                    dot.setAttribute('cx', p.x);
                    dot.setAttribute('cy', p.y);
                    dot.setAttribute('visibility', 'visible');
                } else {
                    marks.forEach(function (m, k) { m.classList.toggle('is-active', k === idx); });
                }
                showTip(p.x, Math.min(p.y, pad.t + ph - 2), p.label, p.value);
            });
            svg.addEventListener('mouseleave', function () {
                if (isLine) {
                    guide.setAttribute('visibility', 'hidden');
                    dot.setAttribute('visibility', 'hidden');
                }
                marks.forEach(function (m) { m.classList.remove('is-active'); });
                hideTip();
            });

            el.insertBefore(svg, tip);

            // Η γραμμή "ζωγραφίζεται" από αριστερά προς τα δεξιά
            var line = svg.querySelector('.chart-line');
            if (line && animating && !reduceMotion) {
                var len = line.getTotalLength();
                line.style.strokeDasharray = len + ' ' + len;
                anim(line, [{ strokeDashoffset: len }, { strokeDashoffset: 0 }], { duration: spark ? 900 : 1200 });
            }
            // Οι στήλες "ψηλώνουν" από κάτω, μία μία
            marks.forEach(function (m, k) {
                anim(m, [{ transform: 'scaleY(0)' }, { transform: 'scaleY(1)' }],
                    { duration: 600, delay: Math.min(k * 45, 500) });
            });
        }

        // ---------- Ντόνατ με υπόμνημα ----------
        function drawDoughnut(labels, values) {
            var total = values.reduce(function (a, b) { return a + b; }, 0);
            var wrap = document.createElement('div');
            wrap.className = 'chart-doughnut';
            var size = 200;
            var r = 70;
            var c = 2 * Math.PI * r;
            var svg = svgEl('svg', { viewBox: '0 0 ' + size + ' ' + size, 'class': 'chart-svg chart-donut-svg', role: 'img' });
            var g = svgEl('g', { transform: 'rotate(-90 100 100)' }, svg);
            svgEl('circle', { cx: 100, cy: 100, r: r, 'class': 'chart-donut-track' }, g);

            var offset = 0;
            var segs = [];
            values.forEach(function (v, i) {
                if (!total || !v) {
                    segs.push(null);
                    return;
                }
                var len = v / total * c;
                var gap = values.filter(Boolean).length > 1 ? 3 : 0;
                var seg = svgEl('circle', {
                    cx: 100, cy: 100, r: r,
                    'class': 'chart-donut-seg chart-c' + (i % 8 + 1),
                    'stroke-dasharray': Math.max(len - gap, 1) + ' ' + c,
                    'stroke-dashoffset': -offset
                }, g);
                offset += len;
                segs.push(seg);
                // Σημείο για το tooltip: το μέσο του τόξου
                var mid = (offset - len / 2) / c * 2 * Math.PI - Math.PI / 2;
                seg.addEventListener('mousemove', function () {
                    var box = svg.getBoundingClientRect();
                    var hostBox = el.getBoundingClientRect();
                    var k = box.width / size;
                    showTip(box.left - hostBox.left + (100 + r * Math.cos(mid)) * k,
                            box.top - hostBox.top + (100 + r * Math.sin(mid)) * k - 14, labels[i], v);
                    seg.classList.add('is-active');
                });
                seg.addEventListener('mouseleave', function () {
                    seg.classList.remove('is-active');
                    hideTip();
                });
            });

            var totalText = svgEl('text', { x: 100, y: 98, 'text-anchor': 'middle', 'class': 'chart-donut-total' }, svg);
            totalText.textContent = fmt(total);

            // Τα κομμάτια γεμίζουν το ένα μετά το άλλο, σαν ρολόι
            var SWEEP = 900;
            var start = 0;
            segs.forEach(function (seg, i) {
                if (!seg) {
                    return;
                }
                var part = values[i] / total;
                var finalDash = seg.getAttribute('stroke-dasharray');
                anim(seg, [{ strokeDasharray: '0 ' + c }, { strokeDasharray: finalDash.replace(' ', 'px ') + 'px' }],
                    { duration: Math.max(part * SWEEP, 120), delay: start * SWEEP, easing: 'ease-out' });
                start += part;
            });
            var unitText = svgEl('text', { x: 100, y: 120, 'text-anchor': 'middle', 'class': 'chart-axis' }, svg);
            unitText.textContent = unit;

            var legend = document.createElement('ul');
            legend.className = 'chart-legend';
            labels.forEach(function (label, i) {
                var li = document.createElement('li');
                li.innerHTML = '<span class="chart-swatch chart-c' + (i % 8 + 1) + '"></span>';
                var name = document.createElement('span');
                name.textContent = label;
                var val = document.createElement('strong');
                val.textContent = fmt(values[i]);
                li.appendChild(name);
                li.appendChild(val);
                li.addEventListener('mouseenter', function () { if (segs[i]) { segs[i].classList.add('is-active'); } });
                li.addEventListener('mouseleave', function () { if (segs[i]) { segs[i].classList.remove('is-active'); } });
                legend.appendChild(li);
            });

            wrap.appendChild(svg);
            wrap.appendChild(legend);
            el.insertBefore(wrap, tip);

            Array.prototype.forEach.call(legend.children, function (li, k) {
                anim(li, [{ opacity: 0, transform: 'translateX(-6px)' }, { opacity: 1, transform: 'none' }],
                    { duration: 400, delay: 300 + k * 60 });
            });
        }

        draw(true);

        // Το animation ξεκινάει όταν το γράφημα μπει στην οθόνη (scroll)
        function play() {
            seen = true;
            pending.forEach(function (a) { a.play(); });
            pending = [];
        }
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                if (entries[0].isIntersecting) {
                    io.disconnect();
                    play();
                }
            }, { threshold: 0.25 });
            io.observe(el);
        } else {
            play();
        }

        // Ξανασχεδίαση όταν αλλάζει το πλάτος (π.χ. κλείσιμο μενού, αλλαγή παραθύρου)
        if (type !== 'doughnut' && 'ResizeObserver' in window) {
            var lastWidth = el.clientWidth;
            new ResizeObserver(function () {
                if (el.clientWidth !== lastWidth) {
                    lastWidth = el.clientWidth;
                    draw();
                }
            }).observe(el);
        }

        return draw;
    }

    var redraw = {};
    document.querySelectorAll('.chart[data-chart]').forEach(function (el, i) {
        redraw[el.id || 'chart-' + i] = setup(el);
    });

    // Επιλογή περιόδου (7 / 30 / 90 ημέρες) πάνω δεξιά στην κάρτα
    document.querySelectorAll('select.chart-range').forEach(function (select) {
        select.addEventListener('change', function () {
            var target = document.getElementById(select.getAttribute('data-for'));
            if (target && redraw[target.id]) {
                target.setAttribute('data-range', select.value);
                redraw[target.id](true);   // με animation
            }
        });
    });
})();
