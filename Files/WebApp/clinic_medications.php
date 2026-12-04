<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/functions.php';

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) {
    check_csrf();
}
$clinics = $pdo->query('SELECT Name FROM Clinic ORDER BY Name')->fetchAll(PDO::FETCH_COLUMN);
$medications = $pdo->query(
    'SELECT MedicationId, Name FROM Medication ORDER BY Name, MedicationId'
)->fetchAll(PDO::FETCH_KEY_PAIR);

if ($isPost) {
    $action = $_POST['action'] ?? '';
    $input = [];
    $fields = ['clinic', 'medication', 'quantity'];
    foreach ($fields as $field) {
        $value = $_POST[$field] ?? '';
        $input[$field] = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }

    $clinic = $input['clinic'];
    $medication = filter_var($input['medication'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]);
    $quantity = filter_var($input['quantity'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 2147483647],
    ]);
    $errors = [];

    if (in_array($action, ['insert', 'update', 'delete'], true)) {
        if (!in_array($clinic, $clinics, true)) {
            $errors[] = 'Επιλέξτε κλινική από τη λίστα.';
        }
        if ($medication === false || !array_key_exists($medication, $medications)) {
            $errors[] = 'Επιλέξτε φάρμακο από τη λίστα.';
        }
    }
    if (($action === 'insert' || $action === 'update') && $quantity === false) {
        $errors[] = 'Η ποσότητα πρέπει να είναι ακέραιος αριθμός από 0 έως 2.147.483.647.';
    }
    // Μετά από σφάλμα στην επεξεργασία επιστρέφουμε στη φόρμα επεξεργασίας
    $backUrl = $action === 'update'
        ? 'clinic_medications.php?' . http_build_query(['edit_clinic' => $clinic, 'edit_medication' => $input['medication']])
        : 'clinic_medications.php';

    try {
        if ($errors) {
            flash('error', implode(' ', $errors));
            if ($action === 'insert' || $action === 'update') {
                $_SESSION['clinic_medications_input'] = $input;
            }
            if ($action === 'update') {
                redirect($backUrl);
            }
        } elseif ($action === 'update') {
            // Κλινική και φάρμακο (το σύνθετο κλειδί) δεν αλλάζουν, μόνο η ποσότητα
            $stmt = $pdo->prepare(
                'UPDATE ClinicMedication SET Quantity = ? WHERE ClinicName = ? AND MedicationId = ?'
            );
            $stmt->execute([$quantity, $clinic, $medication]);
            if ($stmt->rowCount() === 1) {
                flash('success', 'Η ποσότητα αποθηκεύτηκε.');
            } else {
                flash('error', 'Η εγγραφή αποθέματος δεν βρέθηκε.');
            }
        } elseif ($action === 'insert') {
            $stmt = $pdo->prepare(
                'INSERT INTO ClinicMedication (ClinicName, MedicationId, Quantity) VALUES (?, ?, ?)'
            );
            $stmt->execute([$clinic, $medication, $quantity]);
            flash('success', 'Το απόθεμα προστέθηκε.');
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM ClinicMedication WHERE ClinicName = ? AND MedicationId = ?');
            $stmt->execute([$clinic, $medication]);
            if ($stmt->rowCount() === 1) {
                flash('success', 'Η εγγραφή αποθέματος διαγράφηκε.');
            } else {
                flash('error', 'Η εγγραφή αποθέματος δεν βρέθηκε.');
            }
        } else {
            flash('error', 'Μη έγκυρη ενέργεια.');
        }
    } catch (PDOException $ex) {
        if ($action === 'insert' || $action === 'update') {
            $_SESSION['clinic_medications_input'] = $input;
        }
        $message = (int) ($ex->errorInfo[1] ?? 0) === 1062
            ? 'Υπάρχει ήδη εγγραφή για αυτό το φάρμακο στην επιλεγμένη κλινική.'
            : db_error_message($ex);
        flash('error', $message);
        if ($action === 'update') {
            redirect($backUrl);
        }
    }

    redirect('clinic_medications.php');
}

$old = $_SESSION['clinic_medications_input'] ?? [];
unset($_SESSION['clinic_medications_input']);

// Επεξεργασία: ?edit_clinic=Kardiologiki&edit_medication=1 φορτώνει την εγγραφή στη φόρμα
$editing = null;
$editClinic = $_GET['edit_clinic'] ?? '';
$editMedication = $_GET['edit_medication'] ?? '';
if (is_string($editClinic) && is_string($editMedication) && $editClinic !== '') {
    $stmt = $pdo->prepare(
        'SELECT ClinicName, MedicationId, Quantity FROM ClinicMedication
         WHERE ClinicName = ? AND MedicationId = ?'
    );
    $stmt->execute([$editClinic, (int) $editMedication]);
    $editing = $stmt->fetch() ?: null;
    if ($editing === null) {
        flash('error', 'Η εγγραφή αποθέματος δεν βρέθηκε.');
        redirect('clinic_medications.php');
    }
    if (!$old) {
        $old = [
            'clinic'     => $editing['ClinicName'],
            'medication' => (string) $editing['MedicationId'],
            'quantity'   => (string) $editing['Quantity'],
        ];
    }
}
// Φίλτρο ?low=1: μόνο όσα έχουν ποσότητα κάτω από το όριο LOW_STOCK
$lowOnly = ($_GET['low'] ?? '') === '1';
$stmt = $pdo->prepare(
    'SELECT cm.ClinicName, cm.MedicationId, m.Name AS MedicationName, cm.Quantity
     FROM ClinicMedication cm
     JOIN Medication m ON m.MedicationId = cm.MedicationId'
    . ($lowOnly ? ' WHERE cm.Quantity < ?' : '') . '
     ORDER BY cm.ClinicName, m.Name, cm.MedicationId'
);
$stmt->execute($lowOnly ? [LOW_STOCK] : []);
$rows = $stmt->fetchAll();

$pageTitle = 'Απόθεμα φαρμάκων ανά κλινική';
$activePage = 'clinic_medications';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2><?= $editing ? 'Επεξεργασία αποθέματος' : 'Νέα εγγραφή αποθέματος' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'insert' ?>">
        <?php if ($editing): ?>
        <!-- Στην επεξεργασία κλινική και φάρμακο (το κλειδί) δεν αλλάζουν -->
        <label>Κλινική
            <input type="text" name="clinic" readonly value="<?= e($old['clinic']) ?>">
        </label>
        <label>Φάρμακο
            <input type="hidden" name="medication" value="<?= e($old['medication']) ?>">
            <input type="text" readonly value="<?= e(($medications[(int) $old['medication']] ?? '') . ' (#' . $old['medication'] . ')') ?>">
        </label>
        <?php else: ?>
        <label>Κλινική
            <select name="clinic" required>
                <option value="">Επιλέξτε κλινική</option>
                <?php foreach ($clinics as $clinic): ?>
                    <option value="<?= e($clinic) ?>"<?= ($old['clinic'] ?? '') === $clinic ? ' selected' : '' ?>>
                        <?= e($clinic) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Φάρμακο
            <select name="medication" required>
                <option value="">Επιλέξτε φάρμακο</option>
                <?php foreach ($medications as $id => $name): ?>
                    <option value="<?= e($id) ?>"<?= ($old['medication'] ?? '') === (string) $id ? ' selected' : '' ?>>
                        <?= e($name . ' (#' . $id . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php endif; ?>
        <label>Ποσότητα
            <input type="number" name="quantity" min="0" max="2147483647" step="1" required
                   value="<?= e($old['quantity'] ?? '') ?>">
        </label>
        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Αποθήκευση' : 'Προσθήκη' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="clinic_medications.php">Ακύρωση</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Εγγραφές (<?= count($rows) ?>)</h2>

    <!-- Αναζήτηση και κουμπί φίλτρων (GET ?low=1) -->
    <div class="table-toolbar">
        <?php if ($rows): ?>
            <input type="search" class="table-filter" data-target="clinic_medications-table"
                   aria-label="Αναζήτηση στις εγγραφές" placeholder="Αναζήτηση…">
        <?php endif; ?>
        <details class="filter-menu">
            <summary class="filter-btn" title="Φίλτρα" aria-label="Φίλτρα">
                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18l-7 8.5V19l-4 2v-7.5z"/></svg>
                <?php if ($lowOnly): ?><span class="filter-count">1</span><?php endif; ?>
            </summary>
            <div class="filter-panel">
                <div class="filter-panel-head">
                    <strong>Φίλτρα</strong>
                    <?php if ($lowOnly): ?><a href="clinic_medications.php">Επαναφορά</a><?php endif; ?>
                </div>
                <form method="get">
                    <label class="filter-check">
                        <input type="checkbox" name="low" value="1"<?= $lowOnly ? ' checked' : '' ?> onchange="this.form.submit()">
                        Μόνο χαμηλό απόθεμα (κάτω από <?= LOW_STOCK ?>)
                    </label>
                    <noscript><button type="submit" class="btn">Φίλτρο</button></noscript>
                </form>
            </div>
        </details>
    </div>

    <?php if (!$rows): ?>
        <p class="muted"><?= $lowOnly ? 'Κανένα φάρμακο δεν έχει χαμηλό απόθεμα.' : 'Δεν υπάρχουν εγγραφές.' ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="clinic_medications-table">
                <thead>
                    <tr>
                        <th scope="col">Κλινική</th>
                        <th scope="col">Φάρμακο</th>
                        <th scope="col">Ποσότητα</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['ClinicName']) ?></td>
                            <td><?= e($row['MedicationName']) ?></td>
                            <td data-sort="<?= (int) $row['Quantity'] ?>">
                                <?php if ((int) $row['Quantity'] === 0): ?>
                                    <span class="badge badge-danger">Εξαντλήθηκε</span>
                                <?php elseif ((int) $row['Quantity'] < LOW_STOCK): ?>
                                    <span class="badge badge-danger" title="Χαμηλό απόθεμα"><?= (int) $row['Quantity'] ?> · χαμηλό</span>
                                <?php else: ?>
                                    <span class="badge badge-success"><?= (int) $row['Quantity'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-secondary" href="clinic_medications.php?<?= e(http_build_query(['edit_clinic' => $row['ClinicName'], 'edit_medication' => $row['MedicationId']])) ?>">Επεξεργασία</a>
                                    <form method="post" class="delete-form">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="clinic" value="<?= e($row['ClinicName']) ?>">
                                        <input type="hidden" name="medication" value="<?= e($row['MedicationId']) ?>">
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
