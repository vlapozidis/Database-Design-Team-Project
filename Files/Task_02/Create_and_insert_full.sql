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
('Neurologiki', 110.25, '2310567890', 'neurologiki@hospital.gr', 2020, 'Georgios Athanasiou');
-- SPECIALTY
-- "Paidiatriki" has no doctor yet (partial participation of Specialty).
INSERT INTO Specialty (SpecialtyName, Category, Description)
VALUES
('Kardiologia', 'Pathologikh', 'Diagnosi kai therapeia pathiseon tis kardias'),
('Genikh Iatrikh', 'Pathologikh', 'Genikh diagnosi kai parakolouthisi asthenon'),
('Orthopediki', 'Xeirourgikh', 'Therapeia pathiseon ton oston kai ton arthroseon'),
('Neurologia', 'Pathologikh', 'Pathiseis tou neurikou systimatos'),
('Paidiatriki', 'Pathologikh', NULL);
-- PATIENT
-- NOSHLEYETAI (N:1): Kardiologiki and Pathologiki have 2 patients each.
INSERT INTO Patient (Id, LastName, FirstName, DateOfBirth, Gender, ClinicName)
VALUES
('AS00001', 'Antoniou', 'Georgios', '1975-03-12', 'M', 'Kardiologiki'),
('AS00002', 'Nikolaou', 'Eleni', '1988-07-25', 'F', 'Kardiologiki'),
('AS00003', 'Ioannou', 'Dimitrios', '1960-11-02', 'M', 'Pathologiki'),
('AS00004', 'Pappa', 'Sofia', '1992-01-18', 'F', 'Pathologiki'),
('AS00005', 'Karagiannis', 'Kostas', '1983-09-30', 'M', 'Orthopediki'),
('AS00006', 'Vasileiou', 'Anna', '2015-05-08', 'F', 'Paidiatriki');
-- DOCTOR
-- ERGAZETAI (N:1): Kardiologiki and Pathologiki have 2 doctors each.
-- EIDIKEYETAI (N:1): Kardiologia and Genikh Iatrikh have 2 doctors each.
INSERT INTO Doctor (AM, FirstName, LastName, YearsOfService, Salary, ClinicName, SpecialtyName)
VALUES
(10001, 'Vladimiros', 'Pozidis', 15, 3200.00, 'Kardiologiki', 'Kardiologia'),
(10002, 'Dimitra', 'Dernektsi', 12, 2900.50, 'Kardiologiki', 'Kardiologia'),
(10003, 'Vasileios', 'Pasxalidis', 22, 3800.00, 'Pathologiki', 'Genikh Iatrikh'),
(10004, 'Petros', 'Petridis', 18, 3500.00, 'Pathologiki', 'Genikh Iatrikh'),
(10005, 'Mixalis', 'Xristodoulou', 30, 4200.00, 'Orthopediki', 'Orthopediki'),
(10006, 'Katerina', 'Papadaki', 8, 2600.00, 'Neurologiki', 'Neurologia');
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
('08051506789', '2015-05-10', 'A-', 'AS00006');
-- MEDICATION
-- Ids are given explicitly so the relationship tables below are easy to read.
INSERT INTO Medication (MedicationId, Name, Price, Description)
VALUES
(1, 'Paracetamol', 2.50, 'Analgitiko kai antipyretiko'),
(2, 'Ibuprofen', 3.20, 'Antiflegmonodes'),
(3, 'Amoxicillin', 6.80, 'Antibiotiko'),
(4, 'Furosemide', 4.10, 'Diouritiko'),
(5, 'Diclofenac', 5.60, 'Antiflegmonodes gia ponous ton arthroseon'),
(6, 'Insulin', 18.90, NULL);
-- SUPPLIER
-- Supplier 5 supplies no medication yet (partial participation of Supplier).
INSERT INTO Supplier (SupplierId, CompanyName, CompanyType, Phone, Email)
VALUES
(1, 'Farmakeutiki Thrakis', 'AE', '2531012345', 'info@farmthrakis.gr'),
(2, 'MedSupply Hellas', 'EPE', '2104567890', 'sales@medsupply.gr'),
(3, 'Pharma Nord', 'IKE', '2310987654', 'orders@pharmanord.gr'),
(4, 'BioFarm Kavalas', 'OE', '2510223344', 'contact@biofarm.gr'),
(5, 'Iatrika Proionta Xanthis', 'AE', '2541055667', 'info@iatrikaxanthis.gr');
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
(6, 4);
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
('Orthopediki', 5, 35);
-- ROOM
-- PERIEXEI (1:N): Kardiologiki and Pathologiki have 2 rooms each.
-- Room 101 exists in two clinics, which the composite key allows.
INSERT INTO Room (ClinicName, RoomNumber, Floor, Number_of_beds)
VALUES
('Kardiologiki', 101, 1, 2),
('Kardiologiki', 102, 1, 3),
('Pathologiki', 201, 2, 4),
('Pathologiki', 202, 2, 2),
('Orthopediki', 101, 1, 3),
('Paidiatriki', 301, 3, 4);
-- APPOINTMENT
-- KLEINEI (1:N): patient AS00001 has 2 appointments.
-- DIENERGEI (1:N): doctor 10001 has 2 appointments.
INSERT INTO Appointment (AppointmentDate, Reason, PatientId, DoctorAM)
VALUES
('2026-11-20 09:00:00', 'Elegxos piesis', 'AS00001', 10001),
('2026-11-20 09:30:00', 'Ponos sto stithos', 'AS00002', 10001),
('2026-11-27 10:00:00', 'Epanelegxos', 'AS00001', 10002),
('2026-11-21 11:00:00', NULL, 'AS00003', 10003),
('2026-11-22 12:00:00', 'Ponos sto gonato', 'AS00005', 10005),
('2026-11-23 13:00:00', 'Ponokefalos', 'AS00006', 10006);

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
