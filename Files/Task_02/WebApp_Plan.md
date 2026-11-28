# Σχέδιο Διαδικτυακής Εφαρμογής: Λογισμικό Νοσοκομείου (Ζητούμενο 10)

Φτιάχνουμε ένα μικρό λογισμικό διαχείρισης νοσοκομείου: η γραμματεία καταχωρεί **ασθενείς**, το προσωπικό διαχειρίζεται **γιατρούς**, και κλείνονται **ραντεβού**. Καθαρή PHP + HTML + CSS + JavaScript, χωρίς framework, σε XAMPP (Apache + MariaDB) πάνω στη βάση `nosokomeio`.

**Τι ζητάει το ζητούμενο 10:** μια διαδικτυακή εφαρμογή που χρησιμοποιεί πίνακες της βάσης, **έναν για κάθε μέλος**, με **εισαγωγή, διαγραφή και εμφάνιση** δεδομένων. Βαθμολογείται με **3,0 / 10** και ο βαθμός είναι **ατομικός**: κάθε μέλος πρέπει να έχει γράψει μόνο του το κομμάτι του και να μπορεί να το εξηγήσει.

| Μέλος | Τμήμα του λογισμικού | Πίνακας |
|---|---|---|
| **Μέλος 1** | Μητρώο Ασθενών + πυρήνας εφαρμογής (σύνδεση με βάση, βοηθητικές συναρτήσεις) | `Patient` |
| **Μέλος 2** | Προσωπικό (Γιατροί) + εμφάνιση εφαρμογής (header, μενού, footer, κοινό CSS) | `Doctor` |
| **Μέλος 3** | Ραντεβού + αρχική σελίδα (dashboard) + κοινή JavaScript | `Appointment` |

---

## 1. Πώς δεν θα έχουμε κανένα conflict

Ένα conflict στο Git γίνεται μόνο όταν **δύο άτομα αλλάζουν το ίδιο αρχείο**. Γι' αυτό:

1. **Κάθε αρχείο έχει έναν και μόνο έναν ιδιοκτήτη** (βλ. πίνακα στην ενότητα 2). Κανείς δεν αλλάζει αρχείο άλλου μέλους.
2. **Αν χρειάζεσαι αλλαγή σε αρχείο άλλου**, του το ζητάς (μήνυμα ή GitHub Issue) και την κάνει εκείνος.
3. **Κάθε σελίδα έχει δικό της CSS και JS αρχείο**, ώστε κανείς να μη χρειάζεται να πειράξει το κοινό `style.css` ή `main.js` για τη σελίδα του.
4. **Το «συμβόλαιο» της ενότητας 3 κλειδώνει τη μέρα 1**: ονόματα αρχείων, συναρτήσεων και CSS κλάσεων. Έτσι ο καθένας γράφει κώδικα που καλεί τα αρχεία των άλλων, πριν καν αυτά τελειώσουν.
5. **Git:** κάθε μέλος δουλεύει μόνο στο δικό του branch και ανοίγει pull request προς το `main`:
   - Μέλος 1: `member1-patients`
   - Μέλος 2: `member2-doctors`
   - Μέλος 3: `member3-appointments`

   Πριν ξεκινήσεις κάθε μέρα: `git checkout main`, `git pull`, `git checkout <branch>`, `git merge main`. Αφού κανείς δεν αγγίζει ξένα αρχεία, τα merges περνάνε πάντα καθαρά.
6. **Μην κάνεις commit** αρχεία που δεν είναι δικά σου, ούτε αλλαγές στο `Create_and_insert_full.sql` ή στο `Queries_v2.sql` από το branch της εφαρμογής.

---

## 2. Δομή φακέλων και ιδιοκτήτες

```
Files/Task_02/nosokomeio_app/
├── README.txt                 Μέλος 1
├── index.php                  Μέλος 3   αρχική σελίδα (dashboard)
├── patients.php               Μέλος 1   Μητρώο Ασθενών
├── doctors.php                Μέλος 2   Γιατροί
├── appointments.php           Μέλος 3   Ραντεβού
├── config/
│   └── db.php                 Μέλος 1   σύνδεση PDO
├── includes/
│   ├── functions.php          Μέλος 1   e(), flash(), csrf, redirect, μηνύματα σφαλμάτων
│   ├── header.php             Μέλος 2   <head>, μενού, μήνυμα flash
│   └── footer.php             Μέλος 2   κλείσιμο σελίδας, φόρτωση JS
└── assets/
    ├── css/
    │   ├── style.css          Μέλος 2   κοινή εμφάνιση όλων των σελίδων
    │   ├── patients.css       Μέλος 1   μόνο για patients.php (προαιρετικό)
    │   ├── doctors.css        Μέλος 2   μόνο για doctors.php (προαιρετικό)
    │   └── appointments.css   Μέλος 3   μόνο για appointments.php και index.php (προαιρετικό)
    └── js/
        ├── main.js            Μέλος 3   επιβεβαίωση διαγραφής, αναζήτηση σε πίνακα
        ├── patients.js        Μέλος 1   έλεγχοι φόρμας ασθενή (προαιρετικό)
        ├── doctors.js         Μέλος 2   έλεγχοι φόρμας γιατρού (προαιρετικό)
        └── appointments.js    Μέλος 3   έλεγχοι φόρμας ραντεβού (προαιρετικό)
```

| Μέλος | Αρχεία που του ανήκουν |
|---|---|
| **1** | `README.txt`, `patients.php`, `config/db.php`, `includes/functions.php`, `assets/css/patients.css`, `assets/js/patients.js` |
| **2** | `doctors.php`, `includes/header.php`, `includes/footer.php`, `assets/css/style.css`, `assets/css/doctors.css`, `assets/js/doctors.js` |
| **3** | `index.php`, `appointments.php`, `assets/css/appointments.css`, `assets/js/main.js`, `assets/js/appointments.js` |

---

## 3. Το κοινό συμβόλαιο (συμφωνείται τη μέρα 1, μετά δεν αλλάζει)

### 3.1 Συναρτήσεις του `includes/functions.php` (τις γράφει το Μέλος 1, τις καλούν όλοι)

```php
e(string $text): string                 // htmlspecialchars, για ΚΑΘΕ τιμή που τυπώνεται σε HTML
flash(string $type, string $msg): void  // $type = 'success' ή 'error'
get_flash(): ?array                     // ['type' => ..., 'msg' => ...] ή null, σβήνεται μόλις διαβαστεί
csrf_token(): string                    // το token για το κρυφό πεδίο της φόρμας
check_csrf(): void                      // σταματάει τη σελίδα αν το token του POST είναι λάθος
redirect(string $page): void            // header('Location: ...'); exit;
db_error_message(PDOException $ex): string  // ελληνικό μήνυμα από τον κωδικό σφάλματος της MariaDB
```

Το `functions.php` κάνει και το `session_start()`, ώστε οι σελίδες να μη χρειάζεται να το κάνουν.

### 3.2 Μεταβλητές που διαβάζει το `includes/header.php` (το γράφει το Μέλος 2)

```php
$pageTitle = 'Ασθενείς';          // τίτλος καρτέλας και επικεφαλίδα
$activePage = 'patients';         // 'home' | 'patients' | 'doctors' | 'appointments' (επιλεγμένο στο μενού)
$pageCss = 'patients.css';        // προαιρετικό: επιπλέον CSS της σελίδας
```

Το `includes/footer.php` διαβάζει `$pageJs = 'patients.js';` (προαιρετικό). Φορτώνει πάντα πρώτα το `main.js` και μετά το `$pageJs`.

Το μενού έχει από την πρώτη μέρα και τους 4 συνδέσμους (`index.php`, `patients.php`, `doctors.php`, `appointments.php`), ώστε να μη χρειαστεί να το αλλάξει κανείς αργότερα.

### 3.3 CSS κλάσεις του `style.css` (τις γράφει το Μέλος 2, τις χρησιμοποιούν όλοι)

| Κλάση | Χρήση |
|---|---|
| `.card` | πλαίσιο για φόρμα ή ενότητα |
| `.form-grid` | διάταξη πεδίων φόρμας σε στήλες |
| `.table-wrap` + `.table` | πίνακας δεδομένων με οριζόντιο scroll στο κινητό |
| `.btn`, `.btn-danger` | κουμπί, κουμπί διαγραφής |
| `.flash-success`, `.flash-error` | μηνύματα μετά από εισαγωγή/διαγραφή |
| `.muted` | γκρι κείμενο, π.χ. «—» για κενή τιμή |

### 3.4 Κλάσεις που διαβάζει το `main.js` (το γράφει το Μέλος 3)

| Στο HTML βάζεις | Τι κάνει η JS |
|---|---|
| `<form class="delete-form">` | ρωτάει «Σίγουρα διαγραφή;» πριν την υποβολή |
| `<input class="table-filter" data-target="patients-table">` | κρύβει τις γραμμές του `<table id="patients-table">` που δεν περιέχουν το κείμενο |

### 3.5 Το μοτίβο που ακολουθεί κάθε σελίδα πίνακα

```php
<?php
require 'config/db.php';
require 'includes/functions.php';

// 1. Χειρισμός POST (εισαγωγή ή διαγραφή) και redirect
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    try {
        if ($_POST['action'] === 'insert') {
            // έλεγχος των τιμών, μετά prepared INSERT
            flash('success', '...προστέθηκε.');
        } elseif ($_POST['action'] === 'delete') {
            // prepared DELETE ... WHERE <κλειδί> = ?
            flash('success', '...διαγράφηκε.');
        }
    } catch (PDOException $ex) {
        flash('error', db_error_message($ex));
    }
    redirect('patients.php');
}

// 2. Φόρτωση δεδομένων για τις λίστες (dropdown) και τον πίνακα
// 3. Εμφάνιση
$pageTitle = '...'; $activePage = '...';
require 'includes/header.php';
?>
<!-- φόρμα εισαγωγής: method="post", κρυφά πεδία action=insert και csrf -->
<!-- πίνακας: κάθε γραμμή με μικρή φόρμα class="delete-form", κρυφά πεδία action=delete, κλειδί, csrf -->
<?php require 'includes/footer.php'; ?>
```

Κανόνες για όλες τις σελίδες:

1. **Μόνο prepared statements** (με `?`). Ποτέ τιμές από `$_POST` ή `$_GET` μέσα στο κείμενο της SQL.
2. **Η διαγραφή γίνεται μόνο με φόρμα POST**, ποτέ με σύνδεσμο `?delete=5`.
3. **Μετά από κάθε POST γίνεται redirect**, για να μη γίνεται διπλή εισαγωγή με το refresh.
4. **Κάθε τιμή που τυπώνεται περνάει από το `e()`.**
5. **Τα ξένα κλειδιά επιλέγονται από λίστα** που γεμίζει από τη βάση.
6. **Έλεγχος στον server** πριν το `INSERT`· οι έλεγχοι της JS είναι μόνο για ευκολία.

---

## 4. Εγκατάσταση (όλοι, μέρα 1)

1. Εγκαταστήστε το **XAMPP** (PHP 8.x). Ξεκινήστε **Apache** και **MySQL** από το XAMPP Control Panel.
2. Φορτώστε τη βάση από το `Shell` του XAMPP:
   ```
   mysql -u root < "διαδρομή\Files\Task_02\Create_and_insert_full.sql"
   ```
3. Συνδέστε τον φάκελο του repo με τον Apache (μία φορά, `cmd` ως Διαχειριστής):
   ```
   mklink /J C:\xampp\htdocs\nosokomeio "C:\διαδρομή\repo\Files\Task_02\nosokomeio_app"
   ```
   Η εφαρμογή ανοίγει στο `http://localhost/nosokomeio/`.
4. Φτιάξτε το branch σας: `git checkout -b member1-patients` (αντίστοιχα για 2 και 3).

---

## 5. Μέλος 1: Μητρώο Ασθενών + πυρήνας

### Βήμα 1 (μέρα 1): πυρήνας, γίνεται merge πρώτος

**`config/db.php`**
```php
<?php
$pdo = new PDO(
    'mysql:host=localhost;dbname=nosokomeio;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);
```

**`includes/functions.php`**: οι συναρτήσεις της ενότητας 3.1. Το `db_error_message()` διαβάζει τον κωδικό από το `$ex->errorInfo[1]`:

| Κωδικός | Πότε | Μήνυμα |
|---|---|---|
| `1062` | διπλό κλειδί / `UNIQUE` | «Υπάρχει ήδη εγγραφή με αυτά τα στοιχεία.» |
| `1451` | η διαγραφή μπλοκάρεται από ξένο κλειδί | «Δεν μπορεί να διαγραφεί, υπάρχουν συνδεδεμένες εγγραφές.» |
| `1452` | ξένο κλειδί που δεν υπάρχει | «Η συνδεδεμένη εγγραφή δεν υπάρχει.» |
| `4025` / `3819` | αποτυχία `CHECK` (MariaDB / MySQL) | «Μη έγκυρη τιμή.» |
| `1644` | `SIGNAL` από έναυσμα | το μήνυμα του εναύσματος (`$ex->errorInfo[2]`) |
| άλλο | — | «Παρουσιάστηκε σφάλμα στη βάση δεδομένων.» |

Κάνε pull request **μέχρι το τέλος της μέρας 1**, γιατί όλες οι σελίδες το χρειάζονται.

### Βήμα 2 (μέρες 2–5): `patients.php`

| Τμήμα | Λεπτομέρειες |
|---|---|
| Πεδία φόρμας | `Id` (κείμενο, μοτίβο `AS\d{5}`), `LastName` (έως 30), `FirstName` (έως 20), `DateOfBirth` (`type="date"`, όχι μελλοντική), `Gender` (radio M/F), `ClinicName` (λίστα από `SELECT Name FROM Clinic`) |
| Εμφάνιση | Κωδικός, Ονοματεπώνυμο, Ημ. γέννησης, Φύλο, Κλινική, Τηλέφωνο κλινικής, Διαγραφή |
| SQL εμφάνισης | `SELECT p.*, c.Phone FROM Patient p JOIN Clinic c ON c.Name = p.ClinicName ORDER BY p.LastName` |
| SQL εισαγωγής | `INSERT INTO Patient (Id, LastName, FirstName, DateOfBirth, Gender, ClinicName) VALUES (?, ?, ?, ?, ?, ?)` |
| SQL διαγραφής | `DELETE FROM Patient WHERE Id = ?` |
| Τι να προσέξεις | Και οι 14 υπάρχοντες ασθενείς έχουν `MedicalRecord`, άρα η διαγραφή τους βγάζει `1451`. Δοκίμασε τη διαγραφή σε ασθενή που μόλις πρόσθεσες. |
| Προαιρετικό | Φίλτρο ανά κλινική (`WHERE ClinicName = ?`), `patients.css`, `patients.js` για έλεγχο του μοτίβου `AS00000` |

### Βήμα 3 (μέρα 6): `README.txt`

Πώς γίνεται import η βάση και πώς ανοίγει η εφαρμογή (τα βήματα της ενότητας 4).

---

## 6. Μέλος 2: Γιατροί + εμφάνιση εφαρμογής

### Βήμα 1 (μέρα 1): εμφάνιση

**`includes/header.php`**: `<!DOCTYPE html>`, `<html lang="el">`, `<meta charset="utf-8">`, `<meta name="viewport" content="width=device-width, initial-scale=1">`, `<title>` από το `$pageTitle`, φόρτωση `style.css` και του `$pageCss` αν υπάρχει. Μενού με τους 4 συνδέσμους, επιλεγμένος αυτός του `$activePage`. Μετά τυπώνει το μήνυμα του `get_flash()` με την κλάση `.flash-success` ή `.flash-error` και ανοίγει το `<main>`.

**`includes/footer.php`**: κλείνει το `</main>`, footer με το όνομα της εφαρμογής, φορτώνει το `assets/js/main.js` και το `$pageJs` αν υπάρχει, κλείνει `</body></html>`.

**`assets/css/style.css`**: οι κλάσεις της ενότητας 3.3. Χρώματα σε μεταβλητές (`:root { --primary: ...; }`), καθαρή γραμματοσειρά, πίνακες με εναλλασσόμενο χρώμα γραμμών, φόρμες που στο κινητό γίνονται μία στήλη.

Κάνε pull request **μέχρι το τέλος της μέρας 1**.

### Βήμα 2 (μέρες 2–5): `doctors.php`

| Τμήμα | Λεπτομέρειες |
|---|---|
| Πεδία φόρμας | `AM` (`type="number"`, 10000–99999), `FirstName`, `LastName` (έως 30), `YearsOfService` (0–50), `Salary` (`step="0.01"`, > 0), `ClinicName` (λίστα από `Clinic`), `SpecialtyName` (λίστα από `Specialty`) |
| Εμφάνιση | ΑΜ, Ονοματεπώνυμο, Έτη υπηρεσίας, Μισθός (`number_format`), Κλινική, Ειδικότητα, Κατηγορία, Διαγραφή |
| SQL εμφάνισης | `SELECT d.*, s.Category FROM Doctor d JOIN Specialty s ON s.SpecialtyName = d.SpecialtyName ORDER BY d.LastName` |
| SQL εισαγωγής | `INSERT INTO Doctor (AM, FirstName, LastName, YearsOfService, Salary, ClinicName, SpecialtyName) VALUES (?, ?, ?, ?, ?, ?, ?)` |
| SQL διαγραφής | `DELETE FROM Doctor WHERE AM = ?` |
| Τι να προσέξεις | Γιατρός με ραντεβού δεν διαγράφεται (`1451`). Οι **10004** και **10008** δεν έχουν ραντεβού, άρα διαγράφονται. ΑΜ εκτός ορίων βγάζει σφάλμα `CHECK`. |
| Προαιρετικό | Ταξινόμηση με κλικ στην επικεφαλίδα (`?sort=Salary`, μόνο από λίστα επιτρεπτών στηλών), `doctors.css`, `doctors.js` |

---

## 7. Μέλος 3: Ραντεβού + αρχική σελίδα

### Βήμα 1 (μέρα 1): JavaScript και σκελετός αρχικής

**`assets/js/main.js`**: οι δύο λειτουργίες της ενότητας 3.4 (επιβεβαίωση διαγραφής, αναζήτηση σε πίνακα). Μόνο `addEventListener`, χωρίς βιβλιοθήκες.

**`index.php`**: σκελετός με `$activePage = 'home'` και κάρτες που οδηγούν στις 3 σελίδες.

Κάνε pull request **μέχρι το τέλος της μέρας 1**.

### Βήμα 2 (μέρες 2–5): `appointments.php`

| Τμήμα | Λεπτομέρειες |
|---|---|
| Πεδία φόρμας | `AppointmentDate` (`type="datetime-local"`), `Reason` (προαιρετικό, έως 100, κενό → `NULL`), `PatientId` (λίστα «AS00001 – Antoniou Georgios»), `DoctorAM` (λίστα «10001 – Pozidis Vladimiros (Kardiologia)») |
| Εμφάνιση | Ημερομηνία, Ασθενής, Γιατρός, Ειδικότητα, Αιτία («—» όταν είναι `NULL`), Διαγραφή |
| SQL εμφάνισης | `SELECT a.*, p.FirstName AS PFirst, p.LastName AS PLast, d.FirstName AS DFirst, d.LastName AS DLast, d.SpecialtyName FROM Appointment a JOIN Patient p ON p.Id = a.PatientId JOIN Doctor d ON d.AM = a.DoctorAM ORDER BY a.AppointmentDate` |
| SQL εισαγωγής | `INSERT INTO Appointment (AppointmentDate, Reason, PatientId, DoctorAM) VALUES (?, ?, ?, ?)` (το `AppointmentId` μπαίνει αυτόματα) |
| SQL διαγραφής | `DELETE FROM Appointment WHERE AppointmentId = ?` |
| Τι να προσέξεις | Τα ψευδώνυμα `PFirst`/`DFirst` χρειάζονται, αλλιώς το `FirstName` του γιατρού σβήνει αυτό του ασθενή στον πίνακα του PHP. Ίδιος γιατρός την ίδια ώρα βγάζει `1062`. Η διαγραφή πετυχαίνει πάντα. |
| Προαιρετικό | Επιλογή «μόνο επόμενα» (`WHERE AppointmentDate >= NOW()`), `appointments.css`, `appointments.js` |

### Βήμα 3 (μέρα 6): ολοκλήρωση `index.php`

Κάρτες με πλήθη από τη βάση (`SELECT COUNT(*) FROM Patient`, `Doctor`, `Appointment`) και λίστα με τα 5 επόμενα ραντεβού.

---

## 8. Χρονοδιάγραμμα και σειρά merge

| Μέρα | Μέλος 1 | Μέλος 2 | Μέλος 3 |
|---|---|---|---|
| 1 | `db.php`, `functions.php` → PR | `header.php`, `footer.php`, `style.css` → PR | `main.js`, σκελετός `index.php` → PR |
| 2 | `git merge main`, ξεκινάει `patients.php` | `git merge main`, ξεκινάει `doctors.php` | `git merge main`, ξεκινάει `appointments.php` |
| 3–5 | `patients.php` → PR | `doctors.php` → PR | `appointments.php` → PR |
| 6 | `README.txt` | διορθώσεις CSS που ζήτησαν οι άλλοι | πλήρες `index.php` |
| 7 | ελέγχει `doctors.php` | ελέγχει `appointments.php` | ελέγχει `patients.php` |
| 8 | zip, πρόβα παρουσίασης | πρόβα παρουσίασης | πρόβα παρουσίασης |

Τα PR της μέρας 1 μπορούν να γίνουν merge με οποιαδήποτε σειρά, γιατί δεν αγγίζουν κοινά αρχεία. Ο έλεγχος της μέρας 7 γίνεται με **σχόλια** στο PR ή σε Issue, όχι με αλλαγές σε ξένο αρχείο.

---

## 9. Έλεγχος (μέρα 7)

Για κάθε σελίδα:

- [ ] Η εμφάνιση δείχνει όλες τις εγγραφές με ονόματα από τα joins.
- [ ] Εισαγωγή με σωστά δεδομένα: η εγγραφή εμφανίζεται, μήνυμα επιτυχίας.
- [ ] Εισαγωγή με κενό υποχρεωτικό πεδίο: μήνυμα, δεν εισάγεται τίποτα.
- [ ] Εισαγωγή με διπλό κλειδί: μήνυμα του `1062`.
- [ ] Αριθμός εκτός ορίων (π.χ. AM 123, έτη 60): απορρίπτεται.
- [ ] Η διαγραφή ζητάει επιβεβαίωση.
- [ ] Διαγραφή εγγραφής με συνδέσεις: μήνυμα του `1451`, η εγγραφή μένει.
- [ ] Διαγραφή εγγραφής χωρίς συνδέσεις: πετυχαίνει.
- [ ] Refresh μετά από εισαγωγή: **δεν** εισάγει ξανά.
- [ ] Ελληνικά και ονόματα με `'` εμφανίζονται σωστά.
- [ ] `<script>alert(1)</script>` ως όνομα εμφανίζεται ως κείμενο.
- [ ] Η σελίδα φαίνεται σωστά σε πλάτος κινητού.

Μετά τον έλεγχο, ξανατρέξτε το `Create_and_insert_full.sql` για τα αρχικά δεδομένα.

---

## 10. Παράδοση και παρουσίαση

1. Τελικό merge στο `main`. Ο φάκελος της εφαρμογής είναι το `Files/Task_02/nosokomeio_app/`.
2. Στο **`groupXX.zip`**: ο φάκελος της εφαρμογής, το ενιαίο `.sql` και το PDF. Ανέβασμα τουλάχιστον **7 μέρες πριν** την παρουσίαση.
3. Κάθε μέλος εξηγεί, πάνω στα δικά του αρχεία:
   - πώς η σελίδα συνδέεται με τη βάση (`db.php`, PDO),
   - γιατί prepared statements, γιατί POST για διαγραφή, γιατί redirect μετά το POST,
   - την ακριβή SQL της σελίδας του (`SELECT` με `JOIN`, `INSERT`, `DELETE`),
   - τι γίνεται όταν ένα ξένο κλειδί μπλοκάρει μια διαγραφή,
   - το κοινό κομμάτι που έγραψε (πυρήνας, εμφάνιση ή JavaScript).

Ο καθηγητής μπορεί να ζητήσει SQL επί τόπου από οποιονδήποτε, οπότε όλοι πρέπει να μπορούν να γράψουν με το χέρι και τα `INSERT` / `DELETE` / `SELECT` των άλλων δύο πινάκων.
