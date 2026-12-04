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
        $id      = post_string('id');            // mono gia update
        $company = post_string('company');
        $type    = post_string('type');
        $phone   = post_string('phone');
        $email   = post_string('email');

        // Elegxos ston server. Ola ta pedia tou promitheuti einai ypoxreotika.
        $errors = [];
        if ($company === '' || mb_strlen($company) > 50) {
            $errors[] = 'Συμπληρώστε επωνυμία έως 50 χαρακτήρες.';
        }
        if ($type === '' || mb_strlen($type) > 30) {
            $errors[] = 'Συμπληρώστε τύπο εταιρείας έως 30 χαρακτήρες.';
        }
        // Tilefwno: mono psifia (kai proairetika + stin arxi), mexri 15 xaraktires
        if (strlen($phone) > 15 || !preg_match('/^\+?[0-9]{6,}$/D', $phone)) {
            $errors[] = 'Το τηλέφωνο πρέπει να έχει μόνο ψηφία (έως 15 χαρακτήρες).';
        }
        // filter_var elegxei oti to email exei swsti morfi (kati@kati.kati)
        if ($email === '' || mb_strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Συμπληρώστε έγκυρο email έως 100 χαρακτήρες.';
        }

        if ($action === 'update' && !ctype_digit($id)) {
            flash('error', 'Μη έγκυρος κωδικός προμηθευτή.');
            redirect('suppliers.php');
        }
        // Meta apo lathos stin epeksergasia gyrname sti forma epeksergasias
        $backUrl = $action === 'update' ? 'suppliers.php?edit=' . $id : 'suppliers.php';

        if ($errors) {
            // Kratame ta dedomena gia na min xasei o xrhsths ti egrapse
            $_SESSION['suppliers_input'] = ['company' => $company, 'type' => $type, 'phone' => $phone, 'email' => $email];
            flash('error', implode(' ', $errors));
            redirect($backUrl);
        }

        try {
            // Prepared statement: ta ? gemizoun me ta dedomena xwristo apo tin SQL (prostasia apo SQL injection)
            if ($action === 'insert') {
                $stmt = $pdo->prepare(
                    'INSERT INTO Supplier (CompanyName, CompanyType, Phone, Email) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$company, $type, $phone, $email]);   // to SupplierId ginetai AUTO_INCREMENT
                flash('success', 'Ο προμηθευτής προστέθηκε.');
            } else {
                // To SupplierId (kleidi) den allazei, mono ta ypoloipa
                $stmt = $pdo->prepare(
                    'UPDATE Supplier SET CompanyName = ?, CompanyType = ?, Phone = ?, Email = ? WHERE SupplierId = ?'
                );
                $stmt->execute([$company, $type, $phone, $email, $id]);
                if ($stmt->rowCount() === 1) {
                    flash('success', 'Ο προμηθευτής αποθηκεύτηκε.');
                } else {
                    flash('error', 'Ο προμηθευτής δεν βρέθηκε.');
                }
            }
        } catch (PDOException $ex) {
            $_SESSION['suppliers_input'] = ['company' => $company, 'type' => $type, 'phone' => $phone, 'email' => $email];
            flash('error', db_error_message($ex));
            redirect($backUrl);
        }

    } elseif ($action === 'delete') {
        $id = post_string('id');

        if (!ctype_digit($id)) {                 // to id prepei na einai akeraios
            flash('error', 'Μη έγκυρος κωδικός προμηθευτή.');
        } else {
            try {
                // To ON DELETE CASCADE sti vasi sviinei mono tou tis syndeseis sto MedicationSupplier
                $stmt = $pdo->prepare('DELETE FROM Supplier WHERE SupplierId = ?');
                $stmt->execute([$id]);
                if ($stmt->rowCount() === 1) {   // rowCount = posses grammes diagraftikan
                    flash('success', 'Ο προμηθευτής διαγράφηκε.');
                } else {
                    flash('error', 'Ο προμηθευτής δεν βρέθηκε.');
                }
            } catch (PDOException $ex) {
                flash('error', db_error_message($ex));
            }
        }

    } else {
        flash('error', 'Μη έγκυρη ενέργεια.');
    }

    // Post/Redirect/Get: me to refresh den ksanastelnetai h forma (den ksanaginetai eisagogi)
    redirect('suppliers.php');
}

// =====================================================================
// 2. FORTWSI DEDOMENWN GIA TI SELIDA
// =====================================================================
$old = $_SESSION['suppliers_input'] ?? [];     // dedomena apo prohgoumeni apotyxia (an yparxoun)
unset($_SESSION['suppliers_input']);

// Epeksergasia: to ?edit=2 fortwnei ton promitheuti 2 sti forma
$editing = null;
$editId = $_GET['edit'] ?? '';
if (is_string($editId) && $editId !== '') {
    $stmt = $pdo->prepare('SELECT SupplierId, CompanyName, CompanyType, Phone, Email FROM Supplier WHERE SupplierId = ?');
    $stmt->execute([(int) $editId]);
    $editing = $stmt->fetch() ?: null;
    if ($editing === null) {
        flash('error', 'Ο προμηθευτής δεν βρέθηκε.');
        redirect('suppliers.php');
    }
    if (!$old) {                                // xwris lathos prin: deixnoume ta stoixeia tou promitheuti
        $old = [
            'company' => $editing['CompanyName'], 'type' => $editing['CompanyType'],
            'phone'   => $editing['Phone'],       'email' => $editing['Email'],
        ];
    }
}

$rows = $pdo->query(
    'SELECT SupplierId, CompanyName, CompanyType, Phone, Email FROM Supplier ORDER BY CompanyName, SupplierId'
)->fetchAll();

// =====================================================================
// 3. EMFANISI
// =====================================================================
$pageTitle = 'Προμηθευτές';
$activePage = 'suppliers';                     // gia na fainetai epilegmeno sto menu
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2><?= $editing ? 'Επεξεργασία προμηθευτή #' . e((string) $editing['SupplierId']) : 'Νέος προμηθευτής' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'insert' ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= e((string) $editing['SupplierId']) ?>">
        <?php endif; ?>
        <label>Επωνυμία
            <input type="text" name="company" maxlength="50" pattern=".*\S.*" required
                   value="<?= e($old['company'] ?? '') ?>">
        </label>
        <label>Τύπος εταιρείας
            <input type="text" name="type" maxlength="30" pattern=".*\S.*" required
                   value="<?= e($old['type'] ?? '') ?>">
        </label>
        <label>Τηλέφωνο
            <input type="text" name="phone" maxlength="15" pattern="\+?[0-9]{6,}" required
                   value="<?= e($old['phone'] ?? '') ?>">
        </label>
        <label>Email
            <input type="email" name="email" maxlength="100" required
                   value="<?= e($old['email'] ?? '') ?>">
        </label>
        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Αποθήκευση' : 'Προσθήκη' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="suppliers.php">Ακύρωση</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Προμηθευτές (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?>
        <p class="muted">Δεν υπάρχουν προμηθευτές.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="suppliers-table"
               aria-label="Αναζήτηση προμηθευτών" placeholder="Αναζήτηση…">
        <div class="table-wrap">
            <table class="table" id="suppliers-table">
                <thead>
                    <tr>
                        <th scope="col">Κωδικός</th>
                        <th scope="col">Επωνυμία</th>
                        <th scope="col">Τύπος</th>
                        <th scope="col">Τηλέφωνο</th>
                        <th scope="col">Email</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['SupplierId']) ?></td>
                            <td><?= e($row['CompanyName']) ?></td>
                            <td><?= e($row['CompanyType']) ?></td>
                            <td><?= e($row['Phone']) ?></td>
                            <td><?= e($row['Email']) ?></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-secondary" href="suppliers.php?edit=<?= e($row['SupplierId']) ?>">Επεξεργασία</a>
                                    <form method="post" class="delete-form"
                                          data-confirm="Διαγραφή του προμηθευτή <?= e($row['CompanyName']) ?>; Θα αφαιρεθούν και οι συνδέσεις του με φάρμακα.">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= e($row['SupplierId']) ?>">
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