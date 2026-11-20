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
    ClinicName       VARCHAR(50) NOT NULL,       -- "is hospitalized in" (N:1, total participation)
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
    ClinicName       VARCHAR(50) NOT NULL,       -- "works in" (N:1, total participation)
    SpecialtyName    VARCHAR(50) NOT NULL,       -- "has specialty" (N:1, total participation)
    PRIMARY KEY (AM),
    FOREIGN KEY (ClinicName) REFERENCES Clinic(Name),
    FOREIGN KEY (SpecialtyName) REFERENCES Specialty(SpecialtyName)
);
-- MEDICAL RECORD
CREATE TABLE MedicalRecord (
    RecordId         INT NOT NULL AUTO_INCREMENT,
    AMKA             CHAR(11) NOT NULL,
    CreationDate     DATE NOT NULL,              -- DATE instead of TIMESTAMP (no 2038 limit, no time zone conversion)
    BloodType        ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    PatientId        CHAR(7) NOT NULL,
    PRIMARY KEY (RecordId),
    UNIQUE (AMKA),
    UNIQUE (PatientId),                          -- UNIQUE makes the relationship 1:1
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
-- SUPPLIER (new entity: PROMHTHEUTHS)
CREATE TABLE Supplier (
    SupplierId       INT NOT NULL AUTO_INCREMENT,
    CompanyName      VARCHAR(50) NOT NULL,
    CompanyType      VARCHAR(30) NOT NULL,
    Phone            VARCHAR(15) NOT NULL,
    Email            VARCHAR(100) NOT NULL,
    PRIMARY KEY (SupplierId)
);
-- MEDICATION SUPPLIER (M:N relationship "supplies": a supplier supplies many
-- medications and a medication can come from many suppliers)
CREATE TABLE MedicationSupplier (
    MedicationId     INT NOT NULL,
    SupplierId       INT NOT NULL,
    PRIMARY KEY (MedicationId, SupplierId),      -- composite key: no duplicate pairs
    FOREIGN KEY (MedicationId) REFERENCES Medication(MedicationId)
        ON DELETE CASCADE,
    FOREIGN KEY (SupplierId) REFERENCES Supplier(SupplierId)
        ON DELETE CASCADE
);

-- CLINIC MEDICATION (M:N relationship "has" between Clinic and Medication)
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
    PRIMARY KEY (ClinicName, RoomNumber),        -- same room number may exist in another clinic
    FOREIGN KEY (ClinicName) REFERENCES Clinic(Name)
);
-- APPOINTMENT
-- The clinic is NOT stored here: it is found through the doctor
-- (Appointment -> Doctor -> Clinic), so it cannot become inconsistent.
CREATE TABLE Appointment (
    AppointmentId    INT NOT NULL AUTO_INCREMENT,
    AppointmentDate  DATETIME NOT NULL,
    Reason           VARCHAR(100),               -- optional: why the patient booked
    PatientId        CHAR(7) NOT NULL,           -- "books" (1:N, total participation)
    DoctorAM         INT NOT NULL,               -- "performs" (1:N, total participation)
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
-- "Neurologiki" has no patients and "Paidiatriki" has no doctors (partial participation).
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
-- "Paidiatriki" has no doctor yet (partial participation of Specialty).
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
-- NOSHLEYETAI (N:1): Kardiologiki has 3 patients and Pathologiki has 4.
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
-- ERGAZETAI (N:1): Kardiologiki and Pathologiki have 3 doctors each, Xeirourgiki has 2.
-- EIDIKEYETAI (N:1): Kardiologia has 3 doctors, Genikh Iatrikh and Xeirourgiki have 2 each.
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
-- EXEI (1:1): exactly one record for every patient (total participation on both sides).
-- AMKA starts with the patient's date of birth (DDMMYY).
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
-- Ids are given explicitly so the relationship tables below are easy to read.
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
-- Supplier 5 supplies no medication yet (partial participation of Supplier).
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
-- PROMHTHEYEI (N:M): supplier 1 supplies medications 1, 2 and 3,
-- and medication 1 comes from suppliers 1 and 2.
-- Every medication has at least one supplier (total participation of Medication).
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
-- DIATHETEI (N:M): Kardiologiki has medications 1 and 4,
-- and medication 1 is in Kardiologiki, Pathologiki and Orthopediki.
-- Medication 6 is in no clinic (partial participation).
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
-- PERIEXEI (1:N): Pathologiki has 3 rooms, Kardiologiki, Xeirourgiki and Paidiatriki have 2 each.
-- Room 101 exists in two clinics, which the composite key allows.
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
-- KLEINEI (1:N): patient AS00001 has 3 appointments.
-- DIENERGEI (1:N): doctors 10001, 10007 and 10010 have 2 appointments each.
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

-- VERIFY TABLES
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
