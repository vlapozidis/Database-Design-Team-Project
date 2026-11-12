-- Hospital Database: Patient, Clinic, Doctor

-- 1. Create Database
CREATE DATABASE nosokomeio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nosokomeio;
-- 2. Create Tables
CREATE TABLE Clinic (
    Name             VARCHAR(50) NOT NULL,
    Area             DOUBLE NOT NULL,
    Phone            CHAR(10) NOT NULL,
    Email            VARCHAR(100) NOT NULL,
    YearBuilt        YEAR NOT NULL,
    SupervisorName   VARCHAR(50) NOT NULL,
    PRIMARY KEY (Name)
);
-- Patient Table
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
-- Doctor Table
CREATE TABLE Doctor (
    AM               INT NOT NULL CHECK (AM BETWEEN 10000 AND 99999),
    FirstName        VARCHAR(20) NOT NULL,
    LastName         VARCHAR(30) NOT NULL,
    YearsOfService   INT NOT NULL CHECK (YearsOfService BETWEEN 0 AND 50),
    Salary           DECIMAL(8,2) NOT NULL,
    ClinicName       VARCHAR(50) NOT NULL,
    PRIMARY KEY (AM),
    FOREIGN KEY (ClinicName) REFERENCES Clinic(Name)
);
-- 3. Insert Data
-- Clinics
INSERT INTO Clinic (Name, Area, Phone, Email, YearBuilt, SupervisorName)
VALUES
('Kardiologiki', 120.50, '2310123456', 'kardiologiki@hospital.gr', 1998, 'Nikolaos Papadopoulos'),
('Pathologiki', 200.00, '2310234567', 'pathologiki@hospital.gr', 2005, 'Maria Georgiou'),
('Orthopediki', 95.75, '2310345678', 'orthopediki@hospital.gr', 2012, 'Ioannis Dimitriou');
-- Patients
INSERT INTO Patient (Id, LastName, FirstName, DateOfBirth, Gender, ClinicName)
VALUES
('AS00001', 'Antoniou', 'Georgios', '1975-03-12', 'M', 'Kardiologiki'),
('AS00002', 'Nikolaou', 'Eleni', '1988-07-25', 'F', 'Kardiologiki'),
('AS00003', 'Ioannou', 'Dimitrios', '1960-11-02', 'M', 'Pathologiki'),
('AS00004', 'Pappa', 'Sofia', '1992-01-18', 'F', 'Pathologiki'),
('AS00005', 'Karagiannis', 'Kostas', '1983-09-30', 'M', 'Orthopediki');
-- Doctors
INSERT INTO Doctor (AM, FirstName, LastName, YearsOfService, Salary, ClinicName)
VALUES
(10001, 'Vladimiros', 'Pozidis', 15, 3200.00, 'Kardiologiki'),
(10002, 'Dimitra', 'Dernektsi', 12, 2900.50, 'Kardiologiki'),
(10003, 'Vasileios', 'Pasxalidis', 22, 3800.00, 'Pathologiki'),
(10004, 'Petros', 'Petridis', 18, 3500.00, 'Pathologiki'),
(10005, 'Mixalis', 'Xristodoulou', 30, 4200.00, 'Orthopediki');
-- 4. Check Results
SELECT * FROM Clinic;
SELECT * FROM Patient;
SELECT * FROM Doctor;