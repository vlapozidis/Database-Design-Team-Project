// =====================================================================
// kb.js: Βάση γνώσεων
//   1. Αναζήτηση: κρύβει ό,τι δεν ταιριάζει, ανοίγει τις απαντήσεις που ταιριάζουν
//      και επισημαίνει (<mark>) τις λέξεις. Αγνοεί πεζά / κεφαλαία και τόνους.
//   2. Συντομεύσεις: "/" για αναζήτηση, Esc για καθάρισμα.
//   3. Περιεχόμενα: φωτίζεται το θέμα που φαίνεται στην οθόνη.
//   4. Κουμπιά "Άνοιγμα όλων" / "Κλείσιμο όλων".
// =====================================================================

(function () {
    var input = document.querySelector('.kb-search');
    if (!input) {
        return;
    }
    var page = document.querySelector('.content');
    var topics = Array.prototype.slice.call(document.querySelectorAll('.kb-topic'));
    var items = Array.prototype.slice.call(document.querySelectorAll('.kb-item'));
    var empty = document.querySelector('.kb-empty');
    var result = document.querySelector('.kb-result');

    // "φάκελος" -> "φακελος": πεζά και χωρίς τόνους, ώστε να ταιριάζουν όλες οι γραφές
    function normalize(text) {
        return text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }

    // Κρατάμε το αρχικό HTML κάθε ερώτησης, για να σβήνουμε την επισήμανση στην επόμενη αναζήτηση
    items.forEach(function (item) {
        item.dataset.html = item.innerHTML;
        item.dataset.text = normalize(item.textContent + ' ' + item.closest('.kb-topic').querySelector('h2').textContent);
    });

    // Επισήμανση: σε κάθε κομμάτι κειμένου τυλίγουμε με <mark> τα σημεία που ταιριάζουν
    function highlight(root, words) {
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
        var nodes = [];
        while (walker.nextNode()) {
            nodes.push(walker.currentNode);
        }
        nodes.forEach(function (node) {
            var text = node.nodeValue;
            // Κανονικοποίηση χαρακτήρα προς χαρακτήρα, ώστε οι θέσεις να αντιστοιχούν στο αρχικό κείμενο
            var norm = '';
            for (var i = 0; i < text.length; i++) {
                norm += normalize(text[i]).charAt(0) || text[i];
            }
            var hits = [];
            words.forEach(function (w) {
                var from = 0;
                var at;
                while ((at = norm.indexOf(w, from)) !== -1) {
                    hits.push([at, at + w.length]);
                    from = at + w.length;
                }
            });
            if (!hits.length) {
                return;
            }
            hits.sort(function (a, b) { return a[0] - b[0]; });
            var frag = document.createDocumentFragment();
            var pos = 0;
            hits.forEach(function (h) {
                if (h[0] < pos) {
                    return;                       // επικάλυψη με προηγούμενη λέξη
                }
                frag.appendChild(document.createTextNode(text.slice(pos, h[0])));
                var mark = document.createElement('mark');
                mark.textContent = text.slice(h[0], h[1]);
                frag.appendChild(mark);
                pos = h[1];
            });
            frag.appendChild(document.createTextNode(text.slice(pos)));
            node.parentNode.replaceChild(frag, node);
        });
    }

    function search() {
        var query = input.value.trim();
        var words = normalize(query).split(/\s+/).filter(Boolean);
        var found = 0;
        page.classList.toggle('kb-searching', words.length > 0);

        items.forEach(function (item) {
            var wasOpen = item.open;
            item.innerHTML = item.dataset.html;
            var match = words.every(function (w) { return item.dataset.text.indexOf(w) !== -1; });
            item.hidden = !match;
            if (words.length) {
                item.open = match;
                if (match) {
                    highlight(item, words);
                }
            } else {
                item.open = wasOpen;
            }
            if (match) {
                found++;
            }
        });

        topics.forEach(function (topic) {
            var visible = topic.querySelectorAll('.kb-item:not([hidden])').length;
            topic.hidden = visible === 0;
            var count = document.querySelector('[data-count-for="' + topic.id + '"]');
            if (count) {
                count.textContent = visible;
                count.parentNode.classList.toggle('is-empty', visible === 0);
            }
        });

        empty.hidden = found > 0;
        result.textContent = words.length
            ? (found === 1 ? 'Βρέθηκε 1 απάντηση' : 'Βρέθηκαν ' + found + ' απαντήσεις') + ' για «' + query + '»'
            : '';
    }

    input.addEventListener('input', search);

    // "/" από οπουδήποτε: πάει στην αναζήτηση. Esc: καθαρίζει.
    document.addEventListener('keydown', function (ev) {
        var tag = (ev.target.tagName || '').toLowerCase();
        if (ev.key === '/' && tag !== 'input' && tag !== 'textarea' && tag !== 'select') {
            ev.preventDefault();
            input.focus();
            input.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
    input.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && input.value) {
            ev.stopPropagation();
            input.value = '';
            search();
        }
    });

    // Προτάσεις όταν δεν βρεθεί τίποτα
    document.querySelectorAll('.kb-suggest').forEach(function (btn) {
        btn.addEventListener('click', function () {
            input.value = btn.textContent;
            search();
            input.focus();
        });
    });

    // Άνοιγμα / κλείσιμο όλων
    document.querySelectorAll('[data-kb]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var open = btn.getAttribute('data-kb') === 'open';
            items.forEach(function (item) {
                if (!item.hidden) {
                    item.open = open;
                }
            });
        });
    });

    // Περιεχόμενα: φωτίζεται το θέμα που βρίσκεται στο πάνω μέρος της οθόνης
    var links = {};
    document.querySelectorAll('[data-toc]').forEach(function (a) {
        links[a.getAttribute('data-toc')] = a;
    });
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    Object.keys(links).forEach(function (id) {
                        links[id].classList.toggle('is-active', id === entry.target.id);
                    });
                }
            });
        }, { rootMargin: '-20% 0px -70% 0px' });
        topics.forEach(function (topic) { io.observe(topic); });
    }

    // Κλικ σε θέμα (κάρτα ή περιεχόμενα): ανοίγει η πρώτη ερώτησή του
    function openFirst(id) {
        var topic = document.getElementById(id);
        var first = topic ? topic.querySelector('.kb-item:not([hidden])') : null;
        if (first) {
            first.open = true;
        }
    }
    window.addEventListener('hashchange', function () { openFirst(location.hash.slice(1)); });
    if (location.hash) {
        openFirst(location.hash.slice(1));
    }
})();
