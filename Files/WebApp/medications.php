<?php
require __DIR__ . '/config/db.php';          // syndesi me th vasi ($pdo)
require __DIR__ . '/includes/functions.php'; // e(), flash(), csrf_token(), post_string() k.a.

// =====================================================================
// 1. XEIRISMOS POST (eisagogi h diagrafi) KAI META REDIRECT
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();                            // aporriptei formes xwris swsto csrf token
    $action = post_string('action');         // 'insert' h 'delete'

    if ($action === 'insert') {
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

        if ($errors) {
            // Kratame ta dedomena gia na min xasei o xrhsths ti egrapse
            $_SESSION['medications_input'] = ['name' => $name, 'price' => $price, 'description' => $description];
            flash('error', implode(' ', $errors));
            redirect('medications.php');
        }

        try {
            // Prepared statement: ta ? gemizoun me ta dedomena xwristo apo tin SQL (prostasia apo SQL injection)
            $stmt = $pdo->prepare('INSERT INTO Medication (Name, Price, Description) VALUES (?, ?, ?)');
            $stmt->execute([$name, $price, $description === '' ? null : $description]);   // kenh perigrafi -> NULL
            flash('success', 'Το φάρμακο προστέθηκε.');
        } catch (PDOException $ex) {
            $_SESSION['medications_input'] = ['name' => $name, 'price' => $price, 'description' => $description];
            flash('error', db_error_message($ex));   // px. 1644 = minima apo to trigger ElegxosTimis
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
    <h2>Νέο φάρμακο</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="insert">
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
        <button type="submit" class="btn">Προσθήκη</button>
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
                                <form method="post" class="delete-form"
                                      data-confirm="Διαγραφή του φαρμάκου <?= e($row['Name']) ?>; Θα αφαιρεθούν και οι συνδέσεις με προμηθευτές και τα αποθέματα των κλινικών.">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($row['MedicationId']) ?>">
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