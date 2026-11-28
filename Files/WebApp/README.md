ΝΟΣΟΚΟΜΕΙΟ - Διαδικτυακή εφαρμογή (Ζητούμενο 10)
================================================

Καθαρή PHP + HTML + CSS + JavaScript, χωρίς framework.
Απαιτεί XAMPP (Apache + MariaDB, PHP 8).


1. Εκκίνηση XAMPP
-----------------
Ανοίξτε το XAMPP Control Panel και πατήστε Start στα Apache και MySQL.

Αν το MySQL δεν ξεκινά, η θύρα 3306 είναι πιασμένη από άλλη εγκατάσταση
MySQL. Σταματήστε την από τα Windows Services (services.msc).


2. Φόρτωση της βάσης
--------------------
Από το κουμπί "Shell" του XAMPP:

    mysql -u root < "<διαδρομή>\Create_and_insert_full.sql"

ή από το phpMyAdmin (http://localhost/phpmyadmin): Import -> το αρχείο .sql.

Το αρχείο δημιουργεί από την αρχή τη βάση nosokomeio με όλα τα δεδομένα.
Η εφαρμογή συνδέεται ως root χωρίς κωδικό (προεπιλογή XAMPP).
Οι ρυθμίσεις σύνδεσης βρίσκονται στο config/db.php.


3. Άνοιγμα της εφαρμογής
------------------------
Αντιγράψτε τον φάκελο της εφαρμογής μέσα στο C:\xampp\htdocs\ με όνομα
nosokomeio, ή δημιουργήστε σύνδεσμο (cmd):

    mklink /J C:\xampp\htdocs\nosokomeio "<διαδρομή>\WebApp"

και ανοίξτε στον browser:

    http://localhost/nosokomeio/


4. Σελίδες
----------
Κάθε σελίδα αντιστοιχεί σε έναν πίνακα και επιτρέπει εμφάνιση, εισαγωγή
και διαγραφή εγγραφών.

  patients.php              Patient              (Μέλος 1)
  medical_records.php       MedicalRecord        (Μέλος 1)
  clinics.php               Clinic               (Μέλος 1)
  rooms.php                 Room                 (Μέλος 1)
  doctors.php               Doctor               (Μέλος 2)
  specialties.php           Specialty            (Μέλος 2)
  clinic_medications.php    ClinicMedication     (Μέλος 2)
  appointments.php          Appointment          (Μέλος 3)
  medications.php           Medication           (Μέλος 3)
  suppliers.php             Supplier             (Μέλος 3)
  medication_suppliers.php  MedicationSupplier   (Μέλος 3)


5. Δομή
-------
  config/db.php            σύνδεση PDO με τη βάση
  includes/functions.php   κοινές συναρτήσεις: e(), flash(), csrf, redirect,
                           post_string(), μηνύματα σφαλμάτων βάσης
  includes/header.php      κεφαλίδα και μενού
  includes/footer.php      κλείσιμο σελίδας
  assets/css/style.css     εμφάνιση
  assets/js/main.js        επιβεβαίωση διαγραφής, αναζήτηση σε πίνακες


6. Ασφάλεια
-----------
- Όλα τα ερωτήματα είναι prepared statements (προστασία από SQL injection).
- Κάθε τιμή που εμφανίζεται περνά από htmlspecialchars (προστασία από XSS).
- Κάθε φόρμα έχει CSRF token.
- Η διαγραφή γίνεται μόνο με POST και μετά από κάθε POST γίνεται redirect.
- Όλα τα πεδία ελέγχονται και στον server πριν από την εισαγωγή.
