<?php
require __DIR__ . '/config/db.php';          // syndesi me th vasi ($pdo)
require __DIR__ . '/includes/functions.php'; // e(), flash(), csrf_token(), post_string() k.a.

// =====================================================================
// 1. XEIRISMOS POST (eisagogi h diagrafi) KAI META REDIRECT
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();                            // aporriptei formes xwris swsto csrf token
    $action = post_string('action');         // 'insert', 'update' h 'delete'

    // Eisagogi kai epeksergasia exoun tous idious elegxous
    if ($action === 'insert' || $action === 'update') {
        $id          = post_string('id');        // mono gia update
        $name        = post_string('name');
        $price       = post_string('price');
        $description = post_string('description');

        // Elegxos ston server (h JavaScript den arkei, o xrhsths mporei na stalei opoiadipote timi)
        $errors = [];
        if ($name === '' || mb_strlen($name) > 50) {
            $errors[] = 'Συμπληρώστε όνομα φαρμάκου έως 50 χαρακτήρες.';
        }
        // Timi: mexri 6 psifia, kai proairetika teleia me 1-2 dekadika (DECIMAL(8,2))
        if (!preg_match('/^[0-9]{1,6}(\.[0-9]{1,2})?$/D', $price) || (float) $price <= 0) {
            $errors[] = 'Η τιμή πρέπει να είναι θετική, με έως δύο δεκαδικά.';
        }
        if (strlen($description) > 65535) {  // oplo TEXT
            $errors[] = 'Η περιγραφή είναι πολύ μεγάλη.';
        }
        if ($action === 'update' && !ctype_digit($id)) {
            flash('error', 'Μη έγκυρος κωδικός φαρμάκου.');
            redirect('medications.php');
        }
        // Meta apo lathos stin epeksergasia gyrname sti forma epeksergasias
        $backUrl = $action === 'update' ? 'medications.php?edit=' . $id : 'medications.php';

        if ($errors) {
            // Kratame ta dedomena gia na min xasei o xrhsths ti egrapse
            $_SESSION['medications_input'] = ['name' => $name, 'price' => $price, 'description' => $description];
            flash('error', implode(' ', $errors));
            redirect($backUrl);
        }

        try {
            // Prepared statement: ta ? gemizoun me ta dedomena xwristo apo tin SQL (prostasia apo SQL injection)
            if ($action === 'insert') {
                $stmt = $pdo->prepare('INSERT INTO Medication (Name, Price, Description) VALUES (?, ?, ?)');
                $stmt->execute([$name, $price, $description === '' ? null : $description]);   // kenh perigrafi -> NULL
                flash('success', 'Το φάρμακο προστέθηκε.');
            } else {
                // To MedicationId (kleidi) den allazei, mono ta ypoloipa
                $stmt = $pdo->prepare('UPDATE Medication SET Name = ?, Price = ?, Description = ? WHERE MedicationId = ?');
                $stmt->execute([$name, $price, $description === '' ? null : $description, $id]);
                if ($stmt->rowCount() === 1) {
                    flash('success', 'Το φάρμακο αποθηκεύτηκε.');
                } else {
                    flash('error', 'Το φάρμακο δεν βρέθηκε.');
                }
            }
        } catch (PDOException $ex) {
            $_SESSION['medications_input'] = ['name' => $name, 'price' => $price, 'description' => $description];
            flash('error', db_error_message($ex));   // px. 1644 = minima apo to trigger ElegxosTimis
            redirect($backUrl);
        }

    } elseif ($action === 'delete') {
        $id = post_string('id');

        if (!ctype_digit($id)) {                 // to id prepei na einai akeraios
            flash('error', 'Μη έγκυρος κωδικός φαρμάκου.');
        } else {
            try {
                // To ON DELETE CASCADE sti vasi sviinei mono tou ta MedicationSupplier kai ClinicMedication
                $stmt = $pdo->prepare('DELETE FROM Medication WHERE MedicationId = ?');
                $stmt->execute([$id]);
                if ($stmt->rowCount() === 1) {   // rowCount = posses grammes diagraftikan
                    flash('success', 'Το φάρμακο διαγράφηκε.');
                } else {
                    flash('error', 'Το φάρμακο δεν βρέθηκε.');
                }
            } catch (PDOException $ex) {
                flash('error', db_error_message($ex));
            }
        }

    } else {
        flash('error', 'Μη έγκυρη ενέργεια.');
    }

    // Post/Redirect/Get: me to refresh den ksanastelnetai h forma (den ksanaginetai eisagogi)
    redirect('medications.php');
}

// =====================================================================
// 2. FORTWSI DEDOMENWN GIA TI SELIDA
// =====================================================================
$old = $_SESSION['medications_input'] ?? [];   // dedomena apo prohgoumeni apotyxia (an yparxoun)
unset($_SESSION['medications_input']);

// Epeksergasia: to ?edit=3 fortwnei to farmako 3 sti forma
$editing = null;
$editId = $_GET['edit'] ?? '';
if (is_string($editId) && $editId !== '') {
    $stmt = $pdo->prepare('SELECT MedicationId, Name, Price, Description FROM Medication WHERE MedicationId = ?');
    $stmt->execute([(int) $editId]);
    $editing = $stmt->fetch() ?: null;
    if ($editing === null) {
        flash('error', 'Το φάρμακο δεν βρέθηκε.');
        redirect('medications.php');
    }
    if (!$old) {                                // xwris lathos prin: deixnoume ta stoixeia tou farmakou
        $old = ['name' => $editing['Name'], 'price' => $editing['Price'], 'description' => $editing['Description'] ?? ''];
    }
}

$rows = $pdo->query(
    'SELECT MedicationId, Name, Price, Description FROM Medication ORDER BY Name, MedicationId'
)->fetchAll();

// =====================================================================
// 3. EMFANISI
// =====================================================================
$pageTitle = 'Φάρμακα';
$activePage = 'medications';                   // gia na fainetai epilegmeno sto menu
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2><?= $editing ? 'Επεξεργασία φαρμάκου #' . e((string) $editing['MedicationId']) : 'Νέο φάρμακο' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'insert' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= e((string) $editing['MedicationId']) ?>">
        <?php endif; ?>
        <label>Όνομα
            <input type="text" name="name" maxlength="50" pattern=".*\S.*" required
                   value="<?= e($old['name'] ?? '') ?>">
        </label>
        <label>Τιμή (€)
            <input type="number" name="price" min="0.01" max="999999.99" step="0.01" required
                   value="<?= e($old['price'] ?? '') ?>">
        </label>
        <label>Περιγραφή (προαιρετική)
            <textarea name="description" rows="3"><?= e($old['description'] ?? '') ?></textarea>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Αποθήκευση' : 'Προσθήκη' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="medications.php">Ακύρωση</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Φάρμακα (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?>
        <p class="muted">Δεν υπάρχουν φάρμακα.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="medications-table"
               aria-label="Αναζήτηση φαρμάκων" placeholder="Αναζήτηση…">
        <div class="table-wrap">
            <table class="table" id="medications-table">
                <thead>
                    <tr>
                        <th scope="col">Κωδικός</th>
                        <th scope="col">Όνομα</th>
                        <th scope="col">Τιμή</th>
                        <th scope="col">Περιγραφή</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['MedicationId']) ?></td>
                            <td><?= e($row['Name']) ?></td>
                            <td><?= e(number_format((float) $row['Price'], 2, ',', '.')) ?> €</td>
                            <td><?= e($row['Description'] ?? '—') ?></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-secondary" href="medications.php?edit=<?= e($row['MedicationId']) ?>">Επεξεργασία</a>
                                    <form method="post" class="delete-form"
                                          data-confirm="Διαγραφή του φαρμάκου <?= e($row['Name']) ?>; Θα αφαιρεθούν και οι συνδέσεις με προμηθευτές και τα αποθέματα των κλινικών.">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= e($row['MedicationId']) ?>">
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