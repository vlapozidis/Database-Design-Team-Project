
DROP DATABASE IF EXISTS nosokomeio;

-- utf8mb4: σωστή αποθήκευση ελληνικών χαρακτήρων
CREATE DATABASE nosokomeio
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE nosokomeio;
-- ΚΛΙΝΙΚΗ
CREATE TABLE KLINIKH (
    Onoma                    VARCHAR(50) NOT NULL,   -- όνομα κλινικής (μοναδικό)
    Embadon                  DOUBLE      NOT NULL,   -- εμβαδόν
    Thlefwno                 VARCHAR(10) NOT NULL,   -- τηλέφωνο (10 χαρακτήρες)
    Email          VARCHAR(30)         NOT NULL,   -- διεύθυνση email
    Etos_Kataskeyhs           INT      NOT NULL CHECK (Etos_Kataskeyhs BETWEEN 1900 AND 2100), -- έτος κατασκευής
    Onomatepwnumo_Ypethunou  VARCHAR(70) NOT NULL,   -- ονοματεπώνυμο υπευθύνου
    PRIMARY KEY (Onoma)
);

-- ΕΙΔΙΚΟΤΗΤΑ
CREATE TABLE EIDIKOTHTA (
    Onoma_Eidikothtas  VARCHAR(50) NOT NULL,         -- όνομα ειδικότητας (μοναδικό)
    Kathgoria          VARCHAR(30) NOT NULL,         -- κατηγορία ειδικότητας
    Perigrafh          TEXT   NULL,         -- προαιρετική περιγραφή
    PRIMARY KEY (Onoma_Eidikothtas)
);

-- ΑΣΘΕΝΗΣ
CREATE TABLE AS8ENHS (
    Id              CHAR(7)      NOT NULL,           -- κωδικός ασθενή (7 χαρακτήρες)
    Epitheto        VARCHAR(30)  NOT NULL,           -- επίθετο
    Onoma           VARCHAR(20)  NOT NULL,           -- όνομα
    Hm_Gennhshs     DATE         NOT NULL,           -- ημερομηνία γέννησης
    Fulo            ENUM('M', 'F') NOT NULL,         -- φύλο: M = Άντρας, F = Γυναίκα
    Onoma_Klinikis  VARCHAR(50)  NOT NULL,           -- κλινική νοσηλείας
    PRIMARY KEY (Id),
    -- «νοσηλεύεται» (Ν:1). Το NOT NULL δηλώνει ολική συμμετοχή.
    FOREIGN KEY (Onoma_Klinikis) REFERENCES KLINIKH (Onoma)
);

-- ΓΙΑΤΡΟΣ
CREATE TABLE IATROS (
    AM                 INT          NOT NULL CHECK (AM BETWEEN 10000 AND 99999),
    Onoma              VARCHAR(20)  NOT NULL,
    Epitheto           VARCHAR(30)  NOT NULL,
    Eth_Yphresias      INT          NOT NULL CHECK (Eth_Yphresias BETWEEN 0 AND 50),
    Misthos            DECIMAL(8,2) NOT NULL,        -- ακριβής τύπος για χρήματα
    Onoma_Klinikis     VARCHAR(50)  NOT NULL,        -- κλινική εργασίας
    Onoma_Eidikothtas  VARCHAR(50)  NOT NULL,        -- ειδικότητα
    PRIMARY KEY (AM),
    -- «εργάζεται» (Ν:1), ολική συμμετοχή του γιατρού
    FOREIGN KEY (Onoma_Klinikis) REFERENCES KLINIKH (Onoma),
    -- «έχει» ειδικότητα (Ν:1), ολική συμμετοχή του γιατρού
    FOREIGN KEY (Onoma_Eidikothtas) REFERENCES EIDIKOTHTA (Onoma_Eidikothtas)
);

-- ΦΑΚΕΛΟΣ (καρτέλα ασθενή)
CREATE TABLE FAKELOS (
    Id_Fakelou     INT        NOT NULL AUTO_INCREMENT,
    AMKA           CHAR(11)   NOT NULL,
    Hm_Dimiourgias TIMESTAMP       NOT NULL,
    Omada_Aimatos  ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    Id_Asthenh   CHAR(7)    NOT NULL,              -- ο ασθενής στον οποίο ανήκει
    PRIMARY KEY (Id_Fakelou),
    UNIQUE(AMKA),  -- το AMKA είναι μοναδικό
    -- Το UNIQUE κάνει τη συσχέτιση 1:1: ένας ασθενής έχει το πολύ έναν φάκελο.
    UNIQUE (Id_Asthenh),
    FOREIGN KEY (Id_Asthenh) REFERENCES AS8ENHS (Id)
        ON DELETE CASCADE                            -- ο φάκελος διαγράφεται μαζί με τον ασθενή 
);

-- ΦΑΡΜΑΚΟ
CREATE TABLE FARMAKO (
    Id_Farmakou  INT           NOT NULL AUTO_INCREMENT,
    Onoma        VARCHAR(50)   NOT NULL,
    Timi         DECIMAL(8,2)  NOT NULL,             -- τιμή (ακριβής τύπος)
    Perigrafi    TEXT,                               -- προαιρετική περιγραφή
    PRIMARY KEY (Id_Farmakou)
);

-- DIA8ETEI: πίνακας της συσχέτισης Μ:Ν «Κλινική διαθέτει Φάρμακο».
-- Η κλινική ΔΕΝ μπαίνει μέσα στο FARMAKO, γιατί ένα φάρμακο μπορεί να
-- υπάρχει σε πολλές κλινικές και μία κλινική να έχει πολλά φάρμακα.
CREATE TABLE DIA8ETEI (
    Onoma_Klinikis  VARCHAR(50) NOT NULL,
    Id_Farmakou     INT         NOT NULL,
    Posotita        INT         NOT NULL CHECK (Posotita >= 0),   -- απόθεμα
    PRIMARY KEY (Onoma_Klinikis, Id_Farmakou),       -- σύνθετο κλειδί
    FOREIGN KEY (Onoma_Klinikis) REFERENCES KLINIKH (Onoma)
        ON DELETE CASCADE,
    FOREIGN KEY (Id_Farmakou) REFERENCES FARMAKO (Id_Farmakou)
        ON DELETE CASCADE
);

-- ΔΩΜΑΤΙΟ: ασθενής οντότητα, υπάρχει μόνο μέσα σε μια κλινική
CREATE TABLE DOMATIO (
    Onoma_Klinikis     VARCHAR(50) NOT NULL,
    Arithmos_Domatiou  INT         NOT NULL,
    Orofos             INT         NOT NULL,
    -- Σύνθετο κλειδί: το ίδιο νούμερο δωματίου μπορεί να υπάρχει σε άλλη κλινική.
    PRIMARY KEY (Onoma_Klinikis, Arithmos_Domatiou),
    -- «περιέχει» (1:Ν), ολική συμμετοχή του δωματίου
    FOREIGN KEY (Onoma_Klinikis) REFERENCES KLINIKH (Onoma)
        ON DELETE CASCADE
);

-- ΡΑΝΤΕΒΟΥ: συνδέεται με Ασθενή, Γιατρό και Κλινική
CREATE TABLE RANTEVOU (
    Id_Rantevou     INT          NOT NULL AUTO_INCREMENT,
    Hmeromhnia_Wra  DATETIME     NOT NULL,           -- ημερομηνία και ώρα
    Id_Asthenh    CHAR(7)      NOT NULL,           -- ο ασθενής που κλείνει το ραντεβού
    AM_Giatrou      INT          NOT NULL,           -- ο γιατρός που το διενεργεί
    Onoma_Klinikis  VARCHAR(50)  NOT NULL,           -- η κλινική που το φιλοξενεί
    PRIMARY KEY (Id_Rantevou),
    -- Ένας γιατρός δεν μπορεί να έχει δύο ραντεβού την ίδια στιγμή.
    UNIQUE (AM_Giatrou, Hmeromhnia_Wra),
    -- Τρεις συσχετίσεις 1:Ν με ολική συμμετοχή του ραντεβού (NOT NULL)
    FOREIGN KEY (Id_Asthenh)   REFERENCES AS8ENHS (Id),
    FOREIGN KEY (AM_Giatrou)     REFERENCES IATROS (AM),
    FOREIGN KEY (Onoma_Klinikis) REFERENCES KLINIKH (Onoma)
);