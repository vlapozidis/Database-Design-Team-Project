<?php
require __DIR__ . '/config/db.php';          // syndesi me th vasi ($pdo)
require __DIR__ . '/includes/functions.php'; // e(), flash() k.a.

// =====================================================================
// 1. FORTWSI DEDOMENWN
// =====================================================================
// COUNT(*) metraei tis grammes tou pinaka. To fetchColumn() pairnei tin proti stili tis protis grammis.
$patientCount     = $pdo->query('SELECT COUNT(*) FROM Patient')->fetchColumn();
$doctorCount      = $pdo->query('SELECT COUNT(*) FROM Doctor')->fetchColumn();
$appointmentCount = $pdo->query('SELECT COUNT(*) FROM Appointment')->fetchColumn();

// Ta 5 epomena rantevou: mono auta apo simera kai meta (NOW()), ta pio kontina prwta.
// JOIN stous Patient kai Doctor gia na deixnoume onomata.
$upcoming = $pdo->query(
    'SELECT a.AppointmentDate, a.Reason,
            p.LastName AS PLast, p.FirstName AS PFirst,
            d.LastName AS DLast, d.FirstName AS DFirst, d.SpecialtyName
     FROM Appointment a
     JOIN Patient p ON p.Id = a.PatientId
     JOIN Doctor d  ON d.AM = a.DoctorAM
     WHERE a.AppointmentDate >= NOW()
     ORDER BY a.AppointmentDate
     LIMIT 5'
)->fetchAll();

// =====================================================================
// 2. EMFANISI
// =====================================================================
$pageTitle = 'Νοσοκομείο';
$activePage = 'index';                         // gia na fainetai epilegmeno sto menu
require __DIR__ . '/includes/header.php';
?>

<!-- Treis kartes ena dipla sthn alli (to grid tis allazei se stili stin othoni tou kinitou) -->
<div style="display:grid; gap:1rem; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));">
    <div class="card">
        <h2>Ασθενείς</h2>
        <p style="font-size:2rem; margin:0;"><strong><?= e((string) $patientCount) ?></strong></p>
        <p><a href="patients.php">Διαχείριση ασθενών</a></p>
    </div>
    <div class="card">
        <h2>Γιατροί</h2>
        <p style="font-size:2rem; margin:0;"><strong><?= e((string) $doctorCount) ?></strong></p>
        <p><a href="doctors.php">Διαχείριση γιατρών</a></p>
    </div>
    <div class="card">
        <h2>Ραντεβού</h2>
        <p style="font-size:2rem; margin:0;"><strong><?= e((string) $appointmentCount) ?></strong></p>
        <p><a href="appointments.php">Διαχείριση ραντεβού</a></p>
    </div>
</div>

<section class="card">
    <h2>Επόμενα ραντεβού</h2>
    <?php if (!$upcoming): ?>
        <!-- Ta dedomena dokimis einai palaiotera apo simera, ara mporei na min yparxei tipota -->
        <p class="muted">Δεν υπάρχουν προγραμματισμένα ραντεβού.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Ημερομηνία</th>
                        <th scope="col">Ασθενής</th>
                        <th scope="col">Γιατρός</th>
                        <th scope="col">Ειδικότητα</th>
                        <th scope="col">Αιτία</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($upcoming as $row): ?>
                        <tr>
                            <td><?= e(date('d/m/Y H:i', strtotime($row['AppointmentDate']))) ?></td>
                            <td><?= e($row['PLast'] . ' ' . $row['PFirst']) ?></td>
                            <td><?= e($row['DLast'] . ' ' . $row['DFirst']) ?></td>
                            <td><?= e($row['SpecialtyName']) ?></td>
                            <td><?= e($row['Reason'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>