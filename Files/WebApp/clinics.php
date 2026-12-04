<?php
// =====================================================================
// Κλινικές: εμφάνιση, εισαγωγή, διαγραφή στον πίνακα Clinic
// (Μέλος 1)
// =====================================================================

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/functions.php';


// ---------------------------------------------------------------------
// 1. Χειρισμός POST (εισαγωγή, επεξεργασία ή διαγραφή) και redirect
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post_string('action');

    // ---------- Εισαγωγή ή επεξεργασία (ίδια φόρμα, ίδιοι έλεγχοι) ----------
    if ($action === 'insert' || $action === 'update') {
        $input = [
            'name'       => post_string('name'),
            'area'       => post_string('area'),
            'phone'      => post_string('phone'),
            'email'      => post_string('email'),
            'year'       => post_string('year'),
            'supervisor' => post_string('supervisor'),
        ];

        $area = filter_var(str_replace(',', '.', $input['area']), FILTER_VALIDATE_FLOAT);
        // Ο τύπος YEAR της MariaDB δέχεται έτη από 1901 έως 2155
        $year = filter_var($input['year'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1901, 'max_range' => (int) date('Y')],
        ]);

        $errors = [];
        if ($input['name'] === '' || mb_strlen($input['name']) > 50) {
            $errors[] = 'Το όνομα της κλινικής είναι υποχρεωτικό (έως 50 χαρακτήρες).';
        }
        if ($area === false || $area <= 0 || $area > 100000) {
            $errors[] = 'Το εμβαδόν πρέπει να είναι θετικός αριθμός (τ.μ.).';
        }
        if (!preg_match('/^\d{10}$/', $input['phone'])) {
            $errors[] = 'Το τηλέφωνο πρέπει να έχει 10 ψηφία.';
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || strlen($input['email']) > 100) {
            $errors[] = 'Το email δεν είναι έγκυρο.';
        }
        if ($year === false) {
            $errors[] = 'Το έτος κατασκευής πρέπει να είναι από 1901 έως ' . date('Y') . '.';
        }
        if ($input['supervisor'] === '' || mb_strlen($input['supervisor']) > 50) {
            $errors[] = 'Ο υπεύθυνος είναι υποχρεωτικός (έως 50 χαρακτήρες).';
        }

        $editUrl = 'clinics.php?edit=' . urlencode($input['name']);

        if ($errors) {
            flash('error', implode(' ', $errors));
            $_SESSION['clinics_input'] = $input;
            if ($action === 'update') {
                redirect($editUrl);
            }
        } elseif ($action === 'update') {
            // Το όνομα (πρωτεύον κλειδί) δεν αλλάζει: σε αυτό δείχνουν ασθενείς, γιατροί, δωμάτια
            try {
                $stmt = $pdo->prepare(
                    'UPDATE Clinic
                     SET Area = ?, Phone = ?, Email = ?, YearBuilt = ?, SupervisorName = ?
                     WHERE Name = ?'
                );
                $stmt->execute([
                    $area, $input['phone'], $input['email'],
                    $year, $input['supervisor'], $input['name'],
                ]);
                if ($stmt->rowCount() === 1) {
                    flash('success', 'Τα στοιχεία της κλινικής ' . $input['name'] . ' αποθηκεύτηκαν.');
                } else {
                    flash('error', 'Η κλινική δεν βρέθηκε.');
                }
            } catch (PDOException $ex) {
                $_SESSION['clinics_input'] = $input;
                flash('error', db_error_message($ex));
                redirect($editUrl);
            }
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO Clinic (Name, Area, Phone, Email, YearBuilt, SupervisorName)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $input['name'], $area, $input['phone'],
                    $input['email'], $year, $input['supervisor'],
                ]);
                flash('success', 'Η κλινική ' . $input['name'] . ' προστέθηκε.');
            } catch (PDOException $ex) {
                $_SESSION['clinics_input'] = $input;
                $message = (int) ($ex->errorInfo[1] ?? 0) === 1062
                    ? 'Υπάρχει ήδη κλινική με όνομα ' . $input['name'] . '.'
                    : db_error_message($ex);
                flash('error', $message);
            }
        }

    // ---------- Διαγραφή ----------
    } elseif ($action === 'delete') {
        $name = post_string('name');
        try {
            // Το απόθεμα φαρμάκων (ClinicMedication) σβήνεται αυτόματα: ON DELETE CASCADE
            $stmt = $pdo->prepare('DELETE FROM Clinic WHERE Name = ?');
            $stmt->execute([$name]);
            if ($stmt->rowCount() === 1) {
                flash('success', "Η κλινική $name διαγράφηκε μαζί με το απόθεμα φαρμάκων της.");
            } else {
                flash('error', 'Η κλινική δεν βρέθηκε.');
            }
        } catch (PDOException $ex) {
            // 1451: η κλινική έχει ασθενείς, γιατρούς ή δωμάτια (ξένα κλειδιά χωρίς CASCADE)
            $message = (int) ($ex->errorInfo[1] ?? 0) === 1451
                ? "Η κλινική $name δεν μπορεί να διαγραφεί επειδή έχει ασθενείς, γιατρούς ή δωμάτια."
                : db_error_message($ex);
            flash('error', $message);
        }

    } else {
        flash('error', 'Μη έγκυρη ενέργεια.');
    }

    redirect('clinics.php');
}


// ---------------------------------------------------------------------
// 2. Φόρτωση δεδομένων
// Τα πλήθη δείχνουν από πριν ποιες κλινικές δεν μπορούν να διαγραφούν.
// ---------------------------------------------------------------------
$clinics = $pdo->query(
    'SELECT c.Name, c.Area, c.Phone, c.Email, c.YearBuilt, c.SupervisorName,
            (SELECT COUNT(*) FROM Patient p WHERE p.ClinicName = c.Name) AS Patients,
            (SELECT COUNT(*) FROM Doctor d  WHERE d.ClinicName = c.Name) AS Doctors,
            (SELECT COUNT(*) FROM Room r    WHERE r.ClinicName = c.Name) AS Rooms
     FROM Clinic c
     ORDER BY c.Name'
)->fetchAll();

// Επεξεργασία: ?edit=Kardiologiki φορτώνει την κλινική στη φόρμα
$editing = null;
$editName = $_GET['edit'] ?? '';
if (is_string($editName) && $editName !== '') {
    foreach ($clinics as $c) {
        if ($c['Name'] === $editName) {
            $editing = $c;
            break;
        }
    }
    if ($editing === null) {
        flash('error', 'Η κλινική δεν βρέθηκε.');
        redirect('clinics.php');
    }
}

// Τιμές της φόρμας: πρώτα ό,τι στάλθηκε πριν από σφάλμα, αλλιώς η κλινική που επεξεργαζόμαστε
$old = $_SESSION['clinics_input'] ?? [];
unset($_SESSION['clinics_input']);
if (!$old && $editing !== null) {
    $old = [
        'name'       => $editing['Name'],
        'area'       => $editing['Area'],
        'phone'      => $editing['Phone'],
        'email'      => $editing['Email'],
        'year'       => (string) $editing['YearBuilt'],
        'supervisor' => $editing['SupervisorName'],
    ];
}


// ---------------------------------------------------------------------
// 3. Εμφάνιση
// ---------------------------------------------------------------------
$pageTitle  = 'Κλινικές';
$activePage = 'clinics';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2><?= $editing ? 'Επεξεργασία κλινικής ' . e($editing['Name']) : 'Νέα κλινική' ?></h2>

    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'insert' ?>">

        <label>Όνομα
            <!-- Στην επεξεργασία το όνομα δεν αλλάζει (readonly) -->
            <input type="text" name="name" required maxlength="50" pattern=".*\S.*"
                   value="<?= e($old['name'] ?? '') ?>"<?= $editing ? ' readonly' : '' ?>>
        </label>

        <label>Εμβαδόν (τ.μ.)
            <input type="number" name="area" required min="0.01" max="100000" step="0.01"
                   value="<?= e($old['area'] ?? '') ?>">
        </label>

        <label>Τηλέφωνο
            <input type="tel" name="phone" required pattern="[0-9]{10}" maxlength="10"
                   title="10 ψηφία" placeholder="2310000000"
                   value="<?= e($old['phone'] ?? '') ?>">
        </label>

        <label>Email
            <input type="email" name="email" required maxlength="100"
                   value="<?= e($old['email'] ?? '') ?>">
        </label>

        <label>Έτος κατασκευής
            <input type="number" name="year" required min="1901" max="<?= date('Y') ?>" step="1"
                   value="<?= e($old['year'] ?? '') ?>">
        </label>

        <label>Υπεύθυνος
            <input type="text" name="supervisor" required maxlength="50" pattern=".*\S.*"
                   value="<?= e($old['supervisor'] ?? '') ?>">
        </label>

        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Αποθήκευση' : 'Προσθήκη' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="clinics.php">Ακύρωση</a>
            <?php endif; ?>
        </div>
    </form>
</section>


<section class="card">
    <h2>Κλινικές (<?= count($clinics) ?>)</h2>
    <p class="muted">
        Κλινική με ασθενείς, γιατρούς ή δωμάτια δεν διαγράφεται.
        Η διαγραφή κλινικής αφαιρεί αυτόματα και το απόθεμα φαρμάκων της.
    </p>

    <?php if (!$clinics): ?>
        <p class="muted">Δεν υπάρχουν κλινικές.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="clinics-table"
               aria-label="Αναζήτηση στις κλινικές" placeholder="Αναζήτηση…">
        <div class="table-wrap">
            <table class="table" id="clinics-table">
                <thead>
                    <tr>
                        <th scope="col">Όνομα</th>
                        <th scope="col">Εμβαδόν</th>
                        <th scope="col">Τηλέφωνο</th>
                        <th scope="col">Email</th>
                        <th scope="col">Έτος</th>
                        <th scope="col">Υπεύθυνος</th>
                        <th scope="col">Ασθενείς</th>
                        <th scope="col">Γιατροί</th>
                        <th scope="col">Δωμάτια</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clinics as $c): ?>
                        <tr>
                            <td><?= e($c['Name']) ?></td>
                            <td><?= e(number_format((float) $c['Area'], 2, ',', '.')) ?> τ.μ.</td>
                            <td><?= e($c['Phone']) ?></td>
                            <td><?= e($c['Email']) ?></td>
                            <td><?= e((string) $c['YearBuilt']) ?></td>
                            <td><?= e($c['SupervisorName']) ?></td>
                            <td><?= (int) $c['Patients'] ?></td>
                            <td><?= (int) $c['Doctors'] ?></td>
                            <td><?= (int) $c['Rooms'] ?></td>
                            <td>
                                <div class="row-actions">
                                <a class="btn btn-secondary" href="clinics.php?edit=<?= e(urlencode($c['Name'])) ?>">Επεξεργασία</a>
                                <form method="post" class="delete-form"
                                      data-confirm="Διαγραφή της κλινικής <?= e($c['Name']) ?>; Θα αφαιρεθεί και το απόθεμα φαρμάκων της.">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="name" value="<?= e($c['Name']) ?>">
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
