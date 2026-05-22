-- database_setup.sql
-- SQL schema and initial table definitions for the Bike Registry
-- Run this file to create the required tables and indices.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS tblauditlog;
DROP TABLE IF EXISTS tblupdate;
DROP TABLE IF EXISTS tblreport;
DROP TABLE IF EXISTS tblbikeimages;
DROP TABLE IF EXISTS tblbike;
DROP TABLE IF EXISTS tblofficer;
DROP TABLE IF EXISTS tbladmin;
DROP TABLE IF EXISTS tblowner;


CREATE TABLE tbladmin (
  AdminID INT(11) NOT NULL AUTO_INCREMENT,
  Email VARCHAR(100) NOT NULL,
  Fname VARCHAR(100) NOT NULL,
  Lname VARCHAR(100) NOT NULL,
  Password VARCHAR(100) NOT NULL,
  PanelAccess TINYINT(1) DEFAULT 0,
  PRIMARY KEY (AdminID),
  UNIQUE KEY Email (Email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE tblowner (
  OwnerID INT(11) NOT NULL AUTO_INCREMENT,
  Email VARCHAR(100) NOT NULL,
  Fname VARCHAR(100) NOT NULL,
  Lname VARCHAR(100) NOT NULL,
  Password VARCHAR(100) NOT NULL,
  ProfileImage LONGBLOB DEFAULT NULL,
  PRIMARY KEY (OwnerID),
  UNIQUE KEY Email (Email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE tblofficer (
  OfficerID INT(11) NOT NULL AUTO_INCREMENT,
  AdminID INT(11) NOT NULL,
  Email VARCHAR(100) NOT NULL,
  Fname VARCHAR(100) NOT NULL,
  Lname VARCHAR(100) NOT NULL,
  Password VARCHAR(100) NOT NULL,
  MustResetPassword TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (OfficerID),
  UNIQUE KEY Email (Email),
  KEY AdminID (AdminID),
  CONSTRAINT tblofficer_ibfk_1 FOREIGN KEY (AdminID)
      REFERENCES tbladmin (AdminID)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE tblbike (
  BikeID INT(11) NOT NULL AUTO_INCREMENT,
  DateRegistered DATE NOT NULL,
  MPN VARCHAR(100) DEFAULT NULL,
  Brand VARCHAR(100) DEFAULT NULL,
  Model VARCHAR(100) DEFAULT NULL,
  Type VARCHAR(100) DEFAULT NULL,
  WheelSize DECIMAL(4,1) DEFAULT NULL,
  Colour VARCHAR(50) DEFAULT NULL,
  NoGears INT(11) DEFAULT NULL,
  BrakeType VARCHAR(50) DEFAULT NULL,
  Suspension VARCHAR(50) DEFAULT NULL,
  Gender ENUM('unisex','male','female') NOT NULL DEFAULT 'unisex',
  AgeGroup VARCHAR(50) DEFAULT NULL,
  OwnerID INT(11) NOT NULL,
  PRIMARY KEY (BikeID),
  KEY OwnerID (OwnerID),
  CONSTRAINT tblbike_ibfk_1 FOREIGN KEY (OwnerID)
      REFERENCES tblowner (OwnerID)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE tblbikeimages (
  ImageID INT(11) NOT NULL AUTO_INCREMENT,
  BikeID INT(11) NOT NULL,
  Image LONGBLOB NOT NULL,
  PRIMARY KEY (ImageID),
  KEY BikeID (BikeID),
  CONSTRAINT tblbikeimages_ibfk_1 FOREIGN KEY (BikeID)
      REFERENCES tblbike (BikeID)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE tblreport (
  ReportID INT(11) NOT NULL AUTO_INCREMENT,
  ReportDate DATETIME NOT NULL,
  BikeID INT(11) NOT NULL,
  ReportLatitude VARCHAR(100) DEFAULT NULL,
  ReportLongitude VARCHAR(100) DEFAULT NULL,
  Status ENUM('Submitted','Recieved','Under-Investigation','Found','Collected','Paused','Cancelled')
      NOT NULL DEFAULT 'Submitted',
  Description VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (ReportID),
  KEY BikeID (BikeID),
  CONSTRAINT tblreport_ibfk_1 FOREIGN KEY (BikeID)
      REFERENCES tblbike (BikeID)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE tblupdate (
  UpdateID INT(11) NOT NULL AUTO_INCREMENT,
  UpdateTitle VARCHAR(100) NOT NULL,
  UpdateDesc TEXT DEFAULT NULL,
  ReportID INT(11) NOT NULL,
  OfficerID INT(11) NOT NULL,
  Timestamp DATETIME NOT NULL,
  PRIMARY KEY (UpdateID),
  KEY ReportID (ReportID),
  KEY OfficerID (OfficerID),
  CONSTRAINT tblupdate_ibfk_1 FOREIGN KEY (ReportID)
      REFERENCES tblreport (ReportID)
      ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT tblupdate_ibfk_2 FOREIGN KEY (OfficerID)
      REFERENCES tblofficer (OfficerID)
      ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE tblauditlog (
  AuditID INT(11) NOT NULL AUTO_INCREMENT,
  OwnerID INT(11) DEFAULT NULL,
  AdminID INT(11) DEFAULT NULL,
  OfficerID INT(11) DEFAULT NULL,
  ActionType VARCHAR(100) NOT NULL,
  ActionDescription TEXT DEFAULT NULL,
  AffectedTable VARCHAR(100) DEFAULT NULL,
  AffectedRecordID INT(11) DEFAULT NULL,
  ActionTimestamp DATETIME NOT NULL,
  PRIMARY KEY (AuditID),
  KEY OwnerID (OwnerID),
  KEY AdminID (AdminID),
  KEY OfficerID (OfficerID),
  CONSTRAINT tblauditlog_ibfk_1 FOREIGN KEY (OwnerID)
      REFERENCES tblowner (OwnerID)
      ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT tblauditlog_ibfk_2 FOREIGN KEY (AdminID)
      REFERENCES tbladmin (AdminID)
      ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT tblauditlog_ibfk_3 FOREIGN KEY (OfficerID)
      REFERENCES tblofficer (OfficerID)
      ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


DELIMITER //

CREATE TRIGGER trg_AuditLog_ValidateUser
BEFORE INSERT ON tblauditlog
FOR EACH ROW
BEGIN
    DECLARE idCount INT DEFAULT 0;

    SET idCount =
        (NEW.OwnerID IS NOT NULL) +
        (NEW.AdminID IS NOT NULL) +
        (NEW.OfficerID IS NOT NULL);

    IF idCount <> 1 THEN
        SET NEW.OwnerID = NULL;
        SET NEW.AdminID = NULL;
        SET NEW.OfficerID = NULL;
    END IF;
END//

DELIMITER ;

SET FOREIGN_KEY_CHECKS = 1;
