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

    if ($action === 'insert' || $action === 'delete') {
        if (!in_array($clinic, $clinics, true)) {
            $errors[] = 'Επιλέξτε κλινική από τη λίστα.';
        }
        if ($medication === false || !array_key_exists($medication, $medications)) {
            $errors[] = 'Επιλέξτε φάρμακο από τη λίστα.';
        }
    }
    if ($action === 'insert' && $quantity === false) {
        $errors[] = 'Η ποσότητα πρέπει να είναι ακέραιος αριθμός από 0 έως 2.147.483.647.';
    }

    try {
        if ($errors) {
            flash('error', implode(' ', $errors));
            if ($action === 'insert') {
                $_SESSION['clinic_medications_input'] = $input;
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
        if ($action === 'insert') {
            $_SESSION['clinic_medications_input'] = $input;
        }
        $message = (int) ($ex->errorInfo[1] ?? 0) === 1062
            ? 'Υπάρχει ήδη εγγραφή για αυτό το φάρμακο στην επιλεγμένη κλινική.'
            : db_error_message($ex);
        flash('error', $message);
    }

    redirect('clinic_medications.php');
}

$old = $_SESSION['clinic_medications_input'] ?? [];
unset($_SESSION['clinic_medications_input']);
$rows = $pdo->query(
    'SELECT cm.ClinicName, cm.MedicationId, m.Name AS MedicationName, cm.Quantity
     FROM ClinicMedication cm
     JOIN Medication m ON m.MedicationId = cm.MedicationId
     ORDER BY cm.ClinicName, m.Name, cm.MedicationId'
)->fetchAll();

$pageTitle = 'Απόθεμα φαρμάκων ανά κλινική';
$activePage = 'clinic_medications';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2>Νέα εγγραφή αποθέματος</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="insert">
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
        <label>Ποσότητα
            <input type="number" name="quantity" min="0" max="2147483647" step="1" required
                   value="<?= e($old['quantity'] ?? '') ?>">
        </label>
        <button type="submit" class="btn">Προσθήκη</button>
    </form>
</section>

<section class="card">
    <h2>Εγγραφές (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?>
        <p class="muted">Δεν υπάρχουν εγγραφές.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="clinic_medications-table"
               aria-label="Αναζήτηση στις εγγραφές" placeholder="Αναζήτηση…">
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
                            <td><?= e($row['Quantity']) ?></td>
                            <td>
                                <form method="post" class="delete-form">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="clinic" value="<?= e($row['ClinicName']) ?>">
                                    <input type="hidden" name="medication" value="<?= e($row['MedicationId']) ?>">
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
