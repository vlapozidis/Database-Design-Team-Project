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
    $action = post_string('action');         // 'insert' h 'delete'
    $medId  = post_string('medication');     // to MedicationId
    $supId  = post_string('supplier');       // to SupplierId

    if ($action === 'insert') {
        // To isset elegxei oti to id yparxei stis listes (o xrhsths den mporei na grapsei diko tou)
        if (!isset($medications[$medId]) || !isset($suppliers[$supId])) {
            $_SESSION['medication_suppliers_input'] = ['medication' => $medId, 'supplier' => $supId];
            flash('error', 'Επιλέξτε φάρμακο και προμηθευτή από τις λίστες.');
            redirect('medication_suppliers.php');
        }

        try {
            // Prepared statement: ta ? gemizoun me ta dedomena xwristo apo tin SQL (prostasia apo SQL injection)
            $stmt = $pdo->prepare('INSERT INTO MedicationSupplier (MedicationId, SupplierId) VALUES (?, ?)');
            $stmt->execute([$medId, $supId]);
            flash('success', 'Η σύνδεση προστέθηκε.');
        } catch (PDOException $ex) {
            $_SESSION['medication_suppliers_input'] = ['medication' => $medId, 'supplier' => $supId];
            if ((int) ($ex->errorInfo[1] ?? 0) === 1062) {   // 1062 = to idio zevgari yparxei hdh (diplo kleidi)
                flash('error', 'Αυτός ο προμηθευτής προμηθεύει ήδη αυτό το φάρμακο.');
            } else {
                flash('error', db_error_message($ex));
            }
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
    <h2>Νέα σύνδεση φαρμάκου με προμηθευτή</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="insert">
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
        <button type="submit" class="btn">Προσθήκη</button>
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
                                <form method="post" class="delete-form"
                                      data-confirm="Διαγραφή της σύνδεσης <?= e($row['MedicationName']) ?> – <?= e($row['CompanyName']) ?>; Το φάρμακο και ο προμηθευτής παραμένουν.">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="medication" value="<?= e((string) $row['MedicationId']) ?>">
                                    <input type="hidden" name="supplier" value="<?= e((string) $row['SupplierId']) ?>">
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