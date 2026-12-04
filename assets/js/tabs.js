// =====================================================================
// tabs.js: χωρίζει κάθε σελίδα σε δύο καρτέλες (tabs)
//   - "Λίστα":       η κάρτα με τον πίνακα (αναζήτηση, διαγραφή)
//   - "Νέα εγγραφή": η κάρτα με τη φόρμα εισαγωγής
// Η κάρτα εισαγωγής αναγνωρίζεται από το κρυφό πεδίο action=insert,
// άρα δεν χρειάζεται αλλαγή σε καμία σελίδα. Χωρίς JavaScript
// εμφανίζονται απλώς και οι δύο κάρτες όπως πριν.
// =====================================================================

(function () {
    var content = document.querySelector('main.content');
    if (!content) {
        return;
    }

    // Βρίσκουμε τις δύο κάρτες της σελίδας
    var cards = content.querySelectorAll(':scope > section.card');
    var createCard = null;
    var listCard = null;
    var editing = false;   // η φόρμα είναι σε λειτουργία επεξεργασίας (action=update)
    for (var i = 0; i < cards.length; i++) {
        if (cards[i].querySelector('input[name="action"][value="update"]')) {
            createCard = cards[i];
            editing = true;
        } else if (cards[i].querySelector('input[name="action"][value="insert"]')) {
            createCard = cards[i];
        } else if (listCard === null) {
            listCard = cards[i];
        }
    }
    if (!createCard || !listCard) {
        return;   // π.χ. η αρχική σελίδα: δεν έχει φόρμα εισαγωγής
    }

    // Τίτλος καρτέλας = ο τίτλος h2 της κάρτας (π.χ. "Ασθενείς (14)", "Νέος ασθενής")
    function title(card, fallback) {
        var h2 = card.querySelector('h2');
        return h2 ? h2.textContent.trim() : fallback;
    }

    // Σύνδεσμοι της σελίδας στο πλευρικό μενού: "λίστα" και "+ προσθήκη"
    var page = location.pathname.split('/').pop();
    var navList = document.querySelector('.sidebar a[href="' + page + '"]');
    var navAdd = document.querySelector('.sidebar a[href="' + page + '#new"]');

    // Γραμμή: αριστερά οι καρτέλες (λίστα, και επεξεργασία όταν υπάρχει),
    // δεξιά το κουμπί δημιουργίας, όπως στο Filament
    var row = document.createElement('div');
    row.className = 'tabs-row';
    var bar = document.createElement('div');
    bar.className = 'tabs';
    bar.setAttribute('role', 'tablist');
    row.appendChild(bar);

    var panels = { list: listCard, create: createCard };
    var buttons = {};

    function makeTab(name, label) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'tab';
        btn.id = 'tab-' + name;
        btn.textContent = label;
        btn.setAttribute('role', 'tab');
        btn.setAttribute('aria-controls', 'panel-' + name);
        btn.onclick = function () {
            show(name);
        };
        panels[name].id = 'panel-' + name;
        panels[name].setAttribute('role', 'tabpanel');
        panels[name].setAttribute('aria-labelledby', 'tab-' + name);
        buttons[name] = btn;
        bar.appendChild(btn);
    }

    makeTab('list', title(listCard, 'Λίστα'));
    if (editing) {
        makeTab('create', '✎ ' + title(createCard, 'Επεξεργασία'));
    }

    // Κουμπί "Νέος ..." δεξιά. Το κείμενο έρχεται από τον τίτλο της φόρμας
    // ή (σε επεξεργασία) από το "+ Νέος ..." του μενού.
    var addLabel = editing
        ? (navAdd ? navAdd.textContent.replace(/^\+\s*/, '').trim() : 'Νέα εγγραφή')
        : title(createCard, 'Νέα εγγραφή');
    var addBtn;
    if (editing) {
        // Σε επεξεργασία: φεύγουμε από τη φόρμα επεξεργασίας προς κενή φόρμα
        addBtn = document.createElement('a');
        addBtn.href = page + '#new';
    } else {
        addBtn = document.createElement('button');
        addBtn.type = 'button';
        addBtn.setAttribute('aria-controls', 'panel-create');
        addBtn.onclick = function () {
            show('create');
            history.replaceState(null, '', '#new');   // το #new κρατάει τη φόρμα ανοιχτή μετά από ανανέωση
        };
        panels.create.id = 'panel-create';
        buttons.create = addBtn;
        buttons.list.addEventListener('click', function () {
            history.replaceState(null, '', location.pathname + location.search);
        });
    }
    addBtn.className = 'btn btn-create';
    addBtn.textContent = addLabel;
    row.appendChild(addBtn);

    // Η γραμμή μπαίνει πριν από την πρώτη κάρτα (κάτω από τον τίτλο και το μήνυμα)
    content.insertBefore(row, cards[0]);

    function show(name) {
        ['list', 'create'].forEach(function (n) {
            var active = n === name;
            panels[n].hidden = !active;
            if (buttons[n].getAttribute('role') === 'tab') {
                buttons[n].setAttribute('aria-selected', active ? 'true' : 'false');
            } else {
                buttons[n].setAttribute('aria-pressed', active ? 'true' : 'false');
            }
            buttons[n].classList.toggle('active', active);
        });
        // Φωτίζεται στο μενού ο σύνδεσμος που αντιστοιχεί στην ανοιχτή καρτέλα
        if (navList && navAdd) {
            var addActive = name === 'create' && !editing;
            if (addActive) {
                navAdd.setAttribute('aria-current', 'page');
                navList.removeAttribute('aria-current');
            } else {
                navAdd.removeAttribute('aria-current');
                navList.setAttribute('aria-current', 'page');
            }
        }
    }

    // Κλικ στο "+ Νέος ..." του μενού ενώ είμαστε ήδη στη σελίδα: αλλάζει μόνο το #
    window.addEventListener('hashchange', function () {
        show(location.hash === '#new' ? 'create' : 'list');
    });

    // Όταν στέλνεται η φόρμα εισαγωγής, το θυμόμαστε για μετά το redirect
    // (μπορεί να μην υπάρχει φόρμα, π.χ. όταν όλοι οι ασθενείς έχουν ήδη φάκελο)
    var form = createCard.querySelector('form');
    var key = 'tabs-insert:' + location.pathname;
    if (form) {
        form.addEventListener('submit', function () {
            sessionStorage.setItem(key, '1');
        });
    }

    // Ποια καρτέλα ανοίγει:
    //  - μετά από εισαγωγή: σφάλμα -> μένουμε στη φόρμα, επιτυχία -> λίστα
    //  - αλλιώς: #new στο URL -> φόρμα, διαφορετικά λίστα
    //  - σε επεξεργασία (?edit=...): πάντα η φόρμα
    var start = (location.hash === '#new' || editing) ? 'create' : 'list';
    if (sessionStorage.getItem(key)) {
        sessionStorage.removeItem(key);
        start = content.querySelector('.flash-error') ? 'create' : 'list';
    }
    show(start);
})();
