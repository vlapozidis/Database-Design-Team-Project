<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/functions.php';

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) {
    check_csrf();
}

if ($isPost) {
    $action = $_POST['action'] ?? '';
    $input = [];
    $fields = ['name', 'category', 'description'];
    foreach ($fields as $field) {
        $value = $_POST[$field] ?? '';
        $input[$field] = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }

    $name = $input['name'];
    $category = $input['category'];
    $description = $input['description'];
    $errors = [];

    if (in_array($action, ['insert', 'update', 'delete'], true) && ($name === '' || mb_strlen($name) > 50)) {
        $errors[] = 'Συμπληρώστε όνομα ειδικότητας έως 50 χαρακτήρες.';
    }
    // Εισαγωγή και επεξεργασία έχουν τους ίδιους ελέγχους
    if ($action === 'insert' || $action === 'update') {
        if ($category === '' || mb_strlen($category) > 30) {
            $errors[] = 'Συμπληρώστε κατηγορία έως 30 χαρακτήρες.';
        }
        // Το TEXT της MariaDB χωρά έως 65.535 byte.
        if (strlen($description) > 65535) {
            $errors[] = 'Η περιγραφή είναι πολύ μεγάλη.';
        }
    }

    // Μετά από σφάλμα στην επεξεργασία επιστρέφουμε στη φόρμα επεξεργασίας
    $backUrl = $action === 'update' ? 'specialties.php?edit=' . urlencode($name) : 'specialties.php';

    try {
        if ($errors) {
            flash('error', implode(' ', $errors));
            if ($action === 'insert' || $action === 'update') {
                $_SESSION['specialties_input'] = $input;
            }
            if ($action === 'update') {
                redirect($backUrl);
            }
        } elseif ($action === 'update') {
            // Το όνομα (πρωτεύον κλειδί) δεν αλλάζει: σε αυτό δείχνουν οι γιατροί
            $stmt = $pdo->prepare(
                'UPDATE Specialty SET Category = ?, Description = ? WHERE SpecialtyName = ?'
            );
            $stmt->execute([$category, $description === '' ? null : $description, $name]);
            if ($stmt->rowCount() === 1) {
                flash('success', 'Η ειδικότητα αποθηκεύτηκε.');
            } else {
                flash('error', 'Η ειδικότητα δεν βρέθηκε.');
            }
        } elseif ($action === 'insert') {
            $stmt = $pdo->prepare(
                'INSERT INTO Specialty (SpecialtyName, Category, Description) VALUES (?, ?, ?)'
            );
            $stmt->execute([$name, $category, $description === '' ? null : $description]);
            flash('success', 'Η ειδικότητα προστέθηκε.');
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM Specialty WHERE SpecialtyName = ?');
            $stmt->execute([$name]);
            if ($stmt->rowCount() === 1) {
                flash('success', 'Η ειδικότητα διαγράφηκε.');
            } else {
                flash('error', 'Η ειδικότητα δεν βρέθηκε.');
            }
        } else {
            flash('error', 'Μη έγκυρη ενέργεια.');
        }
    } catch (PDOException $ex) {
        if ($action === 'insert' || $action === 'update') {
            $_SESSION['specialties_input'] = $input;
        }
        $message = $action === 'delete' && (int) ($ex->errorInfo[1] ?? 0) === 1451
            ? 'Η ειδικότητα δεν μπορεί να διαγραφεί επειδή χρησιμοποιείται από γιατρούς.'
            : db_error_message($ex);
        flash('error', $message);
        if ($action === 'update') {
            redirect($backUrl);
        }
    }

    redirect('specialties.php');
}

$old = $_SESSION['specialties_input'] ?? [];
unset($_SESSION['specialties_input']);

// Επεξεργασία: ?edit=Kardiologia φορτώνει την ειδικότητα στη φόρμα
$editing = null;
$editName = $_GET['edit'] ?? '';
if (is_string($editName) && $editName !== '') {
    $stmt = $pdo->prepare('SELECT SpecialtyName, Category, Description FROM Specialty WHERE SpecialtyName = ?');
    $stmt->execute([$editName]);
    $editing = $stmt->fetch() ?: null;
    if ($editing === null) {
        flash('error', 'Η ειδικότητα δεν βρέθηκε.');
        redirect('specialties.php');
    }
    if (!$old) {
        $old = [
            'name'        => $editing['SpecialtyName'],
            'category'    => $editing['Category'],
            'description' => $editing['Description'] ?? '',
        ];
    }
}
$rows = $pdo->query(
    'SELECT SpecialtyName, Category, Description FROM Specialty ORDER BY SpecialtyName'
)->fetchAll();

$pageTitle = 'Ειδικότητες';
$activePage = 'specialties';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2><?= $editing ? 'Επεξεργασία ειδικότητας ' . e($editing['SpecialtyName']) : 'Νέα ειδικότητα' ?></h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'insert' ?>">
        <label>Όνομα ειδικότητας
            <input type="text" name="name" maxlength="50" pattern=".*\S.*" required<?= $editing ? ' readonly' : '' ?>
                   value="<?= e($old['name'] ?? '') ?>">
        </label>
        <label>Κατηγορία
            <input type="text" name="category" maxlength="30" pattern=".*\S.*" required
                   value="<?= e($old['category'] ?? '') ?>">
        </label>
        <label>Περιγραφή (προαιρετική)
            <textarea name="description" rows="3"><?= e($old['description'] ?? '') ?></textarea>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn"><?= $editing ? 'Αποθήκευση' : 'Προσθήκη' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-secondary" href="specialties.php">Ακύρωση</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <h2>Εγγραφές (<?= count($rows) ?>)</h2>
    <?php if (!$rows): ?>
        <p class="muted">Δεν υπάρχουν εγγραφές.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="specialties-table"
               aria-label="Αναζήτηση στις εγγραφές" placeholder="Αναζήτηση…">
        <div class="table-wrap">
            <table class="table" id="specialties-table">
                <thead>
                    <tr>
                        <th scope="col">Ειδικότητα</th>
                        <th scope="col">Κατηγορία</th>
                        <th scope="col">Περιγραφή</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['SpecialtyName']) ?></td>
                            <td><?= e($row['Category']) ?></td>
                            <td><?= e($row['Description'] ?? '—') ?></td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-secondary" href="specialties.php?edit=<?= e(urlencode($row['SpecialtyName'])) ?>">Επεξεργασία</a>
                                    <form method="post" class="delete-form">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="name" value="<?= e($row['SpecialtyName']) ?>">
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
