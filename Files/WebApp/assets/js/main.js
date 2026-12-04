// main.js (Melos 3): 1) epivevaiosi diagrafis  2) anazitisi se pinaka
// O server (PHP) elegxei ksana ola. H JavaScript einai mono gia eykolia.

// ---------- 1. Epivevaiosi diagrafis ----------
var formes = document.querySelectorAll('form.delete-form');   // oles oi formes diagrafis tis selidas

for (var i = 0; i < formes.length; i++) {                     // gia kathe forma
    formes[i].onsubmit = function () {                        // trexei otan pataei to koumpi Diagrafi
        var minima = this.getAttribute('data-confirm');       // this = h forma pou pathike
        if (minima === null) {                                // den exei eidiko minima
            minima = 'Σίγουρα διαγραφή;';
        }
        return confirm(minima);                               // false (Akyro) = h forma den stelnetai
    };
}

// ---------- 2. Anazitisi se pinaka ----------
var pedia = document.querySelectorAll('input.table-filter');  // ta pedia anazitisis

for (var j = 0; j < pedia.length; j++) {                      // gia kathe pedio
    pedia[j].oninput = function () {                          // trexei kathe fora pou grafei o xrhsths
        var pinakas = document.getElementById(this.getAttribute('data-target'));   // o pinakas tou pediou
        if (pinakas === null) {
            return;                                           // den vrethike pinakas: stamatame
        }
        var leksi = this.value.toLowerCase().trim();          // to keimeno pou egrapse, se pezous
        var grammes = pinakas.querySelectorAll('tbody tr');   // oi grammes tou pinaka (xwris epikefalides)

        for (var k = 0; k < grammes.length; k++) {            // gia kathe gramma
            var keimeno = grammes[k].textContent.toLowerCase();
            if (keimeno.indexOf(leksi) !== -1) {              // -1 = den vrethike
                grammes[k].style.display = '';                // tairiazei: tin deixnoume
            } else {
                grammes[k].style.display = 'none';            // den tairiazei: tin kryvoume
            }
        }
    };
}