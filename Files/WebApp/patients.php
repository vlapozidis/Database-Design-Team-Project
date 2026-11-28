<?php
// =====================================================================
// Μητρώο Ασθενών: εμφάνιση, εισαγωγή, διαγραφή στον πίνακα Patient
// (Μέλος 1)
// =====================================================================

require 'config/db.php';
require 'includes/functions.php';


// ---------------------------------------------------------------------
// 1. Χειρισμός POST (εισαγωγή ή διαγραφή) και redirect
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    // ---------- Εισαγωγή ----------
    if ($action === 'insert') {
        $id     = strtoupper(trim($_POST['id'] ?? ''));
        $last   = trim($_POST['last_name'] ?? '');
        $first  = trim($_POST['first_name'] ?? '');
        $dob    = trim($_POST['dob'] ?? '');
        $gender = $_POST['gender'] ?? '';
        $clinic = $_POST['clinic'] ?? '';

        // Έλεγχος στον server (οι έλεγχοι του browser παρακάμπτονται εύκολα)
        $errors = [];
        if (!preg_match('/^AS\d{5}$/', $id)) {
            $errors[] = 'Ο κωδικός πρέπει να έχει τη μορφή AS00000.';
        }
        if ($last === '' || mb_strlen($last) > 30) {
            $errors[] = 'Το επώνυμο είναι υποχρεωτικό (έως 30 χαρακτήρες).';
        }
        if ($first === '' || mb_strlen($first) > 20) {
            $errors[] = 'Το όνομα είναι υποχρεωτικό (έως 20 χαρακτήρες).';
        }
        $date = DateTime::createFromFormat('Y-m-d', $dob);
        if (!$date || $date->format('Y-m-d') !== $dob) {
            $errors[] = 'Η ημερομηνία γέννησης δεν είναι έγκυρη.';
        } elseif ($dob > date('Y-m-d')) {
            $errors[] = 'Η ημερομηνία γέννησης δεν μπορεί να είναι στο μέλλον.';
        } elseif ($dob < '1900-01-01') {
            $errors[] = 'Η ημερομηνία γέννησης είναι πολύ παλιά.';
        }
        if (!in_array($gender, ['M', 'F'], true)) {
            $errors[] = 'Επιλέξτε φύλο.';
        }
        if ($clinic === '') {
            $errors[] = 'Επιλέξτε κλινική.';
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            $_SESSION['old_patient'] = $_POST;   // για να ξαναγεμίσει η φόρμα
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO Patient (Id, LastName, FirstName, DateOfBirth, Gender, ClinicName)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$id, $last, $first, $dob, $gender, $clinic]);
                flash('success', "Ο ασθενής $id προστέθηκε.");
            } catch (PDOException $ex) {
                flash('error', db_error_message($ex));
                $_SESSION['old_patient'] = $_POST;
            }
        }
    }

    // ---------- Διαγραφή ----------
    if ($action === 'delete') {
        $id = $_POST['id'] ?? '';
        try {
            $stmt = $pdo->prepare('DELETE FROM Patient WHERE Id = ?');
            $stmt->execute([$id]);
            if ($stmt->rowCount() === 1) {
                flash('success', "Ο ασθενής $id διαγράφηκε.");
            } else {
                flash('error', 'Ο ασθενής δεν βρέθηκε.');
            }
        } catch (PDOException $ex) {
            // 1451: ο ασθενής έχει ιατρικό φάκελο ή ραντεβού
            flash('error', db_error_message($ex));
        }
    }

    redirect('patients.php' . (isset($_GET['clinic']) ? '?clinic=' . urlencode($_GET['clinic']) : ''));
}


// ---------------------------------------------------------------------
// 2. Φόρτωση δεδομένων
// ---------------------------------------------------------------------

// Κλινικές για τη λίστα της φόρμας και το φίλτρο
$clinics = $pdo->query('SELECT Name FROM Clinic ORDER BY Name')->fetchAll(PDO::FETCH_COLUMN);

// Φίλτρο ανά κλινική (?clinic=Kardiologiki), μόνο αν η κλινική υπάρχει
$filter = $_GET['clinic'] ?? '';
if (!in_array($filter, $clinics, true)) {
    $filter = '';
}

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
$old = $_SESSION['old_patient'] ?? [];
unset($_SESSION['old_patient']);


// ---------------------------------------------------------------------
// 3. Εμφάνιση
// ---------------------------------------------------------------------
$pageTitle  = 'Μητρώο Ασθενών';
$activePage = 'patients';
require 'includes/header.php';
?>

<section class="card">
    <h2>Νέος ασθενής</h2>

    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="insert">

        <label>
            Κωδικός
            <input type="text" name="id" required maxlength="7"
                   pattern="AS[0-9]{5}" placeholder="AS00015"
                   title="Μορφή: AS και 5 ψηφία"
                   value="<?= e($old['id'] ?? '') ?>">
        </label>

        <label>
            Επώνυμο
            <input type="text" name="last_name" required maxlength="30"
                   value="<?= e($old['last_name'] ?? '') ?>">
        </label>

        <label>
            Όνομα
            <input type="text" name="first_name" required maxlength="20"
                   value="<?= e($old['first_name'] ?? '') ?>">
        </label>

        <label>
            Ημερομηνία γέννησης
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

        <label>
            Κλινική
            <select name="clinic" required>
                <option value="">— Επιλέξτε —</option>
                <?php foreach ($clinics as $name): ?>
                    <option value="<?= e($name) ?>"
                        <?= ($old['clinic'] ?? '') === $name ? 'selected' : '' ?>>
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
    <form method="get">
        <label>
            Κλινική
            <select name="clinic" onchange="this.form.submit()">
                <option value="">Όλες</option>
                <?php foreach ($clinics as $name): ?>
                    <option value="<?= e($name) ?>" <?= $filter === $name ? 'selected' : '' ?>>
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <noscript><button type="submit" class="btn">Φίλτρο</button></noscript>
    </form>

    <!-- Αναζήτηση στον πίνακα (τη χειρίζεται το main.js του Μέλους 3) -->
    <input type="search" class="table-filter" data-target="patients-table"
           placeholder="Αναζήτηση…">

    <?php if (!$patients): ?>
        <p class="muted">Δεν υπάρχουν ασθενείς.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="patients-table">
                <thead>
                    <tr>
                        <th>Κωδικός</th>
                        <th>Ονοματεπώνυμο</th>
                        <th>Ημ. γέννησης</th>
                        <th>Φύλο</th>
                        <th>Κλινική</th>
                        <th>Τηλέφωνο κλινικής</th>
                        <th></th>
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

<?php require 'includes/footer.php'; ?>
