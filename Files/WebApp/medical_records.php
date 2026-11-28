<?php
// =====================================================================
// Ιατρικοί φάκελοι: εμφάνιση, εισαγωγή, διαγραφή στον πίνακα MedicalRecord
// Σχέση 1:1 με τον Patient (UNIQUE PatientId) και μοναδικός ΑΜΚΑ.
// (Μέλος 1)
// =====================================================================

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/functions.php';

const BLOOD_TYPES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];   // όπως το ENUM

// Ασθενείς ΧΩΡΙΣ φάκελο (LEFT JOIN + IS NULL): μόνο αυτοί μπορούν να πάρουν νέο
// φάκελο, αφού κάθε ασθενής έχει το πολύ έναν. Κλειδί: Id, τιμή: η γραμμή.
$withoutRecord = [];
foreach ($pdo->query(
    'SELECT p.Id, p.LastName, p.FirstName, p.DateOfBirth
     FROM Patient p
     LEFT JOIN MedicalRecord m ON m.PatientId = p.Id
     WHERE m.RecordId IS NULL
     ORDER BY p.LastName, p.FirstName'
) as $row) {
    $withoutRecord[$row['Id']] = $row;
}


// ---------------------------------------------------------------------
// 1. Χειρισμός POST (εισαγωγή ή διαγραφή) και redirect
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post_string('action');

    // ---------- Εισαγωγή ----------
    if ($action === 'insert') {
        $input = [
            'patient' => post_string('patient'),
            'amka'    => post_string('amka'),
            'created' => post_string('created'),
            'blood'   => post_string('blood'),
        ];

        $errors = [];
        $patient = $withoutRecord[$input['patient']] ?? null;
        if ($patient === null) {
            $errors[] = 'Επιλέξτε ασθενή χωρίς φάκελο από τη λίστα.';
        }
        if (!preg_match('/^\d{11}$/', $input['amka'])) {
            $errors[] = 'Ο ΑΜΚΑ πρέπει να έχει ακριβώς 11 ψηφία.';
        }
        $date = DateTime::createFromFormat('!Y-m-d', $input['created']);
        if (!$date || $date->format('Y-m-d') !== $input['created']) {
            $errors[] = 'Η ημερομηνία δημιουργίας δεν είναι έγκυρη.';
        } elseif ($input['created'] > date('Y-m-d')) {
            $errors[] = 'Η ημερομηνία δημιουργίας δεν μπορεί να είναι στο μέλλον.';
        } elseif ($patient !== null && $input['created'] < $patient['DateOfBirth']) {
            $errors[] = 'Η ημερομηνία δημιουργίας δεν μπορεί να είναι πριν τη γέννηση του ασθενή.';
        }
        if (!in_array($input['blood'], BLOOD_TYPES, true)) {
            $errors[] = 'Επιλέξτε ομάδα αίματος.';
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            $_SESSION['medical_records_input'] = $input;
        } else {
            try {
                // Το RecordId δίνεται αυτόματα (AUTO_INCREMENT)
                $stmt = $pdo->prepare(
                    'INSERT INTO MedicalRecord (AMKA, CreationDate, BloodType, PatientId)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$input['amka'], $input['created'], $input['blood'], $input['patient']]);
                flash('success', 'Ο φάκελος του ασθενή ' . $input['patient'] . ' δημιουργήθηκε.');
            } catch (PDOException $ex) {
                $_SESSION['medical_records_input'] = $input;
                // 1062: είτε ο ΑΜΚΑ υπάρχει ήδη, είτε ο ασθενής έχει ήδη φάκελο
                if ((int) ($ex->errorInfo[1] ?? 0) === 1062) {
                    $message = str_contains($ex->errorInfo[2] ?? '', 'AMKA')
                        ? 'Ο ΑΜΚΑ ' . $input['amka'] . ' ανήκει ήδη σε άλλον φάκελο.'
                        : 'Ο ασθενής έχει ήδη ιατρικό φάκελο.';
                } else {
                    $message = db_error_message($ex);
                }
                flash('error', $message);
            }
        }

    // ---------- Διαγραφή ----------
    } elseif ($action === 'delete') {
        $recordId = filter_var(post_string('record'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($recordId === false) {
            flash('error', 'Ο φάκελος δεν βρέθηκε.');
        } else {
            try {
                // Κανένας πίνακας δεν δείχνει στον MedicalRecord, άρα η διαγραφή δεν μπλοκάρεται
                $stmt = $pdo->prepare('DELETE FROM MedicalRecord WHERE RecordId = ?');
                $stmt->execute([$recordId]);
                if ($stmt->rowCount() === 1) {
                    flash('success', "Ο φάκελος #$recordId διαγράφηκε.");
                } else {
                    flash('error', 'Ο φάκελος δεν βρέθηκε.');
                }
            } catch (PDOException $ex) {
                flash('error', db_error_message($ex));
            }
        }

    } else {
        flash('error', 'Μη έγκυρη ενέργεια.');
    }

    redirect('medical_records.php');
}


// ---------------------------------------------------------------------
// 2. Φόρτωση δεδομένων
// ---------------------------------------------------------------------
$records = $pdo->query(
    'SELECT m.RecordId, m.AMKA, m.CreationDate, m.BloodType,
            p.Id AS PatientId, p.LastName, p.FirstName
     FROM MedicalRecord m
     JOIN Patient p ON p.Id = m.PatientId
     ORDER BY p.LastName, p.FirstName'
)->fetchAll();

$old = $_SESSION['medical_records_input'] ?? [];
unset($_SESSION['medical_records_input']);


// ---------------------------------------------------------------------
// 3. Εμφάνιση
// ---------------------------------------------------------------------
$pageTitle  = 'Ιατρικοί φάκελοι';
$activePage = 'medical_records';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2>Νέος φάκελος</h2>

    <?php if (!$withoutRecord): ?>
        <p class="muted">
            Όλοι οι ασθενείς έχουν ήδη ιατρικό φάκελο.
            Προσθέστε πρώτα νέο ασθενή στο <a href="patients.php">Μητρώο Ασθενών</a>.
        </p>
    <?php else: ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="insert">

            <label>Ασθενής (χωρίς φάκελο)
                <select name="patient" required>
                    <option value="">Επιλέξτε ασθενή</option>
                    <?php foreach ($withoutRecord as $id => $p): ?>
                        <option value="<?= e($id) ?>"<?= ($old['patient'] ?? '') === $id ? ' selected' : '' ?>>
                            <?= e($id . ' – ' . $p['LastName'] . ' ' . $p['FirstName']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>ΑΜΚΑ
                <input type="text" name="amka" required inputmode="numeric"
                       pattern="[0-9]{11}" maxlength="11" title="11 ψηφία"
                       value="<?= e($old['amka'] ?? '') ?>">
            </label>

            <label>Ημερομηνία δημιουργίας
                <input type="date" name="created" required max="<?= date('Y-m-d') ?>"
                       value="<?= e($old['created'] ?? date('Y-m-d')) ?>">
            </label>

            <label>Ομάδα αίματος
                <select name="blood" required>
                    <option value="">Επιλέξτε</option>
                    <?php foreach (BLOOD_TYPES as $type): ?>
                        <option value="<?= e($type) ?>"<?= ($old['blood'] ?? '') === $type ? ' selected' : '' ?>>
                            <?= e($type) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <button type="submit" class="btn">Δημιουργία</button>
        </form>
    <?php endif; ?>
</section>


<section class="card">
    <h2>Φάκελοι (<?= count($records) ?>)</h2>
    <p class="muted">
        Κάθε ασθενής έχει το πολύ έναν φάκελο. Αν διαγραφεί ο φάκελος, ο ασθενής
        μπορεί πλέον να διαγραφεί από το μητρώο (αν δεν έχει ραντεβού).
    </p>

    <?php if (!$records): ?>
        <p class="muted">Δεν υπάρχουν φάκελοι.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="medical_records-table"
               aria-label="Αναζήτηση στους φακέλους" placeholder="Αναζήτηση…">
        <div class="table-wrap">
            <table class="table" id="medical_records-table">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Ασθενής</th>
                        <th scope="col">ΑΜΚΑ</th>
                        <th scope="col">Ημ. δημιουργίας</th>
                        <th scope="col">Ομάδα αίματος</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $r): ?>
                        <tr>
                            <td><?= (int) $r['RecordId'] ?></td>
                            <td><?= e($r['PatientId'] . ' – ' . $r['LastName'] . ' ' . $r['FirstName']) ?></td>
                            <td><?= e($r['AMKA']) ?></td>
                            <td><?= e(date('d/m/Y', strtotime($r['CreationDate']))) ?></td>
                            <td><?= e($r['BloodType']) ?></td>
                            <td>
                                <form method="post" class="delete-form">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="record" value="<?= (int) $r['RecordId'] ?>">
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
