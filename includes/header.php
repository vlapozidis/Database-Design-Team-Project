<?php
$pageTitle = $pageTitle ?? 'Νοσοκομείο';
$activePage = $activePage ?? pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_FILENAME);
$menu = [
    '' => ['index' => 'Αρχική', 'knowledge_base' => 'Βάση γνώσεων'],
    'Ασθενείς' => ['patients' => 'Ασθενείς', 'medical_records' => 'Ιατρικοί φάκελοι'],
    'Προσωπικό' => ['doctors' => 'Γιατροί', 'specialties' => 'Ειδικότητες'],
    'Ραντεβού' => ['appointments' => 'Ραντεβού'],
    'Χώροι' => ['clinics' => 'Κλινικές', 'rooms' => 'Δωμάτια'],
    'Φάρμακα' => [
        'medications' => 'Φάρμακα',
        'suppliers' => 'Προμηθευτές',
        'medication_suppliers' => 'Φάρμακα ανά προμηθευτή',
        'clinic_medications' => 'Απόθεμα ανά κλινική',
    ],
];
// Σύνδεσμος "προσθήκη" κάτω από κάθε σελίδα: ανοίγει την καρτέλα της φόρμας (#new)
$addLabels = [
    'patients'             => 'Νέος ασθενής',
    'medical_records'      => 'Νέος φάκελος',
    'doctors'              => 'Νέος γιατρός',
    'specialties'          => 'Νέα ειδικότητα',
    'appointments'         => 'Νέο ραντεβού',
    'clinics'              => 'Νέα κλινική',
    'rooms'                => 'Νέο δωμάτιο',
    'medications'          => 'Νέο φάρμακο',
    'suppliers'            => 'Νέος προμηθευτής',
    'medication_suppliers' => 'Νέα σύνδεση',
    'clinic_medications'   => 'Νέο απόθεμα',
];
// Εικονίδια μενού: απλά SVG γραμμής (χωρίς εξωτερικά αρχεία), ένα ανά ομάδα
$iconPaths = [
    'Αρχική'    => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/>',
    'Βάση γνώσεων' => '<path d="M4 19.5V5a2 2 0 0 1 2-2h14v15H6.5a2.5 2.5 0 0 0 0 5H20"/><path d="M9 7h7M9 11h5"/>',
    'Ασθενείς'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
    'Προσωπικό' => '<path d="M6 3v6a4 4 0 0 0 8 0V3"/><path d="M10 13v3a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="12" r="2"/>',
    'Ραντεβού'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'Χώροι'     => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 21v-4h6v4M12 7v4M10 9h4"/>',
    'Φάρμακα'   => '<rect x="2.5" y="8.5" width="19" height="7" rx="3.5" transform="rotate(-45 12 12)"/><path d="M9.5 9.5l5 5"/>',
];
function nav_icon(array $iconPaths, string $name): string
{
    $paths = $iconPaths[$name] ?? '';
    return '<svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">' . $paths . '</svg>';
}

$notice = get_flash();
?>
<!doctype html>
<html lang="el">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · HospiTech</title>
    <!-- Εικονίδιο καρτέλας: το λογότυπο του μενού (το ?v= αναγκάζει τον browser να πάρει το νέο) -->
    <link rel="icon" type="image/png" sizes="64x64" href="assets/img/favicon.png?v=<?= filemtime(dirname(__DIR__) . '/assets/img/favicon.png') ?>">
    <link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
    <!-- ?v= αλλάζει σε κάθε αλλαγή του CSS, ώστε ο browser να μη δείχνει παλιό αντίγραφο -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/style.css') ?>">
    <script>
        // Σκούρο θέμα: εφαρμόζεται πριν σχεδιαστεί η σελίδα, ώστε να μην "αναβοσβήνει" λευκό
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>
</head>
<body>
<script>
    // Αν ο χρήστης είχε κλείσει το μενού, μένει κλειστό (πριν σχεδιαστεί η σελίδα)
    if (localStorage.getItem('sidebar') === 'collapsed') {
        document.body.classList.add('sidebar-collapsed');
    }
</script>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-top">
        <a class="brand" href="index.php">
            <span class="brand-logo"><img src="assets/img/logo.png" alt="" width="40" height="40"></span>
            <span class="brand-name">HospiTech</span>
        </a>
        <div class="sidebar-buttons">
            <button type="button" class="sidebar-toggle" aria-controls="sidebar"
                    aria-expanded="true" aria-label="Απόκρυψη / εμφάνιση μενού" title="Απόκρυψη / εμφάνιση μενού">‹</button>
        </div>
    </div>

    <!-- Πλευρικό μενού: κάθε ομάδα ανοίγει/κλείνει (details), κάθε σελίδα έχει και "προσθήκη" -->
    <nav aria-label="Κύριο μενού">
        <?php foreach ($menu as $group => $links): ?>
            <?php
            $links = array_filter(
                $links,
                static fn ($page) => is_file(dirname(__DIR__) . '/' . $page . '.php'),
                ARRAY_FILTER_USE_KEY
            );
            if (!$links) {
                continue;
            }
            ?>
            <?php if ($group === ''): ?>
                <?php foreach ($links as $page => $label): ?>
                    <a class="nav-link" href="<?= e($page) ?>.php" title="<?= e($label) ?>"<?= $activePage === $page ? ' aria-current="page"' : '' ?>>
                        <?= nav_icon($iconPaths, $label) ?><span class="nav-text"><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <details class="nav-group" data-group="<?= e($group) ?>" open>
                    <summary class="nav-group-title" title="<?= e($group) ?>">
                        <?= nav_icon($iconPaths, $group) ?><span class="nav-text"><?= e($group) ?></span>
                    </summary>
                    <?php foreach ($links as $page => $label): ?>
                        <a class="nav-sublink" href="<?= e($page) ?>.php"<?= $activePage === $page ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
                        <?php if (isset($addLabels[$page])): ?>
                            <a class="nav-sublink nav-add" href="<?= e($page) ?>.php#new">+ <?= e($addLabels[$page]) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </details>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <!-- Κάτω από το μενού: έκδοση της εφαρμογής -->
    <div class="sidebar-bottom">
        <span class="app-version" title="HospiTech έκδοση <?= e(APP_VERSION) ?>">
            <span class="nav-text">Έκδοση </span>v<?= e(APP_VERSION) ?>
        </span>
    </div>
</aside>
<!-- Σκίαση πίσω από το μενού στο κινητό: με κλικ εδώ κλείνει το μενού -->
<div class="nav-backdrop" aria-hidden="true"></div>
<main class="content">
    <!-- Τίτλος σελίδας αριστερά, διακόπτης θέματος (φωτεινό / σκούρο) πάνω δεξιά -->
    <div class="page-header">
        <!-- ☰: ανοίγει το μενού στο κινητό (σε μεγάλες οθόνες δεν φαίνεται) -->
        <button type="button" class="menu-btn" aria-controls="sidebar" aria-expanded="false" aria-label="Άνοιγμα μενού">
            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1><?= e($pageTitle) ?></h1>
        <button type="button" class="theme-switch" role="switch" aria-checked="false"
                aria-label="Σκούρο θέμα" title="Φωτεινό / σκούρο θέμα">
            <span class="theme-switch-knob" aria-hidden="true">
                <svg class="nav-icon icon-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg class="nav-icon icon-moon" viewBox="0 0 24 24"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/></svg>
            </span>
        </button>
    </div>
    <?php if ($notice !== null): ?>
        <p class="<?= $notice['type'] === 'success' ? 'flash-success' : 'flash-error' ?>" role="status">
            <?= e($notice['msg']) ?>
        </p>
    <?php endif; ?>
