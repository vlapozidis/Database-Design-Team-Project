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


// Ένας φάκελος μαζί με τα στοιχεία του ασθενή του (για την επεξεργασία)
function find_record(PDO $pdo, string $recordId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT m.RecordId, m.AMKA, m.CreationDate, m.BloodType,
                p.Id AS PatientId, p.LastName, p.FirstName, p.DateOfBirth
         FROM MedicalRecord m
         JOIN Patient p ON p.Id = m.PatientId
         WHERE m.RecordId = ?'
    );
    $stmt->execute([(int) $recordId]);
    return $stmt->fetch() ?: null;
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
            'record'  => post_string('record'),
            'patient' => post_string('patient'),
            'amka'    => post_string('amka'),
            'created' => post_string('created'),
            'blood'   => post_string('blood'),
        ];

        $errors = [];
        if ($action === 'update') {
            // Στην επεξεργασία ο ασθενής δεν αλλάζει: παίρνουμε τον ασθενή του φακέλου
            $record = find_record($pdo, $input['record']);
            if ($record === null) {
                flash('error', 'Ο φάκελος δεν βρέθηκε.');
                redirect('medical_records.php');
            }
            $patient = $record;
            $input['patient'] = $record['PatientId'];
        } else {
            $patient = $withoutRecord[$input['patient']] ?? null;
            if ($patient === null) {
                $errors[] = 'Επιλέξτε ασθενή χωρίς φάκελο από τη λίστα.';
            }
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

        $editUrl = 'medical_records.php?edit=' . urlencode($input['record']);

        if ($errors) {
            flash('error', implode(' ', $errors));
            $_SESSION['medical_records_input'] = $input;
            if ($action === 'update') {
                redirect($editUrl);
            }
        } elseif ($action === 'update') {
            try {
                $stmt = $pdo->prepare(
                    'UPDATE MedicalRecord SET AMKA = ?, CreationDate = ?, BloodType = ?
                     WHERE RecordId = ?'
                );
                $stmt->execute([$input['amka'], $input['created'], $input['blood'], (int) $input['record']]);
                flash('success', 'Ο φάκελος #' . (int) $input['record'] . ' αποθηκεύτηκε.');
            } catch (PDOException $ex) {
                $_SESSION['medical_records_input'] = $input;
                // 1062: ο νέος ΑΜΚΑ ανήκει ήδη σε άλλον φάκελο (UNIQUE)
                flash('error', (int) ($ex->errorInfo[1] ?? 0) === 1062
                    ? 'Ο ΑΜΚΑ ' . $input['amka'] . ' ανήκει ήδη σε άλλον φάκελο.'
                    : db_error_message($ex));
                redirect($editUrl);
            }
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

// Επεξεργασία: ?edit=3 φορτώνει τον φάκελο 3 στη φόρμα
$editing = null;
$editId = $_GET['edit'] ?? '';
if (is_string($editId) && $editId !== '') {
    $editing = find_record($pdo, $editId);
    if ($editing === null) {
        flash('error', 'Ο φάκελος δεν βρέθηκε.');
        redirect('medical_records.php');
    }
}

// Τιμές της φόρμας: πρώτα ό,τι στάλθηκε πριν από σφάλμα, αλλιώς ο φάκελος που επεξεργαζόμαστε
$old = $_SESSION['medical_records_input'] ?? [];
unset($_SESSION['medical_records_input']);
if (!$old && $editing !== null) {
    $old = [
        'record'  => (string) $editing['RecordId'],
        'patient' => $editing['PatientId'],
        'amka'    => $editing['AMKA'],
        'created' => $editing['CreationDate'],
        'blood'   => $editing['BloodType'],
    ];
}


// ---------------------------------------------------------------------
// 3. Εμφάνιση
// ---------------------------------------------------------------------
$pageTitle  = 'Ιατρικοί φάκελοι';
$activePage = 'medical_records';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2><?= $editing ? 'Επεξεργασία φακέλου #' . (int) $editing['RecordId'] : 'Νέος φάκελος' ?></h2>

    <?php if (!$withoutRecord && !$editing): ?>
        <!-- Το κρυφό πεδίο κρατάει την καρτέλα "Νέος φάκελος" και όταν δεν υπάρχει φόρμα -->
        <input type="hidden" name="action" value="insert">
        <p class="muted">
            Όλοι οι ασθενείς έχουν ήδη ιατρικό φάκελο.
            Κάθε ασθενής έχει το πολύ έναν φάκελο, οπότε προσθέστε πρώτα νέο ασθενή.
        </p>
        <a class="btn btn-create" href="patients.php#new">Νέος ασθενής</a>
    <?php else: ?>
        <form method="post" class="form-grid">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'insert' ?>">

            <?php if ($editing): ?>
                <!-- Στην επεξεργασία ο ασθενής δεν αλλάζει -->
                <input type="hidden" name="record" value="<?= (int) $editing['RecordId'] ?>">
                <label>Ασθενής
                    <input type="text" readonly
                           value="<?= e($editing['PatientId'] . ' – ' . $editing['LastName'] . ' ' . $editing['FirstName']) ?>">
                </label>
            <?php else: ?>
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
            <?php endif; ?>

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

            <div class="form-actions">
                <button type="submit" class="btn"><?= $editing ? 'Αποθήκευση' : 'Δημιουργία' ?></button>
                <?php if ($editing): ?>
                    <a class="btn btn-secondary" href="medical_records.php">Ακύρωση</a>
                <?php endif; ?>
            </div>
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
                            <td><span class="badge badge-danger"><?= e($r['BloodType']) ?></span></td>
                            <td>
                                <div class="row-actions">
                                <a class="btn btn-secondary" href="medical_records.php?edit=<?= (int) $r['RecordId'] ?>">Επεξεργασία</a>
                                <form method="post" class="delete-form">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="record" value="<?= (int) $r['RecordId'] ?>">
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
