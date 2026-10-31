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
    PatientId        CHAR(7) NOT NULL,           -- "books" (1:N, total participation)
    DoctorAM         INT NOT NULL,               -- "performs" (1:N, total participation)
    PRIMARY KEY (AppointmentId),
    -- A doctor cannot have two appointments at the same time.
    UNIQUE (DoctorAM, AppointmentDate),
    FOREIGN KEY (PatientId) REFERENCES Patient(Id),
    FOREIGN KEY (DoctorAM) REFERENCES Doctor(AM)
);
-- 2. VERIFY TABLES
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

-- Appointments with patient, doctor and clinic (the clinic comes from the doctor)
SELECT a.AppointmentDate,
       p.LastName AS Patient,
       d.LastName AS Doctor,
       d.ClinicName
FROM Appointment a
JOIN Patient p ON p.Id = a.PatientId
JOIN Doctor  d ON d.AM = a.DoctorAM
ORDER BY a.AppointmentDate;