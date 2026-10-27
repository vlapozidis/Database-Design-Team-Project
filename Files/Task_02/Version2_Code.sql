DROP DATABASE IF EXISTS nosokomeio;
CREATE DATABASE nosokomeio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nosokomeio;
-- 1. TABLE CREATION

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
    Gender           ENUM('M', 'F'),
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
    CreationDate     TIMESTAMP NOT NULL,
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
    PRIMARY KEY (ClinicName, RoomNumber),
    FOREIGN KEY (ClinicName) REFERENCES Clinic(Name)
        ON DELETE CASCADE
);
-- APPOINTMENT
CREATE TABLE Appointment (
    AppointmentId    INT NOT NULL AUTO_INCREMENT,
    AppointmentDate  DATETIME NOT NULL,
    PatientId        CHAR(7) NOT NULL,
    DoctorAM         INT NOT NULL,
    ClinicName       VARCHAR(50) NOT NULL,
    PRIMARY KEY (AppointmentId),
    -- A doctor cannot have two appointments at the same time.
    UNIQUE (DoctorAM, AppointmentDate),
    FOREIGN KEY (PatientId) REFERENCES Patient(Id),
    FOREIGN KEY (DoctorAM) REFERENCES Doctor(AM),
    FOREIGN KEY (ClinicName) REFERENCES Clinic(Name)
);
-- 2. VERIFY TABLES
SELECT * FROM Clinic;
SELECT * FROM Specialty;
SELECT * FROM Patient;
SELECT * FROM Doctor;
SELECT * FROM MedicalRecord;
SELECT * FROM Medication;
SELECT * FROM ClinicMedication;
SELECT * FROM Room;
SELECT * FROM Appointment;