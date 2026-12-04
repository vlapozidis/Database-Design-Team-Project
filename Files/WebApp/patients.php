<?php
// =====================================================================
// Μητρώο Ασθενών: εμφάνιση, εισαγωγή, διαγραφή στον πίνακα Patient
// (Μέλος 1)
// =====================================================================

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/functions.php';

// Κλινικές για τη λίστα της φόρμας, το φίλτρο και τον έλεγχο της επιλογής
$clinics = $pdo->query('SELECT Name FROM Clinic ORDER BY Name')->fetchAll(PDO::FETCH_COLUMN);

// Φίλτρο ανά κλινική (?clinic=Kardiologiki), μόνο αν η κλινική υπάρχει
$filter = $_GET['clinic'] ?? '';
if (!is_string($filter) || !in_array($filter, $clinics, true)) {
    $filter = '';
}
$selfUrl = 'patients.php' . ($filter !== '' ? '?clinic=' . urlencode($filter) : '');

// Επόμενος ελεύθερος κωδικός (AS00014 -> AS00015). Τον βάζει ο server σε κάθε νέο ασθενή,
// ώστε ο χρήστης να μην μπορεί να γράψει κωδικό που υπάρχει ήδη.
function next_patient_id(PDO $pdo): string
{
    $max = $pdo->query("SELECT MAX(CAST(SUBSTRING(Id, 3) AS UNSIGNED)) FROM Patient WHERE Id REGEXP '^AS[0-9]{5}$'")
               ->fetchColumn();
    return sprintf('AS%05d', (int) $max + 1);
}


// ---------------------------------------------------------------------
// 1. Χειρισμός POST (εισαγωγή, επεξεργασία ή διαγραφή) και redirect
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post_string('action');

    // ---------- Εισαγωγή ή επεξεργασία (ίδια φόρμα, ίδιοι έλεγχοι) ----------
    if ($action === 'insert' || $action === 'update') {
        $input = [
            'id'         => strtoupper(post_string('id')),
            'last_name'  => post_string('last_name'),
            'first_name' => post_string('first_name'),
            'dob'        => post_string('dob'),
            'gender'     => post_string('gender'),
            'clinic'     => post_string('clinic'),
        ];
        // Νέος ασθενής: ο κωδικός δεν έρχεται από τη φόρμα, τον υπολογίζει ο server
        if ($action === 'insert') {
            $input['id'] = next_patient_id($pdo);
        }

        // Έλεγχος στον server (οι έλεγχοι του browser παρακάμπτονται εύκολα)
        $errors = [];
        if (!preg_match('/^AS\d{5}$/', $input['id'])) {
            $errors[] = $action === 'insert'
                ? 'Δεν υπάρχουν άλλοι ελεύθεροι κωδικοί ασθενών.'
                : 'Ο κωδικός πρέπει να έχει τη μορφή AS00000.';
        }
        if ($input['last_name'] === '' || mb_strlen($input['last_name']) > 30) {
            $errors[] = 'Το επώνυμο είναι υποχρεωτικό (έως 30 χαρακτήρες).';
        }
        if ($input['first_name'] === '' || mb_strlen($input['first_name']) > 20) {
            $errors[] = 'Το όνομα είναι υποχρεωτικό (έως 20 χαρακτήρες).';
        }
        $date = DateTime::createFromFormat('!Y-m-d', $input['dob']);
        if (!$date || $date->format('Y-m-d') !== $input['dob']) {
            $errors[] = 'Η ημερομηνία γέννησης δεν είναι έγκυρη.';
        } elseif ($input['dob'] > date('Y-m-d')) {
            $errors[] = 'Η ημερομηνία γέννησης δεν μπορεί να είναι στο μέλλον.';
        } elseif ($input['dob'] < '1900-01-01') {
            $errors[] = 'Η ημερομηνία γέννησης είναι πολύ παλιά.';
        }
        if (!in_array($input['gender'], ['M', 'F'], true)) {
            $errors[] = 'Επιλέξτε φύλο.';
        }
        if (!in_array($input['clinic'], $clinics, true)) {
            $errors[] = 'Επιλέξτε κλινική από τη λίστα.';
        }

        // Σε επεξεργασία, μετά από σφάλμα επιστρέφουμε στη φόρμα επεξεργασίας
        $editUrl = 'patients.php?edit=' . urlencode($input['id']);

        if ($errors) {
            flash('error', implode(' ', $errors));
            $_SESSION['patients_input'] = $input;   // για να ξαναγεμίσει η φόρμα
            if ($action === 'update') {
                redirect($editUrl);
            }
        } elseif ($action === 'insert') {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO Patient (Id, LastName, FirstName, DateOfBirth, Gender, ClinicName)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $input['id'], $input['last_name'], $input['first_name'],
                    $input['dob'], $input['gender'], $input['clinic'],
                ]);
                flash('success', 'Ο ασθενής ' . $input['id'] . ' προστέθηκε. '
                    . 'Μην ξεχάσετε να του ανοίξετε ιατρικό φάκελο.');
            } catch (PDOException $ex) {
                $_SESSION['patients_input'] = $input;
                $message = (int) ($ex->errorInfo[1] ?? 0) === 1062
                    ? 'Υπάρχει ήδη ασθενής με κωδικό ' . $input['id'] . '.'
                    : db_error_message($ex);
                flash('error', $message);
            }
        } else {
            // Επεξεργασία: ο κωδικός (πρωτεύον κλειδί) δεν αλλάζει, αλλάζουν τα υπόλοιπα
            try {
                $stmt = $pdo->prepare(
                    'UPDATE Patient
                     SET LastName = ?, FirstName = ?, DateOfBirth = ?, Gender = ?, ClinicName = ?
                     WHERE Id = ?'
                );
                $stmt->execute([
                    $input['last_name'], $input['first_name'], $input['dob'],
                    $input['gender'], $input['clinic'], $input['id'],
                ]);
                if ($stmt->rowCount() === 1) {
                    flash('success', 'Τα στοιχεία του ασθενή ' . $input['id'] . ' αποθηκεύτηκαν.');
                } else {
                    flash('error', 'Ο ασθενής δεν βρέθηκε.');
                }
            } catch (PDOException $ex) {
                $_SESSION['patients_input'] = $input;
                flash('error', db_error_message($ex));
                redirect($editUrl);
            }
        }

    // ---------- Διαγραφή ----------
    } elseif ($action === 'delete') {
        $id = post_string('id');
        try {
            $stmt = $pdo->prepare('DELETE FROM Patient WHERE Id = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 1) {
                flash('success', "Ο ασθενής $id διαγράφηκε.");
            } else {
                flash('error', 'Ο ασθενής δεν βρέθηκε.');
            }
        } catch (PDOException $ex) {
            // 1451: ο ασθενής έχει ιατρικό φάκελο ή ραντεβού (ξένα κλειδιά χωρίς CASCADE)
            $message = (int) ($ex->errorInfo[1] ?? 0) === 1451
                ? 'Ο ασθενής δεν μπορεί να διαγραφεί επειδή έχει ιατρικό φάκελο ή ραντεβού.'
                : db_error_message($ex);
            flash('error', $message);
        }

    } else {
        flash('error', 'Μη έγκυρη ενέργεια.');
    }

    redirect($selfUrl);
}


// ---------------------------------------------------------------------
// 2. Φόρτωση δεδομένων
// ---------------------------------------------------------------------
$sql = 'SELECT p.Id, p.LastName, p.FirstName, p.DateOfBirth, p.Gender,
               p.ClinicName, c.Phone
        FROM Patient p
        JOIN Clinic c ON c.Name = p.ClinicName';
if ($filter !== '') {
    $stmt = $pdo->prepare($sql . ' WHERE p.ClinicName = ? ORDER BY p.LastName, p.FirstName');
    $stmt->execute([$filter]);
} else {
    $stmt = $pdo->query($sql . ' ORDER BY p.LastName, p.FirstName');
}
$patients = $stmt->fetchAll();

// Επεξεργασία: ?edit=AS00001 φορτώνει τον ασθενή στη φόρμα
$editing = null;
$editId = $_GET['edit'] ?? '';
if (is_string($editId) && $editId !== '') {
    $stmt = $pdo->prepare('SELECT Id, LastName, FirstName, DateOfBirth, Gender, ClinicName FROM Patient WHERE Id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
    if ($editing === null) {
        flash('error', 'Ο ασθενής δεν βρέθηκε.');
        redirect('patients.php');
    }
}

// Τιμές της φόρμας: ό,τι έστειλε ο χρήστης πριν από ένα σφάλμα (για να μη χαθεί),
// αλλιώς τα στοιχεία του ασθενή που επεξεργαζόμαστε, αλλιώς κενά
$old = $_SESSION['patients_input'] ?? [];
unset($_SESSION['patients_input']);
if (!$old && $editing !== null) {
    $old = [
        'id'         => $editing['Id'],
        'last_name'  => $editing['LastName'],
        'first_name' => $editing['FirstName'],
        'dob'        => $editing['DateOfBirth'],
        'gender'     => $editing['Gender'],
        'clinic'     => $editing['ClinicName'],
    ];
}


// ---------------------------------------------------------------------
// 3. Εμφάνιση
// ---------------------------------------------------------------------
$pageTitle  = 'Μητρώο Ασθενών';
$activePage = 'patients';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2><?= $editing ? 'Επεξεργασία ασθενή ' . e($editing['Id']) : 'Νέος ασθενής' ?></h2>

    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'insert' ?>">

        <label>Κωδικός
            <!-- Κλειδωμένος πάντα: σε νέο ασθενή είναι ο επόμενος ελεύθερος, στην επεξεργασία δεν αλλάζει -->
            <input type="text" name="id" readonly title="Ο κωδικός δίνεται αυτόματα"
                   value="<?= e($editing ? $editing['Id'] : next_patient_id($pdo)) ?>">
        </label>

        <label>Επώνυμο
            <input type="text" name="last_name" required maxlength="30" pattern=".*\S.*"
                   value="<?= e($old['last_name'] ?? '') ?>">
        </label>

        <label>Όνομα
            <input type="text" name="first_name" required maxlength="20" pattern=".*\S.*"
                   value="<?= e($old['first_name'] ?? '') ?>">
        </label>

        <label>Ημερομηνία γέννησης
            <input type="date" name="dob" required min="1900-01-01"
                   max="<?= date('Y-m-d') ?>"
                   value="<?= e($old['dob'] ?? '') ?>">
        </label>

        <fieldset>
            <legend>Φύλο</legend>
            <label>
                <input type="radio" name="gender" value="M" required
                       <?= ($old['gender'] ?? '') === 'M' ? 'checked' : '' ?>> Άνδρας
            </label>
            <label>
                <input type="radio" name="gender" value="F"
                       <?= ($old['gender'] ?? '') === 'F' ? 'checked' : '' ?>> Γυναίκα
            </label>
        </fieldset>

        <label>Κλινική
            <select name="clinic" required>
                <option value="">Επιλέξτε κλινική</option>
                <?php foreach ($clinics as $name): ?>
                    <option value="<?= e($name) ?>"<?= ($old['clinic'] ?? '') === $name ? ' selected' : '' ?>>
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Αποθήκευση' : 'Προσθήκη' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="patients.php">Ακύρωση</a>
            <?php endif; ?>
        </div>
    </form>
</section>


<section class="card">
    <h2>Ασθενείς (<?= count($patients) ?>)</h2>

    <!-- Γραμμή εργαλείων: αναζήτηση και κουμπί φίλτρων (ανοίγει μικρό παράθυρο).
         Το φίλτρο είναι GET, ώστε το αποτέλεσμα να έχει δικό του URL. -->
    <div class="table-toolbar">
        <?php if ($patients): ?>
            <input type="search" class="table-filter" data-target="patients-table"
                   aria-label="Αναζήτηση στους ασθενείς" placeholder="Αναζήτηση…">
        <?php endif; ?>
        <details class="filter-menu">
            <summary class="filter-btn" title="Φίλτρα" aria-label="Φίλτρα">
                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18l-7 8.5V19l-4 2v-7.5z"/></svg>
                <?php if ($filter !== ''): ?><span class="filter-count">1</span><?php endif; ?>
            </summary>
            <div class="filter-panel">
                <div class="filter-panel-head">
                    <strong>Φίλτρα</strong>
                    <?php if ($filter !== ''): ?><a href="patients.php">Επαναφορά</a><?php endif; ?>
                </div>
                <form method="get">
                    <label>Κλινική
                        <select name="clinic" onchange="this.form.submit()">
                            <option value="">Όλες οι κλινικές</option>
                            <?php foreach ($clinics as $name): ?>
                                <option value="<?= e($name) ?>"<?= $filter === $name ? ' selected' : '' ?>>
                                    <?= e($name) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <noscript><button type="submit" class="btn">Φίλτρο</button></noscript>
                </form>
            </div>
        </details>
    </div>

    <?php if (!$patients): ?>
        <p class="muted">Δεν υπάρχουν ασθενείς.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="patients-table">
                <thead>
                    <tr>
                        <th scope="col">Κωδικός</th>
                        <th scope="col">Ονοματεπώνυμο</th>
                        <th scope="col">Ημ. γέννησης</th>
                        <th scope="col">Φύλο</th>
                        <th scope="col">Κλινική</th>
                        <th scope="col">Τηλέφωνο κλινικής</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($patients as $p): ?>
                        <tr>
                            <td><?= e($p['Id']) ?></td>
                            <td><?= e($p['LastName'] . ' ' . $p['FirstName']) ?></td>
                            <td><?= e(date('d/m/Y', strtotime($p['DateOfBirth']))) ?></td>
                            <td><span class="badge"><?= $p['Gender'] === 'M' ? 'Άνδρας' : 'Γυναίκα' ?></span></td>
                            <td><?= e($p['ClinicName']) ?></td>
                            <td><?= e($p['Phone']) ?></td>
                            <td>
                                <div class="row-actions">
                                <a class="btn btn-secondary" href="patients.php?edit=<?= e(urlencode($p['Id'])) ?>">Επεξεργασία</a>
                                <form method="post" class="delete-form">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($p['Id']) ?>">
                                    <button type="submit" class="btn btn-danger">Διαγραφή</button>
                                </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
