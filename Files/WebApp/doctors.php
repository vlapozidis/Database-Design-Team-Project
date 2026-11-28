<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/functions.php';

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) {
    check_csrf();
}

$clinics = $pdo->query('SELECT Name FROM Clinic ORDER BY Name')->fetchAll(PDO::FETCH_COLUMN);
$specialties = $pdo->query(
    'SELECT SpecialtyName FROM Specialty ORDER BY SpecialtyName'
)->fetchAll(PDO::FETCH_COLUMN);

if ($isPost) {
    $action = $_POST['action'] ?? '';
    $fields = ['am', 'first_name', 'last_name', 'years', 'salary', 'clinic', 'specialty'];
    $input = [];
    foreach ($fields as $field) {
        $value = $_POST[$field] ?? '';
        $input[$field] = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }

    $am = $input['am'];
    $validAM = preg_match('/^[1-9][0-9]{4}$/D', $am);
    $errors = [];

    if (($action === 'insert' || $action === 'delete') && !$validAM) {
        $errors['am'] = 'Ο ΑΜ πρέπει να είναι από 10000 έως 99999.';
    }

    if ($action === 'insert') {
        if ($input['first_name'] === '' || mb_strlen($input['first_name']) > 20) {
            $errors['first_name'] = 'Συμπληρώστε όνομα έως 20 χαρακτήρες.';
        }
        if ($input['last_name'] === '' || mb_strlen($input['last_name']) > 30) {
            $errors['last_name'] = 'Συμπληρώστε επώνυμο έως 30 χαρακτήρες.';
        }
        if (!preg_match('/^(?:[0-9]|[1-4][0-9]|50)$/D', $input['years'])) {
            $errors['years'] = 'Τα έτη υπηρεσίας πρέπει να είναι ακέραιος από 0 έως 50.';
        }
        if (!preg_match('/^[0-9]{1,6}(?:\.[0-9]{1,2})?$/D', $input['salary']) || (float) $input['salary'] <= 0) {
            $errors['salary'] = 'Ο μισθός πρέπει να είναι από 0,01 έως 999.999,99 με έως δύο δεκαδικά.';
        }
        if (!in_array($input['clinic'], $clinics, true)) {
            $errors['clinic'] = 'Επιλέξτε κλινική από τη λίστα.';
        }
        if (!in_array($input['specialty'], $specialties, true)) {
            $errors['specialty'] = 'Επιλέξτε ειδικότητα από τη λίστα.';
        }

        if ($errors) {
            $_SESSION['doctor_form'] = ['input' => $input, 'errors' => $errors];
            flash('error', 'Διορθώστε τα πεδία που επισημαίνονται στη φόρμα.');
            redirect('doctors.php');
        }
    }

    try {
        if ($errors) {
            flash('error', implode(' ', $errors));
        } elseif ($action === 'insert') {
            $stmt = $pdo->prepare(
                'INSERT INTO Doctor (AM, FirstName, LastName, YearsOfService, Salary, ClinicName, SpecialtyName)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(array_values($input));
            flash('success', "Ο γιατρός με ΑΜ $am προστέθηκε.");
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM Doctor WHERE AM = ?');
            $stmt->execute([$am]);
            if ($stmt->rowCount() === 1) {
                flash('success', "Ο γιατρός με ΑΜ $am διαγράφηκε.");
            } else {
                flash('error', 'Ο γιατρός δεν βρέθηκε.');
            }
        } else {
            flash('error', 'Μη έγκυρη ενέργεια.');
        }
    } catch (PDOException $ex) {
        $errorCode = (int) ($ex->errorInfo[1] ?? 0);
        if ($action === 'insert') {
            $errors = $errorCode === 1062 ? ['am' => 'Υπάρχει ήδη γιατρός με αυτόν τον ΑΜ.'] : [];
            $_SESSION['doctor_form'] = ['input' => $input, 'errors' => $errors];
        }

        if ($action === 'delete' && $errorCode === 1451) {
            flash('error', 'Ο γιατρός δεν μπορεί να διαγραφεί επειδή έχει ραντεβού.');
        } else {
            flash('error', db_error_message($ex));
        }
    }

    redirect('doctors.php');
}

$form = $_SESSION['doctor_form'] ?? [];
unset($_SESSION['doctor_form']);
$old = $form['input'] ?? [];
$errors = $form['errors'] ?? [];

$doctors = $pdo->query(
    'SELECT d.AM, d.FirstName, d.LastName, d.YearsOfService, d.Salary,
            d.ClinicName, d.SpecialtyName, s.Category
     FROM Doctor d
     JOIN Specialty s ON s.SpecialtyName = d.SpecialtyName
     ORDER BY d.LastName, d.FirstName, d.AM'
)->fetchAll();

$pageTitle = 'Μητρώο Γιατρών';
$activePage = 'doctors';
require __DIR__ . '/includes/header.php';
?>

<section class="card">
    <h2>Νέος γιατρός</h2>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="insert">
        <label>ΑΜ
            <input type="number" name="am" min="10000" max="99999" step="1" required
                   value="<?= e($old['am'] ?? '') ?>"<?= isset($errors['am']) ? ' aria-invalid="true" aria-describedby="doctor-am-error"' : '' ?>>
            <?php if (isset($errors['am'])): ?>
                <small id="doctor-am-error"><?= e($errors['am']) ?></small>
            <?php endif; ?>
        </label>
        <label>Όνομα
            <input type="text" name="first_name" maxlength="20" pattern=".*\S.*" required
                   value="<?= e($old['first_name'] ?? '') ?>"<?= isset($errors['first_name']) ? ' aria-invalid="true" aria-describedby="doctor-first_name-error"' : '' ?>>
            <?php if (isset($errors['first_name'])): ?>
                <small id="doctor-first_name-error"><?= e($errors['first_name']) ?></small>
            <?php endif; ?>
        </label>
        <label>Επώνυμο
            <input type="text" name="last_name" maxlength="30" pattern=".*\S.*" required
                   value="<?= e($old['last_name'] ?? '') ?>"<?= isset($errors['last_name']) ? ' aria-invalid="true" aria-describedby="doctor-last_name-error"' : '' ?>>
            <?php if (isset($errors['last_name'])): ?>
                <small id="doctor-last_name-error"><?= e($errors['last_name']) ?></small>
            <?php endif; ?>
        </label>
        <label>Έτη υπηρεσίας
            <input type="number" name="years" min="0" max="50" step="1" required
                   value="<?= e($old['years'] ?? '') ?>"<?= isset($errors['years']) ? ' aria-invalid="true" aria-describedby="doctor-years-error"' : '' ?>>
            <?php if (isset($errors['years'])): ?>
                <small id="doctor-years-error"><?= e($errors['years']) ?></small>
            <?php endif; ?>
        </label>
        <label>Μισθός
            <input type="number" name="salary" min="0.01" max="999999.99" step="0.01" required
                   value="<?= e($old['salary'] ?? '') ?>"<?= isset($errors['salary']) ? ' aria-invalid="true" aria-describedby="doctor-salary-error"' : '' ?>>
            <?php if (isset($errors['salary'])): ?>
                <small id="doctor-salary-error"><?= e($errors['salary']) ?></small>
            <?php endif; ?>
        </label>
        <label>Κλινική
            <select name="clinic" required<?= isset($errors['clinic']) ? ' aria-invalid="true" aria-describedby="doctor-clinic-error"' : '' ?>>
                <option value="">Επιλέξτε κλινική</option>
                <?php foreach ($clinics as $clinic): ?>
                    <option value="<?= e($clinic) ?>"<?= ($old['clinic'] ?? '') === $clinic ? ' selected' : '' ?>><?= e($clinic) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['clinic'])): ?>
                <small id="doctor-clinic-error"><?= e($errors['clinic']) ?></small>
            <?php endif; ?>
        </label>
        <label>Ειδικότητα
            <select name="specialty" required<?= isset($errors['specialty']) ? ' aria-invalid="true" aria-describedby="doctor-specialty-error"' : '' ?>>
                <option value="">Επιλέξτε ειδικότητα</option>
                <?php foreach ($specialties as $specialty): ?>
                    <option value="<?= e($specialty) ?>"<?= ($old['specialty'] ?? '') === $specialty ? ' selected' : '' ?>><?= e($specialty) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['specialty'])): ?>
                <small id="doctor-specialty-error"><?= e($errors['specialty']) ?></small>
            <?php endif; ?>
        </label>
        <button type="submit" class="btn">Προσθήκη</button>
    </form>
</section>

<section class="card">
    <h2>Γιατροί (<?= count($doctors) ?>)</h2>
    <?php if (!$doctors): ?>
        <p class="muted">Δεν υπάρχουν γιατροί.</p>
    <?php else: ?>
        <input type="search" class="table-filter" data-target="doctors-table"
               aria-label="Αναζήτηση γιατρών" placeholder="Αναζήτηση…">
        <div class="table-wrap">
            <table class="table" id="doctors-table">
                <thead>
                    <tr>
                        <th scope="col">ΑΜ</th>
                        <th scope="col">Ονοματεπώνυμο</th>
                        <th scope="col">Έτη υπηρεσίας</th>
                        <th scope="col">Μισθός</th>
                        <th scope="col">Κλινική</th>
                        <th scope="col">Ειδικότητα</th>
                        <th scope="col">Κατηγορία</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctors as $doctor): ?>
                        <tr>
                            <td><?= e($doctor['AM']) ?></td>
                            <td><?= e($doctor['LastName'] . ' ' . $doctor['FirstName']) ?></td>
                            <td><?= e($doctor['YearsOfService']) ?></td>
                            <td><?= e(number_format((float) $doctor['Salary'], 2, ',', '.')) ?> €</td>
                            <td><?= e($doctor['ClinicName']) ?></td>
                            <td><?= e($doctor['SpecialtyName']) ?></td>
                            <td><?= e($doctor['Category']) ?></td>
                            <td>
                                <form method="post" class="delete-form">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="am" value="<?= e($doctor['AM']) ?>">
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
