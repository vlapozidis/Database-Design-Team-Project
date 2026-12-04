// =====================================================================
// tables.js: πίνακες σε στυλ "Filament" (ταξινόμηση, σελίδες, κενό αποτέλεσμα)
// Εφαρμόζεται αυτόματα σε κάθε <table class="table">, χωρίς αλλαγές στις σελίδες.
//   1. Κλικ σε επικεφαλίδα: ταξινόμηση ▲ / ▼ (αριθμοί, ημερομηνίες dd/mm/yyyy, κείμενο)
//   2. Σελίδες: "Εμφάνιση 1 έως 10 από 14", γραμμές ανά σελίδα, ‹ ›
//   3. Συνεργάζεται με την αναζήτηση του main.js: εκείνη κρύβει γραμμές
//      με style.display = 'none', εμείς κρύβουμε όσες είναι εκτός σελίδας με hidden.
// =====================================================================

(function () {
    var PAGE_SIZES = [10, 25, 50, 0];   // 0 = όλες

    // Τιμή κελιού για σύγκριση: αριθμός, ημερομηνία ή κείμενο
    function sortValue(cell) {
        // Κελί με data-sort (π.χ. ετικέτα "15 · χαμηλό"): ταξινομείται με αυτόν τον αριθμό
        if (cell.hasAttribute('data-sort')) {
            return { type: 'num', v: Number(cell.getAttribute('data-sort')) };
        }
        var text = cell.textContent.trim();
        var date = text.match(/^(\d{2})\/(\d{2})\/(\d{4})(?:\s+(\d{2}):(\d{2}))?/);
        if (date) {
            return { type: 'num', v: Number(date[3] + date[2] + date[1] + (date[4] || '00') + (date[5] || '00')) };
        }
        // Αριθμός, προαιρετικά με μονάδα: 101, -1, 2400.00, 120,50 τ.μ., 2,50 €, 15%
        var m = text.match(/^(-?[\d.,]+)\s*(τ\.μ\.|€|%)?$/);
        if (m && /\d/.test(m[1])) {
            var num = m[1];
            if (num.indexOf(',') !== -1) {          // ελληνική μορφή: 1.234,56
                num = num.replace(/\./g, '').replace(',', '.');
            }
            var n = parseFloat(num);
            if (!isNaN(n)) {
                return { type: 'num', v: n };
            }
        }
        return { type: 'text', v: text.toLowerCase() };
    }

    function compare(a, b) {
        if (a.type === 'num' && b.type === 'num') {
            return a.v - b.v;
        }
        return String(a.v).localeCompare(String(b.v), 'el');
    }

    document.querySelectorAll('table.table').forEach(function (table) {
        var tbody = table.tBodies[0];
        if (!tbody) {
            return;
        }
        var rows = Array.prototype.slice.call(tbody.rows);

        // Τα κουμπιά γραμμής φαίνονται ως εικονίδια: το κείμενό τους γίνεται tooltip
        tbody.querySelectorAll('.row-actions .btn').forEach(function (btn) {
            btn.title = btn.textContent.trim();
        });
        var headers = table.tHead ? table.tHead.rows[0].cells : [];
        var colCount = headers.length;
        var state = { page: 1, size: 10, sortCol: -1, dir: 1 };

        // ---------- 1. Ταξινόμηση ----------
        Array.prototype.forEach.call(headers, function (th, index) {
            // Η στήλη "Ενέργειες" (κουμπιά) δεν ταξινομείται
            if (index === colCount - 1 && tbody.querySelector('td:last-child form, td:last-child .btn')) {
                th.classList.add('col-actions');
                return;
            }
            th.classList.add('sortable');
            th.setAttribute('aria-sort', 'none');
            th.tabIndex = 0;
            var sortBy = function () {
                state.dir = state.sortCol === index ? -state.dir : 1;
                state.sortCol = index;
                Array.prototype.forEach.call(headers, function (h) {
                    if (h.classList.contains('sortable')) {
                        h.setAttribute('aria-sort', 'none');
                    }
                });
                th.setAttribute('aria-sort', state.dir === 1 ? 'ascending' : 'descending');
                rows.sort(function (r1, r2) {
                    return state.dir * compare(sortValue(r1.cells[index]), sortValue(r2.cells[index]));
                });
                rows.forEach(function (r) { tbody.appendChild(r); });
                state.page = 1;
                render();
            };
            th.addEventListener('click', sortBy);
            th.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter' || ev.key === ' ') {
                    ev.preventDefault();
                    sortBy();
                }
            });
        });

        // ---------- 2. Υποσέλιδο με σελίδες ----------
        var wrap = table.closest('.table-wrap') || table;
        var footer = document.createElement('div');
        footer.className = 'table-footer';
        footer.innerHTML =
            '<span class="table-info" aria-live="polite"></span>' +
            '<label class="table-size">Ανά σελίδα <select></select></label>' +
            '<span class="table-pager">' +
            '<button type="button" class="pager-btn" data-go="-1" aria-label="Προηγούμενη σελίδα">‹</button>' +
            '<span class="pager-pages"></span>' +
            '<button type="button" class="pager-btn" data-go="1" aria-label="Επόμενη σελίδα">›</button>' +
            '</span>';
        wrap.after(footer);

        var info = footer.querySelector('.table-info');
        var sizeSelect = footer.querySelector('select');
        var pages = footer.querySelector('.pager-pages');
        PAGE_SIZES.forEach(function (size) {
            var opt = document.createElement('option');
            opt.value = size;
            opt.textContent = size === 0 ? 'Όλες' : size;
            sizeSelect.appendChild(opt);
        });
        sizeSelect.addEventListener('change', function () {
            state.size = Number(sizeSelect.value);
            state.page = 1;
            render();
        });
        footer.querySelectorAll('[data-go]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                state.page += Number(btn.getAttribute('data-go'));
                render();
            });
        });

        // Γραμμή "κανένα αποτέλεσμα" για την αναζήτηση
        var emptyRow = document.createElement('tr');
        emptyRow.className = 'table-empty';
        emptyRow.innerHTML = '<td colspan="' + colCount + '">Δεν βρέθηκαν αποτελέσματα για την αναζήτηση.</td>';
        emptyRow.hidden = true;
        tbody.appendChild(emptyRow);

        function render() {
            // Γραμμές που πέρασαν την αναζήτηση του main.js
            var visible = rows.filter(function (r) { return r.style.display !== 'none'; });
            var total = visible.length;
            var size = state.size || total || 1;
            var pageCount = Math.max(1, Math.ceil(total / size));
            state.page = Math.min(Math.max(1, state.page), pageCount);
            var start = (state.page - 1) * size;

            rows.forEach(function (r) { r.hidden = true; });
            visible.slice(start, start + size).forEach(function (r) { r.hidden = false; });
            tbody.appendChild(emptyRow);
            emptyRow.hidden = total !== 0;

            info.textContent = total === 0
                ? 'Κανένα αποτέλεσμα'
                : 'Εμφάνιση ' + (start + 1) + ' έως ' + Math.min(start + size, total) + ' από ' + total;

            // Αριθμοί σελίδων (μόνο αν υπάρχουν πολλές σελίδες)
            pages.innerHTML = '';
            for (var p = 1; p <= pageCount && pageCount > 1; p++) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'pager-btn' + (p === state.page ? ' active' : '');
                b.textContent = p;
                b.setAttribute('aria-label', 'Σελίδα ' + p);
                if (p === state.page) {
                    b.setAttribute('aria-current', 'page');
                }
                (function (n) {
                    b.addEventListener('click', function () {
                        state.page = n;
                        render();
                    });
                })(p);
                pages.appendChild(b);
            }
            footer.querySelector('[data-go="-1"]').disabled = state.page <= 1;
            footer.querySelector('[data-go="1"]').disabled = state.page >= pageCount;
            footer.querySelector('.table-pager').hidden = pageCount <= 1;
        }

        // ---------- 3. Αναζήτηση (main.js) ----------
        // Το main.js φιλτράρει πρώτο (φορτώνεται νωρίτερα), μετά ξαναχωρίζουμε σε σελίδες
        var filter = document.querySelector('input.table-filter[data-target="' + table.id + '"]');
        if (filter) {
            filter.addEventListener('input', function () {
                state.page = 1;
                render();
            });
        }

        render();
    });
})();
