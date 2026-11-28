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

    if (($action === 'insert' || $action === 'delete') && ($name === '' || mb_strlen($name) > 50)) {
        $errors[] = 'Συμπληρώστε όνομα ειδικότητας έως 50 χαρακτήρες.';
    }
    if ($action === 'insert') {
        if ($category === '' || mb_strlen($category) > 30) {
            $errors[] = 'Συμπληρώστε κατηγορία έως 30 χαρακτήρες.';
        }
        // Το TEXT της MariaDB χωρά έως 65.535 byte.
        if (strlen($description) > 65535) {
            $errors[] = 'Η περιγραφή είναι πολύ μεγάλη.';
        }
    }

    try {
        if ($errors) {
            flash('error', implode(' ', $errors));
            if ($action === 'insert') {
                $_SESSION['specialties_input'] = $input;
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
        if ($action === 'insert') {
            $_SESSION['specialties_input'] = $input;
        }
        $message = $action === 'delete' && (int) ($ex->errorInfo[1] ?? 0) === 1451
            ? 'Η ειδικότητα δεν μπορεί να διαγραφεί επειδή χρησιμοποιείται από γιατρούς.'
            : db_error_message($ex);
        flash('error', $message);
    }

    redirect('specialties.php');
}

$old = $_SESSION['specialties_input'] ?? [];
unset($_SESSION['specialties_input']);
$rows = $pdo->query(
    'SELECT SpecialtyName, Category, Description FROM Specialty ORDER BY SpecialtyName'
)->fetchAll();

$pageTitle = 'Ειδικότητες';
$activePage = 'specialties';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2>Νέα ειδικότητα</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="insert">
        <label>Όνομα ειδικότητας
            <input type="text" name="name" maxlength="50" pattern=".*\S.*" required
                   value="<?= e($old['name'] ?? '') ?>">
        </label>
        <label>Κατηγορία
            <input type="text" name="category" maxlength="30" pattern=".*\S.*" required
                   value="<?= e($old['category'] ?? '') ?>">
        </label>
        <label>Περιγραφή (προαιρετική)
            <textarea name="description" rows="3"><?= e($old['description'] ?? '') ?></textarea>
        </label>
        <button type="submit" class="btn">Προσθήκη</button>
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
                                <form method="post" class="delete-form">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="name" value="<?= e($row['SpecialtyName']) ?>">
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
