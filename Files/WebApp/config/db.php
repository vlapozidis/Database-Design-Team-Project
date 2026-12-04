<?php
// =====================================================================
// Σύνδεση με τη βάση δεδομένων nosokomeio (Μέλος 1)
// Κάθε σελίδα κάνει: require 'config/db.php';  και μετά χρησιμοποιεί το $pdo
// =====================================================================

$DB_HOST = 'localhost';
$DB_NAME = 'nosokomeio';
$DB_USER = 'root';   // προεπιλογή του XAMPP
$DB_PASS = '';       // προεπιλογή του XAMPP: χωρίς κωδικό

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            // Κάθε σφάλμα της βάσης γίνεται PDOException, ώστε να το πιάνουμε με try/catch
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Κάθε γραμμή επιστρέφεται ως ['Στήλη' => τιμή]
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Πραγματικά prepared statements από τη MariaDB (προστασία από SQL injection)
            PDO::ATTR_EMULATE_PREPARES   => false,
            // Στο UPDATE το rowCount() μετράει τις γραμμές που βρέθηκαν (όχι μόνο όσες άλλαξαν),
            // ώστε "αποθήκευση χωρίς αλλαγές" να μη μοιάζει με "η εγγραφή δεν βρέθηκε"
            PDO::MYSQL_ATTR_FOUND_ROWS   => true,
        ]
    );
} catch (PDOException $ex) {
    // Δεν δείχνουμε το τεχνικό μήνυμα στον χρήστη, μόνο τι να ελέγξει
    http_response_code(500);
    exit('Δεν ήταν δυνατή η σύνδεση με τη βάση δεδομένων. '
       . 'Ελέγξτε ότι τρέχει η MySQL στο XAMPP και ότι έχει φορτωθεί η βάση nosokomeio.');
}
