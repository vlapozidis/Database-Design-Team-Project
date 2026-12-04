// =====================================================================
// nav.js: πλευρικό μενού
//   1. Κουμπί ‹ / › που κλείνει και ανοίγει όλο το μενού
//   2. Διακόπτης ☀ / ☾ (πάνω δεξιά) για φωτεινό ή σκούρο θέμα
//   3. Κάθε ομάδα (details) θυμάται αν ήταν ανοιχτή ή κλειστή
// Οι επιλογές αποθηκεύονται στο localStorage, ώστε να ισχύουν σε όλες τις σελίδες.
// =====================================================================

(function () {
    var mobileQuery = window.matchMedia('(max-width: 800px)');
    function isMobile() {
        return mobileQuery.matches;
    }

    // ---------- Κινητό: το μενού ανοίγει σαν συρτάρι με το ☰ ----------
    var menuBtn = document.querySelector('.menu-btn');
    var backdrop = document.querySelector('.nav-backdrop');
    function setDrawer(open) {
        document.body.classList.toggle('nav-open', open);
        if (menuBtn) {
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }
    if (menuBtn) {
        menuBtn.addEventListener('click', function () {
            setDrawer(true);
            var first = document.querySelector('.sidebar a');
            if (first) {
                first.focus();
            }
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () { setDrawer(false); });
    }
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && document.body.classList.contains('nav-open')) {
            setDrawer(false);
            if (menuBtn) {
                menuBtn.focus();
            }
        }
    });
    // Κλικ σε σύνδεσμο του μενού (π.χ. "+ Νέος ..." στην ίδια σελίδα): το συρτάρι κλείνει
    document.querySelectorAll('.sidebar a').forEach(function (link) {
        link.addEventListener('click', function () { setDrawer(false); });
    });
    // Αν το παράθυρο μεγαλώσει, το συρτάρι δεν μένει ανοιχτό
    mobileQuery.addEventListener('change', function () { setDrawer(false); });

    // ---------- Παράθυρο επιβεβαίωσης διαγραφής (αντί για το confirm() του browser) ----------
    // Το main.js βάζει confirm() σε κάθε form.delete-form. Εδώ το αντικαθιστούμε με <dialog>.
    var deleteForms = document.querySelectorAll('form.delete-form');
    if (deleteForms.length && typeof HTMLDialogElement === 'function') {
        var dialog = document.createElement('dialog');
        dialog.className = 'confirm-dialog';
        dialog.setAttribute('aria-labelledby', 'confirm-title');
        dialog.innerHTML =
            '<div class="confirm-icon" aria-hidden="true"></div>' +
            '<h2 id="confirm-title">Διαγραφή</h2>' +
            '<p class="confirm-text"></p>' +
            '<div class="confirm-actions">' +
            '<button type="button" class="btn btn-secondary" data-answer="no">Ακύρωση</button>' +
            '<button type="button" class="btn btn-danger" data-answer="yes">Διαγραφή</button>' +
            '</div>';
        document.body.appendChild(dialog);
        var pending = null;   // η φόρμα που περιμένει απάντηση

        dialog.querySelector('[data-answer="no"]').addEventListener('click', function () {
            dialog.close();
        });
        dialog.querySelector('[data-answer="yes"]').addEventListener('click', function () {
            var form = pending;
            dialog.close();
            if (form) {
                form.submit();   // το submit() δεν ξανακαλεί το onsubmit
            }
        });
        // Κλικ στη σκίαση γύρω από το παράθυρο = ακύρωση
        dialog.addEventListener('click', function (ev) {
            if (ev.target === dialog) {
                dialog.close();
            }
        });
        dialog.addEventListener('close', function () {
            if (pending) {
                var btn = pending.querySelector('button[type="submit"]');
                pending = null;
                if (btn) {
                    btn.focus();
                }
            }
        });

        deleteForms.forEach(function (form) {
            form.onsubmit = function () {
                pending = form;
                dialog.querySelector('.confirm-text').textContent =
                    form.getAttribute('data-confirm') || 'Η εγγραφή θα διαγραφεί οριστικά. Σίγουρα;';
                dialog.showModal();
                dialog.querySelector('[data-answer="no"]').focus();   // ασφαλής προεπιλογή
                return false;
            };
        });
    }
    // ---------- 1. Κλείσιμο / άνοιγμα όλου του μενού ----------
    var toggle = document.querySelector('.sidebar-toggle');
    if (toggle) {
        var update = function () {
            var collapsed = document.body.classList.contains('sidebar-collapsed');
            toggle.textContent = collapsed ? '›' : '‹';
            toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        };
        toggle.addEventListener('click', function () {
            var collapsed = document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebar', collapsed ? 'collapsed' : 'open');
            update();
        });
        update();
    }

    // ---------- 2. Φωτεινό / σκούρο θέμα ----------
    // Διακόπτης (role="switch") πάνω δεξιά: aria-checked = true όταν είναι σκούρο
    var themeBtn = document.querySelector('.theme-switch');
    if (themeBtn) {
        var root = document.documentElement;
        themeBtn.setAttribute('aria-checked', root.getAttribute('data-theme') === 'dark' ? 'true' : 'false');
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

        var applyTheme = function (dark) {
            if (dark) {
                root.setAttribute('data-theme', 'dark');
            } else {
                root.removeAttribute('data-theme');
            }
            themeBtn.setAttribute('aria-checked', dark ? 'true' : 'false');
            localStorage.setItem('theme', dark ? 'dark' : 'light');
        };

        themeBtn.addEventListener('click', function () {
            var dark = root.getAttribute('data-theme') !== 'dark';

            if (reduceMotion.matches) {
                applyTheme(dark);
                return;
            }

            // Chrome / Edge: το νέο θέμα απλώνεται σε κύκλο από τον διακόπτη προς όλη την οθόνη
            if (document.startViewTransition) {
                var box = themeBtn.getBoundingClientRect();
                var x = box.left + box.width / 2;
                var y = box.top + box.height / 2;
                var radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
                var transition = document.startViewTransition(function () { applyTheme(dark); });
                transition.ready.then(function () {
                    root.animate(
                        { clipPath: ['circle(0px at ' + x + 'px ' + y + 'px)',
                                     'circle(' + radius + 'px at ' + x + 'px ' + y + 'px)'] },
                        { duration: 650, easing: 'cubic-bezier(.22, .9, .3, 1)', pseudoElement: '::view-transition-new(root)' }
                    );
                });
                return;
            }

            // Άλλοι browsers: τα χρώματα αλλάζουν απαλά
            root.classList.add('theme-fade');
            applyTheme(dark);
            setTimeout(function () { root.classList.remove('theme-fade'); }, 450);
        });
    }

    // ---------- Μηνύματα: κουμπί ✕, και το μήνυμα επιτυχίας χάνεται μόνο του ----------
    document.querySelectorAll('.flash-success, .flash-error').forEach(function (msg) {
        var close = function () {
            msg.classList.add('flash-hide');                 // σβήνει σιγά σιγά (CSS)
            setTimeout(function () { msg.remove(); }, 400);
        };
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'flash-close';
        btn.setAttribute('aria-label', 'Κλείσιμο μηνύματος');
        btn.textContent = '✕';
        btn.addEventListener('click', close);
        msg.appendChild(btn);
        // Τα σφάλματα μένουν μέχρι να τα κλείσει ο χρήστης, για να προλάβει να τα διαβάσει
        if (msg.classList.contains('flash-success')) {
            setTimeout(close, 4000);
        }
    });

    // ---------- Παράθυρο φίλτρων: κλείνει με κλικ έξω από αυτό ή με Esc ----------
    var menus = document.querySelectorAll('details.filter-menu');
    if (menus.length) {
        document.addEventListener('click', function (ev) {
            menus.forEach(function (menu) {
                if (menu.open && !menu.contains(ev.target)) {
                    menu.open = false;
                }
            });
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                menus.forEach(function (menu) {
                    if (menu.open) {
                        menu.open = false;
                        menu.querySelector('summary').focus();
                    }
                });
            }
        });
    }

    // ---------- 3. Ομάδες που ανοίγουν / κλείνουν ----------
    var groups = document.querySelectorAll('details.nav-group');
    for (var i = 0; i < groups.length; i++) {
        (function (group) {
            // Στο κλειστό μενού, κλικ σε εικονίδιο ομάδας ανοίγει ξανά το μενού
            group.querySelector('summary').addEventListener('click', function (ev) {
                if (document.body.classList.contains('sidebar-collapsed') && !isMobile()) {
                    ev.preventDefault();
                    document.body.classList.remove('sidebar-collapsed');
                    localStorage.setItem('sidebar', 'open');
                    group.open = true;
                    if (toggle) {
                        toggle.textContent = '‹';
                        toggle.setAttribute('aria-expanded', 'true');
                    }
                }
            });
            var key = 'nav-group:' + group.getAttribute('data-group');
            // Η ομάδα της τρέχουσας σελίδας μένει πάντα ανοιχτή
            var hasCurrent = group.querySelector('[aria-current="page"]') !== null;
            if (!hasCurrent && localStorage.getItem(key) === 'closed') {
                group.open = false;
            }
            group.addEventListener('toggle', function () {
                localStorage.setItem(key, group.open ? 'open' : 'closed');
            });
        })(groups[i]);
    }
})();
