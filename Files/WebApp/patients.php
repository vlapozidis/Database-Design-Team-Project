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


// ---------------------------------------------------------------------
// 1. Χειρισμός POST (εισαγωγή ή διαγραφή) και redirect
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post_string('action');

    // ---------- Εισαγωγή ----------
    if ($action === 'insert') {
        $input = [
            'id'         => strtoupper(post_string('id')),
            'last_name'  => post_string('last_name'),
            'first_name' => post_string('first_name'),
            'dob'        => post_string('dob'),
            'gender'     => post_string('gender'),
            'clinic'     => post_string('clinic'),
        ];

        // Έλεγχος στον server (οι έλεγχοι του browser παρακάμπτονται εύκολα)
        $errors = [];
        if (!preg_match('/^AS\d{5}$/', $input['id'])) {
            $errors[] = 'Ο κωδικός πρέπει να έχει τη μορφή AS00000.';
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

        if ($errors) {
            flash('error', implode(' ', $errors));
            $_SESSION['patients_input'] = $input;   // για να ξαναγεμίσει η φόρμα
        } else {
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

// Τιμές που έστειλε ο χρήστης πριν από ένα σφάλμα (για να μη χαθούν)
$old = $_SESSION['patients_input'] ?? [];
unset($_SESSION['patients_input']);


// ---------------------------------------------------------------------
// 3. Εμφάνιση
// ---------------------------------------------------------------------
$pageTitle  = 'Μητρώο Ασθενών';
$activePage = 'patients';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2>Νέος ασθενής</h2>

    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="insert">

        <label>Κωδικός
            <input type="text" name="id" required maxlength="7"
                   pattern="[Aa][Ss][0-9]{5}" placeholder="AS00015"
                   title="Μορφή: AS και 5 ψηφία"
                   value="<?= e($old['id'] ?? '') ?>">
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

        <button type="submit" class="btn">Προσθήκη</button>
    </form>
</section>


<section class="card">
    <h2>Ασθενείς (<?= count($patients) ?>)</h2>

    <!-- Φίλτρο ανά κλινική: GET, ώστε το αποτέλεσμα να έχει δικό του URL -->
    <form method="get" class="form-grid">
        <label>Φίλτρο κλινικής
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

    <?php if (!$patients): ?>
        <p class="muted">Δεν υπάρχουν ασθενείς.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="patients-table"
               aria-label="Αναζήτηση στους ασθενείς" placeholder="Αναζήτηση…">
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
                            <td><?= $p['Gender'] === 'M' ? 'Άνδρας' : 'Γυναίκα' ?></td>
                            <td><?= e($p['ClinicName']) ?></td>
                            <td><?= e($p['Phone']) ?></td>
                            <td>
                                <form method="post" class="delete-form">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($p['Id']) ?>">
                                    <button type="submit" class="btn btn-danger">Διαγραφή</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
