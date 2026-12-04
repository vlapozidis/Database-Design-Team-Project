USE nosokomeio;


-- =====================================================================
-- ΖΗΤΟΥΜΕΝΟ 4
-- Συμπεριλάβετε στον κώδικα SQL τουλάχιστον τρία Ερωτήματα, όπου:
--   a. Σε ένα τουλάχιστον να συμμετέχει ο τελεστής "like".
--   b. Σε ένα τουλάχιστον να γίνεται φιλτράρισμα και ταξινόμηση.
--   c. Σε ένα τουλάχιστον να συμμετέχει ένας ή παραπάνω λογικοί
--      τελεστές ("and", "or", "not").
-- =====================================================================

-- 4a. Να βρείτε όλους τους ασθενείς που το επώνυμό τους ξεκινάει από "Pa".
--     Εμφανίστε κωδικό, επώνυμο και όνομα.
SELECT Id, LastName, FirstName
FROM Patient
WHERE LastName LIKE 'Pa%';


-- 4b. Να εμφανίσετε τους γιατρούς με περισσότερα από 10 έτη υπηρεσίας,
--     ταξινομημένους κατά μισθό από τον μεγαλύτερο στον μικρότερο.
--     Εμφανίστε ΑΜ, ονοματεπώνυμο, έτη υπηρεσίας και μισθό.
SELECT AM, FirstName, LastName, YearsOfService, Salary
FROM Doctor
WHERE YearsOfService > 10
ORDER BY Salary DESC;


-- 4c. Να βρείτε τις γυναίκες ασθενείς που νοσηλεύονται στην Kardiologiki
--     ή στην Pathologiki.

SELECT Id, LastName, FirstName, ClinicName
FROM Patient
WHERE Gender = 'F'                                        
AND (ClinicName = 'Kardiologiki' OR ClinicName = 'Pathologiki');   



-- =====================================================================
-- ΖΗΤΟΥΜΕΝΟ 5
-- Συμπεριλάβετε στον κώδικα SQL τουλάχιστον δύο Ερωτήματα στα οποία να
-- συμμετέχουν συναθροιστικές συναρτήσεις ("count", "sum", "avg", "max",
-- "min") και να γίνεται ομαδοποίηση ("group by").
-- =====================================================================

-- 5.1 Για κάθε κλινική εμφανίστε πόσους γιατρούς έχει και πόσο κοστίζουν
--     συνολικά οι μισθοί τους. Εμφανίστε μόνο τις κλινικές όπου οι
--     μισθοί ξεπερνούν συνολικά τα 6000, από τη μεγαλύτερη μισθοδοσία
--     προς τη μικρότερη.
SELECT ClinicName,
       COUNT(AM)   AS Doctors,
       SUM(Salary) AS Synolikos_Misthos
FROM Doctor
GROUP BY ClinicName
HAVING SUM(Salary) > 6000
ORDER BY Synolikos_Misthos DESC;


-- 5.2 Για κάθε κλινική που έχει τουλάχιστον 2 δωμάτια, εμφανίστε πόσα
--     δωμάτια έχει και πόσες κλίνες έχει συνολικά, από την κλινική με
--     τις περισσότερες κλίνες προς αυτήν με τις λιγότερες.
SELECT ClinicName,
       COUNT(RoomNumber)   AS Plithos_Dwmatiwn,
       SUM(Number_of_beds) AS Synolikes_Klines
FROM Room
GROUP BY ClinicName
HAVING COUNT(RoomNumber) >= 2
ORDER BY Synolikes_Klines DESC;


-- 5.3 Να βρείτε τους γιατρούς που παίρνουν μισθό μεγαλύτερο από τον μέσο
--     μισθό όλων των γιατρών. Να εμφανίσετε ονοματεπώνυμο και μισθό.
SELECT FirstName, LastName, Salary
FROM Doctor
WHERE Salary > (SELECT AVG(Salary) FROM Doctor);


-- 5.4 Για κάθε προμηθευτή εμφανίστε την επωνυμία του, πόσα φάρμακα
--     προμηθεύει και τη μέση τιμή τους. Να εμφανίζονται ΟΛΟΙ οι
--     προμηθευτές, και όσοι δεν προμηθεύουν κανένα φάρμακο να έχουν 0.
--     (Αναμενόμενο: 7 γραμμές, ο Iatrika Proionta Xanthis με 0.
--      Προσοχή: COUNT(*) και COUNT(στήλη) δεν δίνουν το ίδιο εδώ)
SELECT Supplier.CompanyName, COUNT(MedicationSupplier.MedicationId), IFNULL(AVG(Medication.Price), 0)
FROM Supplier
LEFT JOIN MedicationSupplier ON MedicationSupplier.SupplierId = Supplier.SupplierId
LEFT JOIN Medication ON Medication.MedicationId = MedicationSupplier.MedicationId
GROUP BY Supplier.SupplierId, Supplier.CompanyName;



-- =====================================================================
-- ΖΗΤΟΥΜΕΝΟ 6
-- Συμπεριλάβετε στον κώδικα SQL τουλάχιστον ένα Ερώτημα στο οποίο να
-- συμμετέχει η εντολή "inner join" και τουλάχιστον ένα Ερώτημα στο
-- οποίο να συμμετέχει η εντολή "left join".
-- =====================================================================

-- 6.1 INNER JOIN
--     Να εμφανίσετε τα ραντεβού με γιατρούς χειρουργικής κατηγορίας
--     (Category = 'Xeirourgikh'): ημερομηνία, ονοματεπώνυμο ασθενή,
--     ονοματεπώνυμο γιατρού και ειδικότητα του γιατρού, ταξινομημένα
--     κατά ημερομηνία.
--     (Αναμενόμενο: 5 γραμμές, πρώτο το ραντεβού της 2026-11-22.
--      Χρειάζεστε 4 πίνακες)
SELECT a.AppointmentDate,
       p.FirstName, p.LastName,
       d.FirstName, d.LastName,
       s.SpecialtyName
FROM Patient p
JOIN Appointment a ON p.Id = a.PatientId
JOIN Doctor d      ON a.DoctorAM = d.AM
JOIN Specialty s   ON d.SpecialtyName = s.SpecialtyName
WHERE s.Category = 'Xeirourgikh'
ORDER BY a.AppointmentDate;


-- 6.2 LEFT JOIN
--     Να εμφανίσετε όλους τους γιατρούς με το πλήθος των ραντεβού τους,
--     μαζί με όσους δεν έχουν κανένα ραντεβού (να φαίνεται 0),
--     από τον πιο απασχολημένο προς τον λιγότερο.
--     (Αναμενόμενο: 12 γραμμές, δύο γιατροί με 0)
SELECT d.AM, d.FirstName, d.LastName,
       COUNT(a.AppointmentId) AS Plithos
FROM Doctor d
LEFT JOIN Appointment a ON a.DoctorAM = d.AM
GROUP BY d.AM, d.FirstName, d.LastName
ORDER BY Plithos DESC;


-- 6.3 LEFT JOIN
--     Να βρείτε τους ασθενείς που δεν έχουν κλείσει κανένα ραντεβού.
--     Εμφανίστε κωδικό, ονοματεπώνυμο και κλινική.
--     (Αναμενόμενο: 2 γραμμές)
SELECT Patient.Id, Patient.LastName, Patient.FirstName, Patient.ClinicName
FROM Patient
LEFT JOIN Appointment ON Appointment.PatientId = Patient.Id
WHERE Appointment.AppointmentId IS NULL;




-- =====================================================================
-- ΖΗΤΟΥΜΕΝΟ 7
-- Συμπεριλάβετε στον κώδικα SQL τη δημιουργία τουλάχιστον μίας Όψης
-- (View) στην οποία να περιέχονται Στήλες από τουλάχιστον τρεις
-- Πίνακες, αλλά και του Ερωτήματος για την εμφάνισή όλων των δεδομένων
-- της.
-- =====================================================================

-- 7.1 Να φτιάξετε μια όψη με την καρτέλα κάθε ασθενή: κωδικό,
--     ονοματεπώνυμο, ομάδα αίματος (από τον ιατρικό φάκελο), κλινική
--     όπου νοσηλεύεται, τηλέφωνο της κλινικής, και πόσα ραντεβού έχει
--     κλείσει (0 αν κανένα).
--     Μετά:
--       α) εμφανίστε όλα τα δεδομένα της όψης
--       β) χρησιμοποιήστε την όψη για να βρείτε τους ασθενείς με ομάδα
--          αίματος O+ ή O-

-- Δημιουργία όψης
CREATE VIEW MedicalCard AS
SELECT p.Id, p.FirstName, p.LastName,
       m.BloodType,
       p.ClinicName, c.Phone AS ClinicPhone,
       COUNT(ap.AppointmentId) AS Plithos_Rantevou
FROM Patient p
JOIN MedicalRecord m     ON m.PatientId = p.Id
JOIN Clinic c            ON c.Name = p.ClinicName
LEFT JOIN Appointment ap ON ap.PatientId = p.Id
GROUP BY p.Id, p.FirstName, p.LastName, m.BloodType, p.ClinicName, c.Phone;

-- Εμφάνιση όψης
SELECT * FROM MedicalCard;

SELECT * FROM MedicalCard
WHERE BloodType IN ('O+', 'O-');


-- 7.2 Να φτιάξετε μια όψη με την καρτέλα κάθε γιατρού: ΑΜ, ονοματεπώνυμο,
--     ειδικότητα, κατηγορία ειδικότητας, κλινική όπου εργάζεται, email
--     της κλινικής, και πόσα ραντεβού έχει (0 αν κανένα).
--     Μετά:
--       α) εμφανίστε όλα τα δεδομένα της όψης
--          (Αναμενόμενο: 12 γραμμές, οι Petridis και Tsiouri με 0 ραντεβού)
--       β) χρησιμοποιήστε την όψη για να βρείτε τους γιατρούς χειρουργικής
--          κατηγορίας (Xeirourgikh) που έχουν τουλάχιστον ένα ραντεβού
--          (Αναμενόμενο: 4 γραμμές)

-- Δημιουργία όψης
CREATE VIEW DoctorCard AS
SELECT Doctor.AM, Doctor.FirstName, Doctor.LastName,          
       Doctor.SpecialtyName, Specialty.Category,              
       Doctor.ClinicName, Clinic.Email AS ClinicEmail,        
       COUNT(Appointment.AppointmentId) AS Plithos_Rantevou
FROM Doctor
JOIN Specialty ON Specialty.SpecialtyName = Doctor.SpecialtyName  
JOIN Clinic ON Clinic.Name = Doctor.ClinicName                     
LEFT JOIN Appointment ON Appointment.DoctorAM = Doctor.AM          
GROUP BY Doctor.AM, Doctor.FirstName, Doctor.LastName,             
         Doctor.SpecialtyName, Specialty.Category,                 
         Doctor.ClinicName, Clinic.Email;                          

-- Εμφάνιση όψης
SELECT * FROM DoctorCard;                                         

SELECT * FROM DoctorCard
WHERE Category = 'Xeirourgikh' AND Plithos_Rantevou >= 1;  




-- =====================================================================
-- ΖΗΤΟΥΜΕΝΟ 8
-- Συμπεριλάβετε στον κώδικα SQL τη δημιουργία τουλάχιστον μίας
-- Διαδικασίας (Procedure), αλλά και εντολής ή εντολών για τη
-- χρησιμοποίησή της.
-- =====================================================================

-- 8.1 Να φτιάξετε μια διαδικασία που παίρνει ΑΜ γιατρού και ποσοστό
--     αύξησης (π.χ. 10 για 10%) και αυξάνει τον μισθό του γιατρού. Αν ο
--     γιατρός υπάρχει, εμφανίζει τα στοιχεία του με τον νέο μισθό. Αν δεν
--     υπάρχει, εμφανίζει το μήνυμα "Ο γιατρός δεν βρέθηκε".
--     Καλέστε τη δύο φορές:
--       - για τον γιατρό 10009 με αύξηση 10% (ο μισθός γίνεται 2640.00)
--       - για ΑΜ 99999 (πρέπει να βγει το μήνυμα)
DELIMITER $
DROP PROCEDURE IF EXISTS Auksish $

CREATE PROCEDURE Auksish(IN AMgiatrou INT, IN Pososto DECIMAL(5,2))
BEGIN
    IF EXISTS (SELECT AM FROM Doctor WHERE AM = AMgiatrou) THEN
        UPDATE Doctor
        SET Salary = Salary + Salary * Pososto / 100
        WHERE AM = AMgiatrou;

        SELECT AM, FirstName, LastName, Salary AS NewSalary
        FROM Doctor
        WHERE AM = AMgiatrou;
    ELSE
        SELECT 'Ο γιατρός δεν βρέθηκε' AS Minima;
    END IF;
END $

DELIMITER ;

CALL Auksish(10009, 10);   -- 2400.00 -> 2640.00
CALL Auksish(99999, 10);   -- Ο γιατρός δεν βρέθηκε



-- 8.2 Να φτιάξετε μια διαδικασία που παίρνει όνομα κλινικής, κωδικό
--     φαρμάκου και ποσότητα, και προσθέτει την ποσότητα στο απόθεμα της
--     κλινικής:
--       - Αν η κλινική δεν υπάρχει, εμφανίζει "Η κλινική δεν βρέθηκε".
--       - Αν η κλινική έχει ήδη το φάρμακο, αυξάνει την ποσότητα.
--       - Αν δεν το έχει, το προσθέτει ως νέα εγγραφή.
--     Στο τέλος εμφανίζει όλο το απόθεμα της κλινικής (όνομα φαρμάκου,
--     ποσότητα).
--     Καλέστε τη τρεις φορές:
--       - Kardiologiki, φάρμακο 1, ποσότητα 20 (η Paracetamol γίνεται 70)
--       - Neurologiki, φάρμακο 6, ποσότητα 10 (νέα εγγραφή: Insulin 10)
--       - Dermatologiki, φάρμακο 1, ποσότητα 5 (πρέπει να βγει το μήνυμα)

-- Δημιουργία διαδικασίας
DELIMITER $                                                 
DROP PROCEDURE IF EXISTS AuksishApothematos $               

CREATE PROCEDURE AuksishApothematos(IN Klinikh VARCHAR(50), IN FarmakoId INT, IN Posotita INT)   
BEGIN
    IF NOT EXISTS (SELECT Clinic.Name FROM Clinic WHERE Clinic.Name = Klinikh) THEN   
        SELECT 'Η κλινική δεν βρέθηκε' AS Minima;           
    ELSE
        IF EXISTS (SELECT 1 FROM ClinicMedication         
                   WHERE ClinicMedication.ClinicName = Klinikh AND ClinicMedication.MedicationId = FarmakoId) THEN
            UPDATE ClinicMedication
            SET Quantity = Quantity + Posotita
            WHERE ClinicMedication.ClinicName = Klinikh AND ClinicMedication.MedicationId = FarmakoId;
        ELSE
            INSERT INTO ClinicMedication (ClinicName, MedicationId, Quantity)   
            VALUES (Klinikh, FarmakoId, Posotita);
        END IF;

        SELECT Medication.Name, ClinicMedication.Quantity
        FROM ClinicMedication
        JOIN Medication ON Medication.MedicationId = ClinicMedication.MedicationId   
        WHERE ClinicMedication.ClinicName = Klinikh;
    END IF;
END $

DELIMITER ;                                               
-- Χρήση διαδικασίας
CALL AuksishApothematos('Kardiologiki', 1, 20);           
CALL AuksishApothematos('Neurologiki', 6, 10);              
CALL AuksishApothematos('Dermatologiki', 1, 5);             


-- =====================================================================
-- ΖΗΤΟΥΜΕΝΟ 9
-- Συμπεριλάβετε στον κώδικα SQL τη δημιουργία τουλάχιστον ενός
-- Εναύσματος (Trigger), αλλά και εντολής ή εντολών για τη
-- χρησιμοποίησή του.
-- =====================================================================

-- 9.1 Να φτιάξετε ένα έναυσμα στον πίνακα Medication που ελέγχει κάθε
--     νέο φάρμακο πριν μπει και το απορρίπτει με μήνυμα σφάλματος αν
--     η τιμή του είναι μηδέν ή αρνητική.
--     Δοκιμάστε το με δύο INSERT:
--       - φάρμακο Aspirin με τιμή 0 (σφάλμα)
--       - φάρμακο Aspirin με τιμή 2.80 (πρέπει να μπει κανονικά)
--     (Βοήθεια: BEFORE INSERT, NEW, SIGNAL SQLSTATE '45000')

-- Δημιουργία εναύσματος
DELIMITER $

DROP TRIGGER IF EXISTS ElegxosTimis $

CREATE TRIGGER ElegxosTimis
BEFORE INSERT ON Medication
FOR EACH ROW
BEGIN
    IF NEW.Price <= 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Η τιμή του φαρμάκου πρέπει να είναι θετική';
    END IF;
END $

DELIMITER ;

-- Χρήση εναύσματος
INSERT INTO Medication (Name, Price, Description)
VALUES ('Aspirin', 0, 'Analgitiko');      -- σφάλμα: τιμή 0

INSERT INTO Medication (Name, Price, Description)
VALUES ('Aspirin', 2.80, 'Analgitiko');   -- μπαίνει κανονικά

SELECT * FROM Medication WHERE Name = 'Aspirin';



-- 9.2 Να φτιάξετε ένα έναυσμα στον πίνακα Doctor που ελέγχει κάθε αλλαγή
--     μισθού πριν γίνει και την απορρίπτει με μήνυμα σφάλματος αν ο νέος
--     μισθός είναι μικρότερος από τον παλιό.
--     Δοκιμάστε το με δύο UPDATE στον γιατρό 10006 (μισθός 2600.00):
--       - νέος μισθός 2000 (σφάλμα, μείωση)
--       - νέος μισθός 2860 (αύξηση, πρέπει να γίνει κανονικά)
--     (Βοήθεια: BEFORE UPDATE, OLD, NEW, SIGNAL SQLSTATE '45000')

-- Δημιουργία εναύσματος
DELIMITER $                                              

DROP TRIGGER IF EXISTS ElegxosMisthou $                  

CREATE TRIGGER ElegxosMisthou
BEFORE UPDATE ON Doctor                                  
FOR EACH ROW                                             
BEGIN
    IF NEW.Salary < OLD.Salary THEN                      
        SIGNAL SQLSTATE '45000'                         
        SET MESSAGE_TEXT = 'Ο νέος μισθός δεν μπορεί να είναι μικρότερος από τον παλιό';
    END IF;
END $

DELIMITER ;                                            

-- Χρήση εναύσματος
UPDATE Doctor SET Salary = 2000 WHERE AM = 10006;       
UPDATE Doctor SET Salary = 2860 WHERE AM = 10006;       

SELECT AM, LastName, Salary FROM Doctor WHERE AM = 10006;   