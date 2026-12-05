-- HospiTech | Ειδικά Θέματα Βάσεων Δεδομένων | Εργασία, Μέρος 2ο
-- Ζητούμενα 2–9: σχήμα, αρχικά δεδομένα, ερωτήματα, όψεις, διαδικασίες και εναύσματα.
-- Εκτέλεση σε MariaDB/MySQL με πελάτη που υποστηρίζει DELIMITER.
-- ΠΡΟΣΟΧΗ: Το αρχείο διαγράφει και δημιουργεί ξανά τη βάση nosokomeio.
-- Εκτελέστε το σε δοκιμαστικό περιβάλλον ή αφού κρατήσετε αντίγραφο ασφαλείας.
-- Οι δοκιμές των διαδικασιών και οι επιτυχείς δοκιμές των εναυσμάτων αλλάζουν τα δεδομένα.
-- Οι ανεπιτυχείς δοκιμές εμφανίζουν το αναμενόμενο μήνυμα χωρίς να διακόπτουν το αρχείο.
SET NAMES utf8mb4;

-- =====================================================================
-- ΖΗΤΟΥΜΕΝΟ 2
-- Υλοποιήστε την εκτεταμένη Βάση Δεδομένων σε κώδικα SQL, όπως αυτή
-- προέκυψε από τα ζητούμενα 4 και 5, του 1ου μέρους της εργασίας σας.
-- =====================================================================
DROP DATABASE IF EXISTS nosokomeio;
CREATE DATABASE nosokomeio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nosokomeio;
-- CLINIC
CREATE TABLE Clinic (
    Name             VARCHAR(50) NOT NULL,
    Area             DOUBLE NOT NULL,
    Phone            VARCHAR(10) NOT NULL,
    Email            VARCHAR(100) NOT NULL,
    YearBuilt        YEAR NOT NULL,
    SupervisorName   VARCHAR(50) NOT NULL,
    PRIMARY KEY (Name)
);
-- SPECIALTY
CREATE TABLE Specialty (
    SpecialtyName    VARCHAR(50) NOT NULL,
    Category         VARCHAR(30) NOT NULL,
    Description      TEXT NULL,
    PRIMARY KEY (SpecialtyName)
);
-- PATIENT
CREATE TABLE Patient (
    Id               CHAR(7) NOT NULL,
    LastName         VARCHAR(30) NOT NULL,
    FirstName        VARCHAR(20) NOT NULL,
    DateOfBirth      DATE NOT NULL,
    Gender           ENUM('M', 'F') NOT NULL,
    ClinicName       VARCHAR(50) NOT NULL,      
    PRIMARY KEY (Id),
    FOREIGN KEY (ClinicName) REFERENCES Clinic(Name)
);
-- DOCTOR
CREATE TABLE Doctor (
    AM               INT NOT NULL CHECK (AM BETWEEN 10000 AND 99999),
    FirstName        VARCHAR(20) NOT NULL,
    LastName         VARCHAR(30) NOT NULL,
    YearsOfService   INT NOT NULL CHECK (YearsOfService BETWEEN 0 AND 50),
    Salary           DECIMAL(8,2) NOT NULL,
    ClinicName       VARCHAR(50) NOT NULL,       
    SpecialtyName    VARCHAR(50) NOT NULL,       
    PRIMARY KEY (AM),
    FOREIGN KEY (ClinicName) REFERENCES Clinic(Name),
    FOREIGN KEY (SpecialtyName) REFERENCES Specialty(SpecialtyName)
);
-- MEDICAL RECORD
CREATE TABLE MedicalRecord (
    RecordId         INT NOT NULL AUTO_INCREMENT,
    AMKA             CHAR(11) NOT NULL,
    CreationDate     DATE NOT NULL,              
    BloodType        ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    PatientId        CHAR(7) NOT NULL,
    PRIMARY KEY (RecordId),
    UNIQUE (AMKA),
    UNIQUE (PatientId),                          
    FOREIGN KEY (PatientId) REFERENCES Patient(Id)
);
-- MEDICATION
CREATE TABLE Medication (
    MedicationId     INT NOT NULL AUTO_INCREMENT,
    Name             VARCHAR(50) NOT NULL,
    Price            DECIMAL(8,2) NOT NULL,
    Description      TEXT,
    PRIMARY KEY (MedicationId)
);
-- SUPPLIER
CREATE TABLE Supplier (
    SupplierId       INT NOT NULL AUTO_INCREMENT,
    CompanyName      VARCHAR(50) NOT NULL,
    CompanyType      VARCHAR(30) NOT NULL,
    Phone            VARCHAR(15) NOT NULL,
    Email            VARCHAR(100) NOT NULL,
    PRIMARY KEY (SupplierId)
);
-- MEDICATION SUPPLIER
CREATE TABLE MedicationSupplier (
    MedicationId     INT NOT NULL,
    SupplierId       INT NOT NULL,
    PRIMARY KEY (MedicationId, SupplierId),      
    FOREIGN KEY (MedicationId) REFERENCES Medication(MedicationId)
        ON DELETE CASCADE,
    FOREIGN KEY (SupplierId) REFERENCES Supplier(SupplierId)
        ON DELETE CASCADE
);

-- CLINIC MEDICATION 
CREATE TABLE ClinicMedication (
    ClinicName       VARCHAR(50) NOT NULL,
    MedicationId     INT NOT NULL,
    Quantity         INT NOT NULL CHECK (Quantity >= 0),
    PRIMARY KEY (ClinicName, MedicationId),
    FOREIGN KEY (ClinicName) REFERENCES Clinic(Name)
        ON DELETE CASCADE,
    FOREIGN KEY (MedicationId) REFERENCES Medication(MedicationId)
        ON DELETE CASCADE
);
-- ROOM
CREATE TABLE Room (
    ClinicName       VARCHAR(50) NOT NULL,
    RoomNumber       INT NOT NULL,
    Floor            INT NOT NULL,
    Number_of_beds	 INT NOT NULL, 
    PRIMARY KEY (ClinicName, RoomNumber),        
    FOREIGN KEY (ClinicName) REFERENCES Clinic(Name)
);
-- APPOINTMENT
CREATE TABLE Appointment (
    AppointmentId    INT NOT NULL AUTO_INCREMENT,
    AppointmentDate  DATETIME NOT NULL,
    Reason           VARCHAR(100),               
    PatientId        CHAR(7) NOT NULL,           
    DoctorAM         INT NOT NULL,               
    PRIMARY KEY (AppointmentId),
    -- A doctor cannot have two appointments at the same time.
    UNIQUE (DoctorAM, AppointmentDate),
    FOREIGN KEY (PatientId) REFERENCES Patient(Id),
    FOREIGN KEY (DoctorAM) REFERENCES Doctor(AM)
);

-- =====================================================================
-- ΖΗΤΟΥΜΕΝΟ 3
-- Εισάγετε δεδομένα σε όλους τους Πίνακες της Βάσης Δεδομένων σας,
-- έτσι ώστε:
--   a. Να υπάρχουν τουλάχιστον πέντε Εγγραφές σε κάθε Πίνακα.
--   b. Να υλοποιούνται όλες οι πληθικότητες των Συσχετίσεων. (π.χ. σε
--      μία Συσχέτιση N:M, θα πρέπει να υπάρχει τουλάχιστον μία Εγγραφή
--      από τον πρώτο Πίνακα που να συσχετίζεται με τουλάχιστον δύο
--      Εγγραφές από το δεύτερο Πίνακα, καθώς επίσης και τουλάχιστον μία
--      Εγγραφή από το δεύτερο Πίνακα που να συσχετίζεται με τουλάχιστον
--      δύο Εγγραφές από τον πρώτο Πίνακα).
-- =====================================================================
-- CLINIC
INSERT INTO Clinic (Name, Area, Phone, Email, YearBuilt, SupervisorName)
VALUES
('Kardiologiki', 120.50, '2310123456', 'kardiologiki@hospital.gr', 1998, 'Nikolaos Papadopoulos'),
('Pathologiki', 200.00, '2310234567', 'pathologiki@hospital.gr', 2005, 'Maria Georgiou'),
('Orthopediki', 95.75, '2310345678', 'orthopediki@hospital.gr', 2012, 'Ioannis Dimitriou'),
('Paidiatriki', 150.00, '2310456789', 'paidiatriki@hospital.gr', 2015, 'Eleni Konstantinou'),
('Neurologiki', 110.25, '2310567890', 'neurologiki@hospital.gr', 2020, 'Georgios Athanasiou'),
('Xeirourgiki', 180.00, '2310678901', 'xeirourgiki@hospital.gr', 2001, 'Konstantinos Alexiou'),
('Oftalmologiki', 85.50, '2310789012', 'oftalmologiki@hospital.gr', 2018, 'Despoina Markou');
-- SPECIALTY
INSERT INTO Specialty (SpecialtyName, Category, Description)
VALUES
('Kardiologia', 'Pathologikh', 'Diagnosi kai therapeia pathiseon tis kardias'),
('Genikh Iatrikh', 'Pathologikh', 'Genikh diagnosi kai parakolouthisi asthenon'),
('Orthopediki', 'Xeirourgikh', 'Therapeia pathiseon ton oston kai ton arthroseon'),
('Neurologia', 'Pathologikh', 'Pathiseis tou neurikou systimatos'),
('Paidiatriki', 'Pathologikh', NULL),
('Xeirourgiki', 'Xeirourgikh', 'Genikes xeirourgikes epemvaseis'),
('Oftalmologia', 'Xeirourgikh', 'Pathiseis ton mation'),
('Gastrenterologia', 'Pathologikh', 'Pathiseis tou pepetikou systimatos');
-- PATIENT
INSERT INTO Patient (Id, LastName, FirstName, DateOfBirth, Gender, ClinicName)
VALUES
('AS00001', 'Antoniou', 'Georgios', '1975-03-12', 'M', 'Kardiologiki'),
('AS00002', 'Nikolaou', 'Eleni', '1988-07-25', 'F', 'Kardiologiki'),
('AS00003', 'Ioannou', 'Dimitrios', '1960-11-02', 'M', 'Pathologiki'),
('AS00004', 'Pappa', 'Sofia', '1992-01-18', 'F', 'Pathologiki'),
('AS00005', 'Karagiannis', 'Kostas', '1983-09-30', 'M', 'Orthopediki'),
('AS00006', 'Vasileiou', 'Anna', '2015-05-08', 'F', 'Paidiatriki'),
('AS00007', 'Georgiadou', 'Maria', '1958-12-04', 'F', 'Kardiologiki'),
('AS00008', 'Papadimitriou', 'Nikos', '1970-06-21', 'M', 'Pathologiki'),
('AS00009', 'Konstantinidis', 'Alexandros', '1995-02-14', 'M', 'Orthopediki'),
('AS00010', 'Theodorou', 'Christina', '1980-10-09', 'F', 'Xeirourgiki'),
('AS00011', 'Michailidis', 'Panagiotis', '1967-04-27', 'M', 'Xeirourgiki'),
('AS00012', 'Stavrou', 'Ioanna', '2001-08-16', 'F', 'Oftalmologiki'),
('AS00013', 'Lazaridis', 'Christos', '2018-11-30', 'M', 'Paidiatriki'),
('AS00014', 'Alexiou', 'Evangelia', '1949-01-05', 'F', 'Pathologiki');
-- DOCTOR
INSERT INTO Doctor (AM, FirstName, LastName, YearsOfService, Salary, ClinicName, SpecialtyName)
VALUES
(10001, 'Vladimiros', 'Pozidis', 15, 3200.00, 'Kardiologiki', 'Kardiologia'),
(10002, 'Dimitra', 'Dernektsi', 12, 2900.50, 'Kardiologiki', 'Kardiologia'),
(10003, 'Vasileios', 'Pasxalidis', 22, 3800.00, 'Pathologiki', 'Genikh Iatrikh'),
(10004, 'Petros', 'Petridis', 18, 3500.00, 'Pathologiki', 'Genikh Iatrikh'),
(10005, 'Mixalis', 'Xristodoulou', 30, 4200.00, 'Orthopediki', 'Orthopediki'),
(10006, 'Katerina', 'Papadaki', 8, 2600.00, 'Neurologiki', 'Neurologia'),
(10007, 'Georgios', 'Makris', 25, 4000.00, 'Xeirourgiki', 'Xeirourgiki'),
(10008, 'Eleni', 'Tsiouri', 10, 2800.00, 'Xeirourgiki', 'Xeirourgiki'),
(10009, 'Andreas', 'Karras', 5, 2400.00, 'Oftalmologiki', 'Oftalmologia'),
(10010, 'Sofia', 'Lamprou', 14, 3100.00, 'Pathologiki', 'Gastrenterologia'),
(10011, 'Nikolaos', 'Zervas', 20, 3700.00, 'Kardiologiki', 'Kardiologia'),
(10012, 'Ioanna', 'Rapti', 9, 2650.00, 'Orthopediki', 'Orthopediki');
-- MEDICAL RECORD
INSERT INTO MedicalRecord (AMKA, CreationDate, BloodType, PatientId)
VALUES
('12037501234', '2010-04-15', 'A+', 'AS00001'),
('25078802345', '2012-09-03', 'O+', 'AS00002'),
('02116003456', '2008-01-20', 'B-', 'AS00003'),
('18019204567', '2015-06-11', 'AB+', 'AS00004'),
('30098305678', '2018-02-27', 'O-', 'AS00005'),
('08051506789', '2015-05-10', 'A-', 'AS00006'),
('04125807891', '2005-03-18', 'B+', 'AS00007'),
('21067008912', '2009-07-02', 'A+', 'AS00008'),
('14029509123', '2016-10-25', 'O+', 'AS00009'),
('09108010234', '2011-01-13', 'A-', 'AS00010'),
('27046711345', '2007-05-30', 'AB-', 'AS00011'),
('16080112456', '2019-09-09', 'O+', 'AS00012'),
('30111813567', '2018-12-02', 'B+', 'AS00013'),
('05014914678', '2004-02-17', 'A+', 'AS00014');
-- MEDICATION
INSERT INTO Medication (MedicationId, Name, Price, Description)
VALUES
(1, 'Paracetamol', 2.50, 'Analgitiko kai antipyretiko'),
(2, 'Ibuprofen', 3.20, 'Antiflegmonodes'),
(3, 'Amoxicillin', 6.80, 'Antibiotiko'),
(4, 'Furosemide', 4.10, 'Diouritiko'),
(5, 'Diclofenac', 5.60, 'Antiflegmonodes gia ponous ton arthroseon'),
(6, 'Insulin', 18.90, NULL),
(7, 'Omeprazole', 4.90, 'Prostasia tou stomachou'),
(8, 'Atorvastatin', 7.30, 'Meiosi tis xolisterolis'),
(9, 'Metformin', 3.60, 'Antidiabitiko'),
(10, 'Latanoprost', 12.40, 'Ofthalmikes stagones gia glaukoma');
-- SUPPLIER
INSERT INTO Supplier (SupplierId, CompanyName, CompanyType, Phone, Email)
VALUES
(1, 'Farmakeutiki Thrakis', 'AE', '2531012345', 'info@farmthrakis.gr'),
(2, 'MedSupply Hellas', 'EPE', '2104567890', 'sales@medsupply.gr'),
(3, 'Pharma Nord', 'IKE', '2310987654', 'orders@pharmanord.gr'),
(4, 'BioFarm Kavalas', 'OE', '2510223344', 'contact@biofarm.gr'),
(5, 'Iatrika Proionta Xanthis', 'AE', '2541055667', 'info@iatrikaxanthis.gr'),
(6, 'Hellenic Pharma Logistics', 'AE', '2109876543', 'orders@hpl.gr'),
(7, 'Ygeia Distribution', 'EPE', '2310112233', 'info@ygeiadist.gr');
-- MEDICATION SUPPLIER
INSERT INTO MedicationSupplier (MedicationId, SupplierId)
VALUES
(1, 1),
(2, 1),
(3, 1),
(1, 2),
(4, 3),
(5, 4),
(6, 4),
(7, 2),
(8, 2),
(8, 6),
(9, 6),
(9, 4),
(2, 6),
(10, 7);
-- CLINIC MEDICATION
INSERT INTO ClinicMedication (ClinicName, MedicationId, Quantity)
VALUES
('Kardiologiki', 1, 50),
('Kardiologiki', 4, 30),
('Pathologiki', 1, 80),
('Pathologiki', 3, 40),
('Orthopediki', 1, 20),
('Orthopediki', 5, 35),
('Kardiologiki', 8, 25),
('Pathologiki', 7, 60),
('Pathologiki', 9, 45),
('Xeirourgiki', 1, 70),
('Xeirourgiki', 2, 40),
('Xeirourgiki', 3, 30),
('Oftalmologiki', 10, 15),
('Paidiatriki', 1, 25),
('Paidiatriki', 2, 20);
-- ROOM
INSERT INTO Room (ClinicName, RoomNumber, Floor, Number_of_beds)
VALUES
('Kardiologiki', 101, 1, 2),
('Kardiologiki', 102, 1, 3),
('Pathologiki', 201, 2, 4),
('Pathologiki', 202, 2, 2),
('Orthopediki', 101, 1, 3),
('Paidiatriki', 301, 3, 4),
('Pathologiki', 203, 2, 3),
('Xeirourgiki', 401, 4, 2),
('Xeirourgiki', 402, 4, 2),
('Oftalmologiki', 501, 5, 1),
('Neurologiki', 601, 6, 2),
('Paidiatriki', 302, 3, 3);
-- APPOINTMENT
INSERT INTO Appointment (AppointmentDate, Reason, PatientId, DoctorAM)
VALUES
('2026-11-20 09:00:00', 'Elegxos piesis', 'AS00001', 10001),
('2026-11-20 09:30:00', 'Ponos sto stithos', 'AS00002', 10001),
('2026-11-27 10:00:00', 'Epanelegxos', 'AS00001', 10002),
('2026-11-21 11:00:00', NULL, 'AS00003', 10003),
('2026-11-22 12:00:00', 'Ponos sto gonato', 'AS00005', 10005),
('2026-11-23 13:00:00', 'Ponokefalos', 'AS00006', 10006),
('2026-11-24 09:00:00', 'Prin tin epemvasi', 'AS00010', 10007),
('2026-11-24 10:00:00', 'Metegxeiritikos elegxos', 'AS00011', 10007),
('2026-11-25 11:30:00', 'Tholi orasi', 'AS00012', 10009),
('2026-11-26 08:30:00', 'Ponos stin koilia', 'AS00008', 10010),
('2026-11-26 09:00:00', NULL, 'AS00014', 10010),
('2026-11-28 12:00:00', 'Arrythmia', 'AS00007', 10011),
('2026-11-30 10:30:00', 'Fysikotherapeia', 'AS00009', 10012),
('2026-12-01 09:00:00', 'Elegxos piesis', 'AS00001', 10011);

SELECT * FROM Clinic;
SELECT * FROM Specialty;
SELECT * FROM Patient;
SELECT * FROM Doctor;
SELECT * FROM MedicalRecord;
SELECT * FROM Medication;
SELECT * FROM Supplier;
SELECT * FROM MedicationSupplier;
SELECT * FROM ClinicMedication;
SELECT * FROM Room;
SELECT * FROM Appointment;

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
INNER JOIN Appointment a ON p.Id = a.PatientId
INNER JOIN Doctor d      ON a.DoctorAM = d.AM
INNER JOIN Specialty s   ON d.SpecialtyName = s.SpecialtyName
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
DELIMITER $
CREATE PROCEDURE TestElegxosTimis()
BEGIN
    DECLARE expected_error BOOLEAN DEFAULT FALSE;
    DECLARE error_message VARCHAR(255);

    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLSTATE '45000'
        BEGIN
            GET DIAGNOSTICS CONDITION 1 error_message = MESSAGE_TEXT;
            SET expected_error = TRUE;
        END;

        INSERT INTO Medication (Name, Price, Description)
        VALUES ('Aspirin', 0, 'Analgitiko');
    END;

    IF NOT expected_error THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Η δοκιμή απέτυχε: αναμενόταν απόρριψη από το έναυσμα';
    END IF;

    SELECT error_message AS ExpectedTriggerError;
END $
DELIMITER ;

CALL TestElegxosTimis();
DROP PROCEDURE TestElegxosTimis;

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
DELIMITER $
CREATE PROCEDURE TestElegxosMisthou()
BEGIN
    DECLARE expected_error BOOLEAN DEFAULT FALSE;
    DECLARE error_message VARCHAR(255);

    BEGIN
        DECLARE CONTINUE HANDLER FOR SQLSTATE '45000'
        BEGIN
            GET DIAGNOSTICS CONDITION 1 error_message = MESSAGE_TEXT;
            SET expected_error = TRUE;
        END;

        UPDATE Doctor SET Salary = 2000 WHERE AM = 10006;
    END;

    IF NOT expected_error THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Η δοκιμή απέτυχε: αναμενόταν απόρριψη από το έναυσμα';
    END IF;

    SELECT error_message AS ExpectedTriggerError;
END $
DELIMITER ;

CALL TestElegxosMisthou();
DROP PROCEDURE TestElegxosMisthou;
UPDATE Doctor SET Salary = 2860 WHERE AM = 10006;       

SELECT AM, LastName, Salary FROM Doctor WHERE AM = 10006;

