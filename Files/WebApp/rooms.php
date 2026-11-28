<?php
// =====================================================================
// Δωμάτια: εμφάνιση, εισαγωγή, διαγραφή στον πίνακα Room
// Σύνθετο κλειδί: (ClinicName, RoomNumber)
// (Μέλος 1)
// =====================================================================

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/functions.php';

// Κλινικές για τη λίστα της φόρμας, το φίλτρο και τον έλεγχο της επιλογής
$clinics = $pdo->query('SELECT Name FROM Clinic ORDER BY Name')->fetchAll(PDO::FETCH_COLUMN);

// Φίλτρο ανά κλινική (?clinic=Pathologiki), μόνο αν η κλινική υπάρχει
$filter = $_GET['clinic'] ?? '';
if (!is_string($filter) || !in_array($filter, $clinics, true)) {
    $filter = '';
}
$selfUrl = 'rooms.php' . ($filter !== '' ? '?clinic=' . urlencode($filter) : '');


// ---------------------------------------------------------------------
// 1. Χειρισμός POST (εισαγωγή ή διαγραφή) και redirect
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = post_string('action');

    $input = [
        'clinic' => post_string('clinic'),
        'number' => post_string('number'),
        'floor'  => post_string('floor'),
        'beds'   => post_string('beds'),
    ];
    $number = filter_var($input['number'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]);
    $floor  = filter_var($input['floor'],  FILTER_VALIDATE_INT, ['options' => ['min_range' => -5, 'max_range' => 100]]);
    $beds   = filter_var($input['beds'],   FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);

    // ---------- Εισαγωγή ----------
    if ($action === 'insert') {
        $errors = [];
        if (!in_array($input['clinic'], $clinics, true)) {
            $errors[] = 'Επιλέξτε κλινική από τη λίστα.';
        }
        if ($number === false) {
            $errors[] = 'Ο αριθμός δωματίου πρέπει να είναι ακέραιος από 1 έως 9999.';
        }
        if ($floor === false) {
            $errors[] = 'Ο όροφος πρέπει να είναι ακέραιος από -5 έως 100.';
        }
        if ($beds === false) {
            $errors[] = 'Οι κλίνες πρέπει να είναι ακέραιος από 1 έως 20.';
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            $_SESSION['rooms_input'] = $input;
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO Room (ClinicName, RoomNumber, Floor, Number_of_beds)
                     VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$input['clinic'], $number, $floor, $beds]);
                flash('success', "Το δωμάτιο $number της κλινικής {$input['clinic']} προστέθηκε.");
            } catch (PDOException $ex) {
                $_SESSION['rooms_input'] = $input;
                // 1062: το ζεύγος (κλινική, αριθμός) υπάρχει ήδη
                $message = (int) ($ex->errorInfo[1] ?? 0) === 1062
                    ? "Η κλινική {$input['clinic']} έχει ήδη δωμάτιο $number."
                    : db_error_message($ex);
                flash('error', $message);
            }
        }

    // ---------- Διαγραφή: χρειάζονται και τα δύο μέρη του κλειδιού ----------
    } elseif ($action === 'delete') {
        if (!in_array($input['clinic'], $clinics, true) || $number === false) {
            flash('error', 'Το δωμάτιο δεν βρέθηκε.');
        } else {
            try {
                $stmt = $pdo->prepare('DELETE FROM Room WHERE ClinicName = ? AND RoomNumber = ?');
                $stmt->execute([$input['clinic'], $number]);
                if ($stmt->rowCount() === 1) {
                    flash('success', "Το δωμάτιο $number της κλινικής {$input['clinic']} διαγράφηκε.");
                } else {
                    flash('error', 'Το δωμάτιο δεν βρέθηκε.');
                }
            } catch (PDOException $ex) {
                flash('error', db_error_message($ex));
            }
        }

    } else {
        flash('error', 'Μη έγκυρη ενέργεια.');
    }

    redirect($selfUrl);
}


// ---------------------------------------------------------------------
// 2. Φόρτωση δεδομένων
// ---------------------------------------------------------------------
$sql = 'SELECT ClinicName, RoomNumber, Floor, Number_of_beds FROM Room';
if ($filter !== '') {
    $stmt = $pdo->prepare($sql . ' WHERE ClinicName = ? ORDER BY RoomNumber');
    $stmt->execute([$filter]);
} else {
    $stmt = $pdo->query($sql . ' ORDER BY ClinicName, RoomNumber');
}
$rooms = $stmt->fetchAll();
$totalBeds = array_sum(array_column($rooms, 'Number_of_beds'));

$old = $_SESSION['rooms_input'] ?? [];
unset($_SESSION['rooms_input']);


// ---------------------------------------------------------------------
// 3. Εμφάνιση
// ---------------------------------------------------------------------
$pageTitle  = 'Δωμάτια';
$activePage = 'rooms';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2>Νέο δωμάτιο</h2>

    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="insert">

        <label>Κλινική
            <select name="clinic" required>
                <option value="">Επιλέξτε κλινική</option>
                <?php foreach ($clinics as $name): ?>
                    <option value="<?= e($name) ?>"<?= ($old['clinic'] ?? $filter) === $name ? ' selected' : '' ?>>
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Αριθμός δωματίου
            <input type="number" name="number" required min="1" max="9999" step="1"
                   value="<?= e($old['number'] ?? '') ?>">
        </label>

        <label>Όροφος
            <input type="number" name="floor" required min="-5" max="100" step="1"
                   value="<?= e($old['floor'] ?? '') ?>">
        </label>

        <label>Κλίνες
            <input type="number" name="beds" required min="1" max="20" step="1"
                   value="<?= e($old['beds'] ?? '') ?>">
        </label>

        <button type="submit" class="btn">Προσθήκη</button>
    </form>
</section>


<section class="card">
    <h2>Δωμάτια (<?= count($rooms) ?>, <?= (int) $totalBeds ?> κλίνες)</h2>
    <p class="muted">Ο ίδιος αριθμός δωματίου μπορεί να υπάρχει σε διαφορετικές κλινικές.</p>

    <form method="get" class="form-grid">
        <label>Φίλτρο κλινικής
            <select name="clinic" onchange="this.form.submit()">
                <option value="">Όλες οι κλινικές</option>
                <?php foreach ($clinics as $name): ?>
                    <option value="<?= e($name) ?>"<?= $filter === $name ? ' selected' : '' ?>>
                        <?= e($name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <noscript><button type="submit" class="btn">Φίλτρο</button></noscript>
    </form>

    <?php if (!$rooms): ?>
        <p class="muted">Δεν υπάρχουν δωμάτια.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="rooms-table"
               aria-label="Αναζήτηση στα δωμάτια" placeholder="Αναζήτηση…">
        <div class="table-wrap">
            <table class="table" id="rooms-table">
                <thead>
                    <tr>
                        <th scope="col">Κλινική</th>
                        <th scope="col">Δωμάτιο</th>
                        <th scope="col">Όροφος</th>
                        <th scope="col">Κλίνες</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rooms as $r): ?>
                        <tr>
                            <td><?= e($r['ClinicName']) ?></td>
                            <td><?= (int) $r['RoomNumber'] ?></td>
                            <td><?= (int) $r['Floor'] ?></td>
                            <td><?= (int) $r['Number_of_beds'] ?></td>
                            <td>
                                <form method="post" class="delete-form">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="clinic" value="<?= e($r['ClinicName']) ?>">
                                    <input type="hidden" name="number" value="<?= (int) $r['RoomNumber'] ?>">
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
