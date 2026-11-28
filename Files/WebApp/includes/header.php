<?php
$pageTitle = $pageTitle ?? 'Νοσοκομείο';
$activePage = $activePage ?? pathinfo($_SERVER['SCRIPT_NAME'], PATHINFO_FILENAME);
$menu = [
    '' => ['index' => 'Αρχική'],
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
$notice = get_flash();
?>
<!doctype html>
<html lang="el">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <nav class="container" aria-label="Κύριο μενού">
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
            <?php if (count($links) > 1): ?>
                <details class="nav-group"<?= isset($links[$activePage]) ? ' open' : '' ?>>
                    <summary><?= e($group) ?></summary>
            <?php endif; ?>
            <?php foreach ($links as $page => $label): ?>
                <a href="<?= e($page) ?>.php"<?= $activePage === $page ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if (count($links) > 1): ?>
                </details>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
</header>
<main class="container">
    <h1><?= e($pageTitle) ?></h1>
    <?php if ($notice !== null): ?>
        <p class="<?= $notice['type'] === 'success' ? 'flash-success' : 'flash-error' ?>" role="status">
            <?= e($notice['msg']) ?>
        </p>
    <?php endif; ?>
