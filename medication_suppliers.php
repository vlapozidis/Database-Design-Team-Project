<?php
require __DIR__ . '/config/db.php';          // syndesi me th vasi ($pdo)
require __DIR__ . '/includes/functions.php'; // e(), flash(), csrf_token(), post_string() k.a.

// Listes gia ta dropdown: [id => onoma]. To FETCH_KEY_PAIR pairnei 1h stili ws kleidi kai 2h ws timi.
$medications = $pdo->query('SELECT MedicationId, Name FROM Medication ORDER BY Name')
                   ->fetchAll(PDO::FETCH_KEY_PAIR);
$suppliers   = $pdo->query('SELECT SupplierId, CompanyName FROM Supplier ORDER BY CompanyName')
                   ->fetchAll(PDO::FETCH_KEY_PAIR);

// =====================================================================
// 1. XEIRISMOS POST (eisagogi h diagrafi) KAI META REDIRECT
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();                            // aporriptei formes xwris swsto csrf token
    $action = post_string('action');         // 'insert', 'update' h 'delete'
    $medId  = post_string('medication');     // to MedicationId
    $supId  = post_string('supplier');       // to SupplierId

    // Eisagogi kai epeksergasia exoun tous idious elegxous
    if ($action === 'insert' || $action === 'update') {
        // Stin epeksergasia: to palio zevgari (poia grammi allazoume)
        $origMed = post_string('orig_medication');
        $origSup = post_string('orig_supplier');
        if ($action === 'update' && (!ctype_digit($origMed) || !ctype_digit($origSup))) {
            flash('error', 'Μη έγκυρη σύνδεση.');
            redirect('medication_suppliers.php');
        }
        // Meta apo lathos stin epeksergasia gyrname sti forma epeksergasias
        $backUrl = $action === 'update'
            ? 'medication_suppliers.php?' . http_build_query(['edit_medication' => $origMed, 'edit_supplier' => $origSup])
            : 'medication_suppliers.php';

        // To isset elegxei oti to id yparxei stis listes (o xrhsths den mporei na grapsei diko tou)
        if (!isset($medications[$medId]) || !isset($suppliers[$supId])) {
            $_SESSION['medication_suppliers_input'] = ['medication' => $medId, 'supplier' => $supId];
            flash('error', 'Επιλέξτε φάρμακο και προμηθευτή από τις λίστες.');
            redirect($backUrl);
        }

        try {
            // Prepared statement: ta ? gemizoun me ta dedomena xwristo apo tin SQL (prostasia apo SQL injection)
            if ($action === 'insert') {
                $stmt = $pdo->prepare('INSERT INTO MedicationSupplier (MedicationId, SupplierId) VALUES (?, ?)');
                $stmt->execute([$medId, $supId]);
                flash('success', 'Η σύνδεση προστέθηκε.');
            } else {
                // Edw to kleidi EINAI oi dyo stiles kai kanenas pinakas den deixnei ston MedicationSupplier,
                // ara mporoume na allaksoume to zevgari
                $stmt = $pdo->prepare(
                    'UPDATE MedicationSupplier SET MedicationId = ?, SupplierId = ?
                     WHERE MedicationId = ? AND SupplierId = ?'
                );
                $stmt->execute([$medId, $supId, $origMed, $origSup]);
                if ($stmt->rowCount() === 1) {
                    flash('success', 'Η σύνδεση αποθηκεύτηκε.');
                } else {
                    flash('error', 'Η σύνδεση δεν βρέθηκε.');
                }
            }
        } catch (PDOException $ex) {
            $_SESSION['medication_suppliers_input'] = ['medication' => $medId, 'supplier' => $supId];
            if ((int) ($ex->errorInfo[1] ?? 0) === 1062) {   // 1062 = to idio zevgari yparxei hdh (diplo kleidi)
                flash('error', 'Αυτός ο προμηθευτής προμηθεύει ήδη αυτό το φάρμακο.');
            } else {
                flash('error', db_error_message($ex));
            }
            redirect($backUrl);
        }

    } elseif ($action === 'delete') {
        if (!ctype_digit($medId) || !ctype_digit($supId)) {   // kai ta dyo id prepei na einai akeraioi
            flash('error', 'Μη έγκυρη σύνδεση.');
        } else {
            try {
                // Syntheto kleidi: to WHERE xrisimopoiei KAI ta dyo meri, wste na sviistei mono ayto to zevgari
                $stmt = $pdo->prepare('DELETE FROM MedicationSupplier WHERE MedicationId = ? AND SupplierId = ?');
                $stmt->execute([$medId, $supId]);
                if ($stmt->rowCount() === 1) {   // rowCount = posses grammes diagraftikan
                    flash('success', 'Η σύνδεση διαγράφηκε.');
                } else {
                    flash('error', 'Η σύνδεση δεν βρέθηκε.');
                }
            } catch (PDOException $ex) {
                flash('error', db_error_message($ex));
            }
        }

    } else {
        flash('error', 'Μη έγκυρη ενέργεια.');
    }

    // Post/Redirect/Get: me to refresh den ksanastelnetai h forma (den ksanaginetai eisagogi)
    redirect('medication_suppliers.php');
}

// =====================================================================
// 2. FORTWSI DEDOMENWN GIA TI SELIDA
// =====================================================================
$old = $_SESSION['medication_suppliers_input'] ?? [];   // proepilogi apo prohgoumeni apotyxia
unset($_SESSION['medication_suppliers_input']);

// Epeksergasia: to ?edit_medication=1&edit_supplier=2 fortwnei ti syndesi sti forma
$editing = null;
$editMed = $_GET['edit_medication'] ?? '';
$editSup = $_GET['edit_supplier'] ?? '';
if (is_string($editMed) && is_string($editSup) && $editMed !== '') {
    $stmt = $pdo->prepare('SELECT MedicationId, SupplierId FROM MedicationSupplier WHERE MedicationId = ? AND SupplierId = ?');
    $stmt->execute([(int) $editMed, (int) $editSup]);
    $editing = $stmt->fetch() ?: null;
    if ($editing === null) {
        flash('error', 'Η σύνδεση δεν βρέθηκε.');
        redirect('medication_suppliers.php');
    }
    if (!$old) {                                // xwris lathos prin: deixnoume to trexon zevgari
        $old = ['medication' => (string) $editing['MedicationId'], 'supplier' => (string) $editing['SupplierId']];
    }
}

// JOIN stous dyo pinakes gia na deixnoume onomata (kai oxi mono kwdikous)
$rows = $pdo->query(
    'SELECT ms.MedicationId, ms.SupplierId, m.Name AS MedicationName, s.CompanyName
     FROM MedicationSupplier ms
     JOIN Medication m ON m.MedicationId = ms.MedicationId
     JOIN Supplier s   ON s.SupplierId = ms.SupplierId
     ORDER BY m.Name, s.CompanyName'
)->fetchAll();

// =====================================================================
// 3. EMFANISI
// =====================================================================
$pageTitle = 'Φάρμακα ανά προμηθευτή';
$activePage = 'medication_suppliers';          // gia na fainetai epilegmeno sto menu
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2><?= $editing ? 'Επεξεργασία σύνδεσης' : 'Νέα σύνδεση φαρμάκου με προμηθευτή' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'insert' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="orig_medication" value="<?= e((string) $editing['MedicationId']) ?>">
            <input type="hidden" name="orig_supplier" value="<?= e((string) $editing['SupplierId']) ?>">
        <?php endif; ?>
        <label>Φάρμακο
            <select name="medication" required>
                <option value="">Επιλέξτε φάρμακο</option>
                <?php foreach ($medications as $id => $name): ?>
                    <option value="<?= e((string) $id) ?>"<?= ($old['medication'] ?? '') === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Προμηθευτής
            <select name="supplier" required>
                <option value="">Επιλέξτε προμηθευτή</option>
                <?php foreach ($suppliers as $id => $name): ?>
                    <option value="<?= e((string) $id) ?>"<?= ($old['supplier'] ?? '') === (string) $id ? ' selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Αποθήκευση' : 'Προσθήκη' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="medication_suppliers.php">Ακύρωση</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Συνδέσεις (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?>
        <p class="muted">Δεν υπάρχουν συνδέσεις.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="medication_suppliers-table"
               aria-label="Αναζήτηση συνδέσεων" placeholder="Αναζήτηση…">
        <div class="table-wrap">
            <table class="table" id="medication_suppliers-table">
                <thead>
                    <tr>
                        <th scope="col">Φάρμακο</th>
                        <th scope="col">Προμηθευτής</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['MedicationName']) ?></td>
                            <td><?= e($row['CompanyName']) ?></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-secondary" href="medication_suppliers.php?<?= e(http_build_query(['edit_medication' => $row['MedicationId'], 'edit_supplier' => $row['SupplierId']])) ?>">Επεξεργασία</a>
                                    <form method="post" class="delete-form"
                                          data-confirm="Διαγραφή της σύνδεσης <?= e($row['MedicationName']) ?> – <?= e($row['CompanyName']) ?>; Το φάρμακο και ο προμηθευτής παραμένουν.">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="medication" value="<?= e((string) $row['MedicationId']) ?>">
                                        <input type="hidden" name="supplier" value="<?= e((string) $row['SupplierId']) ?>">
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