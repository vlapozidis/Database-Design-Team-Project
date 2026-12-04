<?php
require __DIR__ . '/config/db.php';          // syndesi me th vasi ($pdo)
require __DIR__ . '/includes/functions.php'; // e(), flash() k.a.

// =====================================================================
// 1. FORTWSI DEDOMENWN
// =====================================================================
// COUNT(*) metraei tis grammes tou pinaka. To fetchColumn() pairnei tin proti stili tis protis grammis.
$patientCount     = (int) $pdo->query('SELECT COUNT(*) FROM Patient')->fetchColumn();
$doctorCount      = (int) $pdo->query('SELECT COUNT(*) FROM Doctor')->fetchColumn();
$appointmentCount = (int) $pdo->query('SELECT COUNT(*) FROM Appointment')->fetchColumn();
$roomCount        = (int) $pdo->query('SELECT COUNT(*) FROM Room')->fetchColumn();
$clinicCount      = (int) $pdo->query('SELECT COUNT(*) FROM Clinic')->fetchColumn();

// Andres / gynaikes: to (Gender = 'M') dinei 1 h 0, ara to SUM metraei
$genders = $pdo->query("SELECT SUM(Gender = 'M') AS men, SUM(Gender = 'F') AS women FROM Patient")->fetch();
$avgSalary = (float) $pdo->query('SELECT COALESCE(AVG(Salary), 0) FROM Doctor')->fetchColumn();
$upcomingCount = (int) $pdo->query('SELECT COUNT(*) FROM Appointment WHERE AppointmentDate >= NOW()')->fetchColumn();

// Ana kliniki: LEFT JOIN wste na fainontai kai oi klinikes me 0. FETCH_KEY_PAIR = [kliniki => arithmos]
$perClinic = static function (PDO $pdo, string $sql): array {
    return array_map('intval', $pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR));
};
$patientsByClinic = $perClinic($pdo,
    'SELECT c.Name, COUNT(p.Id) FROM Clinic c LEFT JOIN Patient p ON p.ClinicName = c.Name GROUP BY c.Name ORDER BY c.Name');
$doctorsByClinic = $perClinic($pdo,
    'SELECT c.Name, COUNT(d.AM) FROM Clinic c LEFT JOIN Doctor d ON d.ClinicName = c.Name GROUP BY c.Name ORDER BY c.Name');
$bedsByClinic = $perClinic($pdo,
    'SELECT c.Name, COALESCE(SUM(r.Number_of_beds), 0) FROM Clinic c LEFT JOIN Room r ON r.ClinicName = c.Name GROUP BY c.Name ORDER BY c.Name');
$stockByClinic = $perClinic($pdo,
    'SELECT c.Name, COALESCE(SUM(cm.Quantity), 0) FROM Clinic c LEFT JOIN ClinicMedication cm ON cm.ClinicName = c.Name GROUP BY c.Name ORDER BY c.Name');
$bedCount = array_sum($bedsByClinic);

// Omades aimatos apo tous iatrikous fakelous
$bloodTypes = $perClinic($pdo, 'SELECT BloodType, COUNT(*) FROM MedicalRecord GROUP BY BloodType ORDER BY BloodType');

// Rantevou ana imera gia tis teleytaies 90 imeres (to grafima dialegei 7 / 30 / 90)
$days = 90;
$from = new DateTimeImmutable('today -' . ($days - 1) . ' days');
$stmt = $pdo->prepare(
    'SELECT DATE(AppointmentDate) AS d, COUNT(*) FROM Appointment
     WHERE AppointmentDate >= ? AND AppointmentDate < ?
     GROUP BY d'
);
$stmt->execute([$from->format('Y-m-d'), $from->modify('+' . $days . ' days')->format('Y-m-d')]);
$perDay = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$apptLabels = [];
$apptValues = [];
for ($i = 0; $i < $days; $i++) {                // kai oi meres xwris rantevou (me 0)
    $day = $from->modify("+$i days");
    $apptLabels[] = $day->format('d/m/Y');
    $apptValues[] = (int) ($perDay[$day->format('Y-m-d')] ?? 0);
}
$appt30 = array_sum(array_slice($apptValues, -30));

// Xamilo apothema: ta farmaka twn klinikwn me posotita katw apo to orio LOW_STOCK
$stmt = $pdo->prepare(
    'SELECT cm.ClinicName, cm.MedicationId, m.Name AS MedicationName, cm.Quantity
     FROM ClinicMedication cm
     JOIN Medication m ON m.MedicationId = cm.MedicationId
     WHERE cm.Quantity < ?
     ORDER BY cm.Quantity, cm.ClinicName'
);
$stmt->execute([LOW_STOCK]);
$lowStock = $stmt->fetchAll();

// Ta 5 epomena rantevou. An den yparxoun, ta 5 teleytaia (ta dedomena dokimis einai palaiotera).
$apptSql = 'SELECT a.AppointmentDate, a.Reason,
                   p.LastName AS PLast, p.FirstName AS PFirst,
                   d.LastName AS DLast, d.FirstName AS DFirst, d.SpecialtyName
            FROM Appointment a
            JOIN Patient p ON p.Id = a.PatientId
            JOIN Doctor d  ON d.AM = a.DoctorAM ';
$upcoming = $pdo->query($apptSql . 'WHERE a.AppointmentDate >= NOW() ORDER BY a.AppointmentDate LIMIT 5')->fetchAll();
$upcomingTitle = 'Επόμενα ραντεβού';
if (!$upcoming) {
    $upcoming = $pdo->query($apptSql . 'ORDER BY a.AppointmentDate DESC LIMIT 5')->fetchAll();
    $upcomingTitle = 'Τελευταία ραντεβού';
}

// Ta dedomena twn grafimatwn pane sti selida ws JSON (data-*), ta zwgrafizei to assets/js/charts.js
function chart_attrs(string $type, array $labels, array $values): string
{
    return 'data-chart="' . e($type) . '"'
        . ' data-labels="' . e(json_encode(array_values(array_map('strval', $labels)), JSON_UNESCAPED_UNICODE)) . '"'
        . ' data-values="' . e(json_encode(array_values($values))) . '"';
}

// =====================================================================
// 2. EMFANISI
// =====================================================================
$pageTitle = 'Πίνακας ελέγχου';
$activePage = 'index';                         // gia na fainetai epilegmeno sto menu
require __DIR__ . '/includes/header.php';
?>

<!-- Kartes me arithmous kai mikro grafima (opws ta "stats overview" tou Filament) -->
<div class="stats">
    <a class="card stat" href="patients.php">
        <span class="stat-label">Ασθενείς</span>
        <span class="stat-value"><?= e(number_format($patientCount, 0, ',', '.')) ?></span>
        <span class="stat-desc"><?= (int) $genders['men'] ?> άνδρες · <?= (int) $genders['women'] ?> γυναίκες</span>
        <div class="chart chart-spark" <?= chart_attrs('spark-bar', array_keys($patientsByClinic), array_values($patientsByClinic)) ?>
             data-unit="ασθενείς"></div>
    </a>
    <a class="card stat" href="doctors.php">
        <span class="stat-label">Γιατροί</span>
        <span class="stat-value"><?= e(number_format($doctorCount, 0, ',', '.')) ?></span>
        <span class="stat-desc">Μέσος μισθός <?= e(number_format($avgSalary, 2, ',', '.')) ?> €</span>
        <div class="chart chart-spark" <?= chart_attrs('spark-bar', array_keys($doctorsByClinic), array_values($doctorsByClinic)) ?>
             data-unit="γιατροί"></div>
    </a>
    <a class="card stat" href="appointments.php">
        <span class="stat-label">Ραντεβού</span>
        <span class="stat-value"><?= e(number_format($appointmentCount, 0, ',', '.')) ?></span>
        <span class="stat-desc stat-desc-accent"><?= $appt30 ?> τις τελευταίες 30 ημέρες · <?= $upcomingCount ?> επόμενα</span>
        <div class="chart chart-spark" <?= chart_attrs('spark-line', array_slice($apptLabels, -30), array_slice($apptValues, -30)) ?>
             data-unit="ραντεβού"></div>
    </a>
    <a class="card stat" href="rooms.php">
        <span class="stat-label">Κλίνες</span>
        <span class="stat-value"><?= e(number_format($bedCount, 0, ',', '.')) ?></span>
        <span class="stat-desc"><?= $roomCount ?> δωμάτια σε <?= $clinicCount ?> κλινικές</span>
        <div class="chart chart-spark" <?= chart_attrs('spark-bar', array_keys($bedsByClinic), array_values($bedsByClinic)) ?>
             data-unit="κλίνες"></div>
    </a>
</div>

<!-- Grafimata (opws ta "chart widgets" tou Filament) -->
<div class="chart-grid">
    <section class="card chart-card">
        <div class="chart-head">
            <h2>Ραντεβού ανά ημέρα</h2>
            <select class="chart-range" data-for="appointments-chart" aria-label="Περίοδος">
                <option value="7">Τελευταίες 7 ημέρες</option>
                <option value="30" selected>Τελευταίες 30 ημέρες</option>
                <option value="90">Τελευταίες 90 ημέρες</option>
            </select>
        </div>
        <div class="chart" id="appointments-chart" data-range="30" data-unit="ραντεβού"
             <?= chart_attrs('line', $apptLabels, $apptValues) ?>></div>
    </section>

    <section class="card chart-card">
        <div class="chart-head">
            <h2>Ομάδες αίματος</h2>
        </div>
        <div class="chart" data-unit="φάκελοι" <?= chart_attrs('doughnut', array_keys($bloodTypes), array_values($bloodTypes)) ?>></div>
    </section>

    <section class="card chart-card">
        <div class="chart-head">
            <h2>Απόθεμα φαρμάκων ανά κλινική</h2>
        </div>
        <div class="chart" data-unit="τεμάχια" <?= chart_attrs('bar', array_keys($stockByClinic), array_values($stockByClinic)) ?>></div>
    </section>

    <section class="card chart-card">
        <div class="chart-head">
            <h2>Ασθενείς ανά κλινική</h2>
        </div>
        <div class="chart" data-unit="ασθενείς" <?= chart_attrs('bar', array_keys($patientsByClinic), array_values($patientsByClinic)) ?>></div>
    </section>
</div>

<!-- Xamilo apothema: syndesmos stin epeksergasia gia na ayksithei h posotita -->
<section class="card">
    <div class="chart-head">
        <h2>Χαμηλό απόθεμα
            <?php if ($lowStock): ?><span class="badge badge-danger"><?= count($lowStock) ?></span><?php endif; ?>
        </h2>
        <a href="clinic_medications.php?low=1">Προβολή όλων</a>
    </div>
    <?php if (!$lowStock): ?>
        <p class="flash-success">Όλα τα φάρμακα έχουν επαρκές απόθεμα (τουλάχιστον <?= LOW_STOCK ?> τεμάχια).</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Κλινική</th>
                        <th scope="col">Φάρμακο</th>
                        <th scope="col">Ποσότητα</th>
                        <th scope="col">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lowStock as $row): ?>
                        <tr>
                            <td><?= e($row['ClinicName']) ?></td>
                            <td><?= e($row['MedicationName']) ?></td>
                            <td>
                                <span class="badge badge-danger">
                                    <?= (int) $row['Quantity'] === 0 ? 'Εξαντλήθηκε' : (int) $row['Quantity'] . ' τεμ.' ?>
                                </span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-secondary" href="clinic_medications.php?<?= e(http_build_query(['edit_clinic' => $row['ClinicName'], 'edit_medication' => $row['MedicationId']])) ?>">Αλλαγή ποσότητας</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card">
    <h2><?= e($upcomingTitle) ?></h2>
    <?php if (!$upcoming): ?>
        <p class="muted">Δεν υπάρχουν ραντεβού.</p>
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
