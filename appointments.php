<?php
require __DIR__ . '/config/db.php';          // syndesi me th vasi ($pdo)
require __DIR__ . '/includes/functions.php'; // e(), flash(), csrf_token(), post_string() k.a.

// Listes gia ta dropdown: [id => keimeno pou fainetai]. To FETCH_KEY_PAIR pairnei 1h stili ws kleidi, 2h ws timi.
$patients = $pdo->query(
    "SELECT Id, CONCAT(Id, ' – ', LastName, ' ', FirstName) FROM Patient ORDER BY LastName, FirstName"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$doctors = $pdo->query(
    "SELECT AM, CONCAT(AM, ' – ', LastName, ' ', FirstName, ' (', SpecialtyName, ')') FROM Doctor ORDER BY LastName, FirstName"
)->fetchAll(PDO::FETCH_KEY_PAIR);

// =====================================================================
// 1. XEIRISMOS POST (eisagogi h diagrafi) KAI META REDIRECT
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();                            // aporriptei formes xwris swsto csrf token
    $action = post_string('action');         // 'insert', 'update' h 'delete'

    // Eisagogi kai epeksergasia exoun tous idious elegxous
    if ($action === 'insert' || $action === 'update') {
        $id        = post_string('id');      // mono gia update
        $dateInput = post_string('date');    // to datetime-local stelnei morfi 2026-12-10T09:30
        $reason    = post_string('reason');
        $patientId = post_string('patient');
        $doctorAM  = post_string('doctor');

        // Elegxos ston server (h JavaScript den arkei, o xrhsths mporei na stalei opoiadipote timi)
        $errors = [];

        // Elegxos imerominias: diavazoume tin me createFromFormat kai ti ksanagrafoume.
        // An vgei idia, einai pragmatiki (px. to 2026-02-31 den perna).
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $dateInput);
        if ($dt === false || $dt->format('Y-m-d\TH:i') !== $dateInput) {
            $errors[] = 'Συμπληρώστε έγκυρη ημερομηνία και ώρα.';
        }
        if (mb_strlen($reason) > 100) {      // h aitia einai proairetiki, mexri 100 xaraktires
            $errors[] = 'Η αιτία μπορεί να έχει έως 100 χαρακτήρες.';
        }
        // To isset elegxei oti to id yparxei stis listes (o xrhsths den mporei na grapsei diko tou)
        if (!isset($patients[$patientId])) {
            $errors[] = 'Επιλέξτε ασθενή από τη λίστα.';
        }
        if (!isset($doctors[$doctorAM])) {
            $errors[] = 'Επιλέξτε γιατρό από τη λίστα.';
        }

        // Kratame ta dedomena gia na min xasei o xrhsths ti egrapse
        $oldInput = ['date' => $dateInput, 'reason' => $reason, 'patient' => $patientId, 'doctor' => $doctorAM];

        if ($action === 'update' && !ctype_digit($id)) {
            flash('error', 'Μη έγκυρος κωδικός ραντεβού.');
            redirect('appointments.php');
        }
        // Meta apo lathos stin epeksergasia gyrname sti forma epeksergasias
        $backUrl = $action === 'update' ? 'appointments.php?edit=' . $id : 'appointments.php';

        if ($errors) {
            $_SESSION['appointments_input'] = $oldInput;
            flash('error', implode(' ', $errors));
            redirect($backUrl);
        }

        $values = [
            $dt->format('Y-m-d H:i:s'),              // morfi DATETIME tis MySQL
            $reason === '' ? null : $reason,         // kenh aitia -> NULL
            $patientId,
            $doctorAM,
        ];

        try {
            // Prepared statement: ta ? gemizoun me ta dedomena xwristo apo tin SQL (prostasia apo SQL injection)
            if ($action === 'insert') {
                // To AppointmentId ginetai AUTO_INCREMENT, ara den to stelnoume.
                $stmt = $pdo->prepare(
                    'INSERT INTO Appointment (AppointmentDate, Reason, PatientId, DoctorAM) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute($values);
                flash('success', 'Το ραντεβού προστέθηκε.');
            } else {
                // To AppointmentId (kleidi) den allazei, mono ta ypoloipa
                $stmt = $pdo->prepare(
                    'UPDATE Appointment SET AppointmentDate = ?, Reason = ?, PatientId = ?, DoctorAM = ?
                     WHERE AppointmentId = ?'
                );
                $values[] = $id;
                $stmt->execute($values);
                if ($stmt->rowCount() === 1) {
                    flash('success', 'Το ραντεβού αποθηκεύτηκε.');
                } else {
                    flash('error', 'Το ραντεβού δεν βρέθηκε.');
                }
            }
        } catch (PDOException $ex) {
            $_SESSION['appointments_input'] = $oldInput;
            if ((int) ($ex->errorInfo[1] ?? 0) === 1062) {   // 1062 = UNIQUE(DoctorAM, AppointmentDate)
                flash('error', 'Ο γιατρός έχει ήδη ραντεβού αυτή την ημερομηνία και ώρα.');
            } else {
                flash('error', db_error_message($ex));
            }
            redirect($backUrl);
        }

    } elseif ($action === 'delete') {
        $id = post_string('id');

        if (!ctype_digit($id)) {                 // to id prepei na einai akeraios
            flash('error', 'Μη έγκυρος κωδικός ραντεβού.');
        } else {
            try {
                // Kanenas allos pinakas den deixnei ston Appointment, ara h diagrafi petyxainei panta
                $stmt = $pdo->prepare('DELETE FROM Appointment WHERE AppointmentId = ?');
                $stmt->execute([$id]);
                if ($stmt->rowCount() === 1) {   // rowCount = posses grammes diagraftikan
                    flash('success', 'Το ραντεβού διαγράφηκε.');
                } else {
                    flash('error', 'Το ραντεβού δεν βρέθηκε.');
                }
            } catch (PDOException $ex) {
                flash('error', db_error_message($ex));
            }
        }

    } else {
        flash('error', 'Μη έγκυρη ενέργεια.');
    }

    // Post/Redirect/Get: me to refresh den ksanastelnetai h forma (den ksanaginetai eisagogi)
    redirect('appointments.php');
}

// =====================================================================
// 2. FORTWSI DEDOMENWN GIA TI SELIDA
// =====================================================================
$old = $_SESSION['appointments_input'] ?? [];   // dedomena apo prohgoumeni apotyxia (an yparxoun)
unset($_SESSION['appointments_input']);

// Epeksergasia: to ?edit=5 fortwnei to rantevou 5 sti forma
$editing = null;
$editId = $_GET['edit'] ?? '';
if (is_string($editId) && $editId !== '') {
    $stmt = $pdo->prepare('SELECT AppointmentId, AppointmentDate, Reason, PatientId, DoctorAM FROM Appointment WHERE AppointmentId = ?');
    $stmt->execute([(int) $editId]);
    $editing = $stmt->fetch() ?: null;
    if ($editing === null) {
        flash('error', 'Το ραντεβού δεν βρέθηκε.');
        redirect('appointments.php');
    }
    if (!$old) {                                // xwris lathos prin: deixnoume ta stoixeia tou rantevou
        $old = [
            'date'    => date('Y-m-d\TH:i', strtotime($editing['AppointmentDate'])),   // morfi tou datetime-local
            'reason'  => $editing['Reason'] ?? '',
            'patient' => $editing['PatientId'],
            'doctor'  => (string) $editing['DoctorAM'],
        ];
    }
}

// JOIN stous pinakes Patient kai Doctor gia na deixnoume onomata (kai oxi mono kwdikous)
$rows = $pdo->query(
    'SELECT a.AppointmentId, a.AppointmentDate, a.Reason,
            p.Id AS PatientId, p.LastName AS PLast, p.FirstName AS PFirst,
            d.AM, d.LastName AS DLast, d.FirstName AS DFirst, d.SpecialtyName
     FROM Appointment a
     JOIN Patient p ON p.Id = a.PatientId
     JOIN Doctor d  ON d.AM = a.DoctorAM
     ORDER BY a.AppointmentDate, a.AppointmentId'
)->fetchAll();

// =====================================================================
// 3. EMFANISI
// =====================================================================
$pageTitle = 'Ραντεβού';
$activePage = 'appointments';                  // gia na fainetai epilegmeno sto menu
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2><?= $editing ? 'Επεξεργασία ραντεβού #' . e((string) $editing['AppointmentId']) : 'Νέο ραντεβού' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'insert' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= e((string) $editing['AppointmentId']) ?>">
        <?php endif; ?>
        <label>Ημερομηνία και ώρα
            <input type="datetime-local" name="date" required
                   value="<?= e($old['date'] ?? '') ?>">
        </label>
        <label>Ασθενής
            <select name="patient" required>
                <option value="">Επιλέξτε ασθενή</option>
                <?php foreach ($patients as $id => $label): ?>
                    <option value="<?= e((string) $id) ?>"<?= ($old['patient'] ?? '') === (string) $id ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Γιατρός
            <select name="doctor" required>
                <option value="">Επιλέξτε γιατρό</option>
                <?php foreach ($doctors as $am => $label): ?>
                    <option value="<?= e((string) $am) ?>"<?= ($old['doctor'] ?? '') === (string) $am ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Αιτία (προαιρετική)
            <input type="text" name="reason" maxlength="100"
                   value="<?= e($old['reason'] ?? '') ?>">
        </label>
        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Αποθήκευση' : 'Προσθήκη' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="appointments.php">Ακύρωση</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Ραντεβού (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?>
        <p class="muted">Δεν υπάρχουν ραντεβού.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="appointments-table"
               aria-label="Αναζήτηση ραντεβού" placeholder="Αναζήτηση…">
        <div class="table-wrap">
            <table class="table" id="appointments-table">
                <thead>
                    <tr>
                        <th scope="col">Ημερομηνία</th>
                        <th scope="col">Ασθενής</th>
                        <th scope="col">Γιατρός</th>
                        <th scope="col">Ειδικότητα</th>
                        <th scope="col">Αιτία</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $when = date('d/m/Y H:i', strtotime($row['AppointmentDate'])); ?>
                        <tr>
                            <td><?= e($when) ?></td>
                            <td><?= e($row['PatientId'] . ' – ' . $row['PLast'] . ' ' . $row['PFirst']) ?></td>
                            <td><?= e($row['DLast'] . ' ' . $row['DFirst']) ?></td>
                            <td><?= e($row['SpecialtyName']) ?></td>
                            <td><?= e($row['Reason'] ?? '—') ?></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-secondary" href="appointments.php?edit=<?= e((string) $row['AppointmentId']) ?>">Επεξεργασία</a>
                                    <form method="post" class="delete-form"
                                          data-confirm="Διαγραφή του ραντεβού <?= e($when) ?> (<?= e($row['PLast'] . ' ' . $row['PFirst']) ?>);">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= e((string) $row['AppointmentId']) ?>">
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
