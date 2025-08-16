/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.5.26-MariaDB, for debian-linux-gnueabihf (armv8l)
--
-- Host: localhost    Database: accounts
-- ------------------------------------------------------
-- Server version	10.5.26-MariaDB-0+deb11u2

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `accounts`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `accounts` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `accounts`;

--
-- Table structure for table `accounts`
--

DROP TABLE IF EXISTS `accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accounts` (
  `accountID` int(5) NOT NULL AUTO_INCREMENT,
  `setID` int(2) DEFAULT NULL,
  `templateID` int(4) DEFAULT NULL,
  `accountName` varchar(50) DEFAULT NULL,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `timeDeleted` datetime DEFAULT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`accountID`),
  KEY `setID` (`setID`),
  CONSTRAINT `accounts_ibfk_1` FOREIGN KEY (`setID`) REFERENCES `sets` (`setID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=687 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `accounts_payable`
--

DROP TABLE IF EXISTS `accounts_payable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accounts_payable` (
  `supplierID` int(5) NOT NULL AUTO_INCREMENT,
  `accountID` int(5) DEFAULT NULL,
  `expenseAccountID` int(5) DEFAULT NULL,
  `personID` int(11) DEFAULT NULL,
  `theirAccNumber` varchar(20) DEFAULT NULL,
  `needle` varchar(50) DEFAULT NULL,
  `replaceNeedle` varchar(75) DEFAULT NULL,
  `passwordID` int(4) DEFAULT NULL,
  `apiID` int(11) DEFAULT NULL,
  PRIMARY KEY (`supplierID`),
  KEY `personID` (`personID`),
  KEY `passwordID` (`passwordID`),
  KEY `apiID` (`apiID`),
  KEY `accountID` (`accountID`),
  CONSTRAINT `accounts_payable_ibfk_1` FOREIGN KEY (`accountID`) REFERENCES `accounts` (`accountID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `accounts_receivable`
--

DROP TABLE IF EXISTS `accounts_receivable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `accounts_receivable` (
  `debtorID` int(5) NOT NULL AUTO_INCREMENT,
  `accountID` int(5) DEFAULT NULL,
  `incomeAccountID` int(5) DEFAULT NULL,
  `personID` int(6) DEFAULT NULL,
  `theirAccNumber` varchar(20) DEFAULT NULL,
  `needle` varchar(50) DEFAULT NULL,
  `replaceNeedle` varchar(75) DEFAULT NULL,
  `passwordID` int(4) DEFAULT NULL,
  PRIMARY KEY (`debtorID`),
  KEY `accountID` (`accountID`),
  CONSTRAINT `accounts_receivable_ibfk_1` FOREIGN KEY (`accountID`) REFERENCES `accounts` (`accountID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `bankAccounts`
--

DROP TABLE IF EXISTS `bankAccounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bankAccounts` (
  `bankAccountID` int(11) NOT NULL AUTO_INCREMENT,
  `accountID` int(5) DEFAULT NULL,
  `bankID` int(11) DEFAULT NULL,
  `theirAccNumber` varchar(20) DEFAULT NULL,
  `sortCode` varchar(8) DEFAULT NULL,
  `theirAccName` varchar(75) NOT NULL,
  `apiKey` varchar(50) DEFAULT NULL,
  `passwordID` int(4) DEFAULT NULL,
  PRIMARY KEY (`bankAccountID`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `banks`
--

DROP TABLE IF EXISTS `banks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `banks` (
  `bankID` int(11) NOT NULL AUTO_INCREMENT,
  `personID` int(11) DEFAULT NULL,
  `iban` varchar(34) DEFAULT NULL,
  `bic` varchar(11) DEFAULT NULL,
  `swift` varchar(14) DEFAULT NULL,
  `managerID` int(11) DEFAULT NULL,
  PRIMARY KEY (`bankID`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cashflow`
--

DROP TABLE IF EXISTS `cashflow`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cashflow` (
  `id` int(5) NOT NULL AUTO_INCREMENT,
  `startDTG` datetime NOT NULL,
  `accountID` int(4) NOT NULL,
  `tag1` varchar(50) NOT NULL DEFAULT 'None',
  `tag2` varchar(50) NOT NULL DEFAULT 'None',
  `description` varchar(100) NOT NULL,
  `comment` varchar(500) NOT NULL,
  `value` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `tag1_cf` (`tag1`),
  KEY `tag2_cf` (`tag2`),
  FULLTEXT KEY `description` (`description`,`comment`)
) ENGINE=InnoDB AUTO_INCREMENT=7908 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `companies`
--

DROP TABLE IF EXISTS `companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `companies` (
  `companyID` int(4) NOT NULL AUTO_INCREMENT,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `companyName` varchar(200) NOT NULL,
  `registeredNumber` varchar(25) DEFAULT NULL,
  `registrationDate` date DEFAULT NULL,
  `registeredOffice` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`companyID`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `contracts_payable`
--

DROP TABLE IF EXISTS `contracts_payable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contracts_payable` (
  `contractID` int(3) NOT NULL AUTO_INCREMENT,
  `supplierID` int(5) DEFAULT NULL,
  `bankAccountID` int(5) DEFAULT NULL,
  `description` varchar(100) DEFAULT NULL,
  `contractStart` date DEFAULT NULL,
  `numOfMnthlyPayments` tinyint(4) DEFAULT NULL,
  `firstPayment` date DEFAULT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  `timeDeleted` datetime DEFAULT NULL,
  PRIMARY KEY (`contractID`),
  KEY `supplierID` (`supplierID`),
  CONSTRAINT `contracts_payable_ibfk_1` FOREIGN KEY (`supplierID`) REFERENCES `accounts_payable` (`supplierID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `contracts_receivable`
--

DROP TABLE IF EXISTS `contracts_receivable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contracts_receivable` (
  `contractID` int(3) NOT NULL AUTO_INCREMENT,
  `debtorID` int(11) DEFAULT NULL,
  `bankAccountID` int(5) DEFAULT NULL,
  `description` varchar(100) DEFAULT NULL,
  `dtstart` datetime DEFAULT NULL,
  `dtend` datetime DEFAULT NULL,
  `paymentDate` int(1) DEFAULT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  `timeDeleted` datetime DEFAULT NULL,
  PRIMARY KEY (`contractID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `creditCards`
--

DROP TABLE IF EXISTS `creditCards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `creditCards` (
  `cardID` tinyint(4) NOT NULL AUTO_INCREMENT,
  `accountID` int(11) DEFAULT NULL,
  `bankAccountID` int(11) DEFAULT NULL,
  `groupID` int(11) DEFAULT NULL,
  `cardType` varchar(25) NOT NULL,
  `cardNumber` varchar(256) NOT NULL,
  `expiryMonth` varchar(2) DEFAULT NULL,
  `expiryYear` varchar(4) NOT NULL,
  `card3pin` varchar(256) NOT NULL,
  `cardPIN` varchar(256) NOT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`cardID`),
  KEY `bankAccountID` (`bankAccountID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `creditCards_ibfk_1` FOREIGN KEY (`bankAccountID`) REFERENCES `bankAccounts` (`bankAccountID`) ON DELETE CASCADE,
  CONSTRAINT `creditCards_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL,
  CONSTRAINT `creditCards_ibfk_3` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `currencies`
--

DROP TABLE IF EXISTS `currencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `currencies` (
  `currencyID` int(3) NOT NULL AUTO_INCREMENT,
  `currencyName` varchar(25) DEFAULT NULL,
  `currencyCode` varchar(3) DEFAULT NULL,
  PRIMARY KEY (`currencyID`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `debitCards`
--

DROP TABLE IF EXISTS `debitCards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `debitCards` (
  `cardID` tinyint(4) NOT NULL AUTO_INCREMENT,
  `bankAccountID` int(11) DEFAULT NULL,
  `nameOnCard` varchar(100) NOT NULL,
  `cardType` varchar(25) NOT NULL,
  `cardNumber` varchar(256) NOT NULL,
  `expiryMonth` varchar(2) DEFAULT NULL,
  `expiryYear` varchar(4) NOT NULL,
  `cvc` varchar(256) DEFAULT NULL,
  `pin` varchar(256) DEFAULT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  `serveruserID` int(11) DEFAULT NULL,
  PRIMARY KEY (`cardID`),
  KEY `bankAccountID` (`bankAccountID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `debitCards_ibfk_1` FOREIGN KEY (`bankAccountID`) REFERENCES `bankAccounts` (`bankAccountID`) ON DELETE CASCADE,
  CONSTRAINT `debitCards_ibfk_2` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `depreciation`
--

DROP TABLE IF EXISTS `depreciation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `depreciation` (
  `depreciationID` int(5) NOT NULL AUTO_INCREMENT,
  `accountID` int(4) DEFAULT NULL,
  `depreciationAccount` int(4) DEFAULT NULL,
  `scrapValue` int(6) DEFAULT NULL,
  `depreciationRate` decimal(4,2) DEFAULT NULL,
  `revaluationAccount` int(4) DEFAULT NULL,
  PRIMARY KEY (`depreciationID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `directors`
--

DROP TABLE IF EXISTS `directors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `directors` (
  `directorID` int(4) NOT NULL AUTO_INCREMENT,
  `personID` int(11) DEFAULT NULL,
  `dateAppointed` datetime DEFAULT NULL,
  `dateResigned` datetime DEFAULT NULL,
  `companyID` int(4) DEFAULT NULL,
  PRIMARY KEY (`directorID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `employeeID` int(4) NOT NULL AUTO_INCREMENT,
  `personID` int(11) DEFAULT NULL,
  `dateAppointed` datetime DEFAULT NULL,
  `dateLeft` datetime DEFAULT NULL,
  `companyID` int(4) DEFAULT NULL,
  `taxNumber` varchar(25) DEFAULT NULL,
  `DoB` date DEFAULT NULL,
  `employeeNumber` int(16) DEFAULT NULL,
  PRIMARY KEY (`employeeID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `schemes`
--

DROP TABLE IF EXISTS `schemes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schemes` (
  `schemeID` int(3) NOT NULL AUTO_INCREMENT,
  `schemeName` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`schemeID`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sets`
--

DROP TABLE IF EXISTS `sets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sets` (
  `setID` int(2) NOT NULL AUTO_INCREMENT,
  `incorporation` date DEFAULT NULL,
  `setName` varchar(100) DEFAULT NULL,
  `schemeID` int(4) DEFAULT NULL,
  `companyID` int(4) DEFAULT NULL,
  `yearEnd` varchar(15) DEFAULT NULL,
  `serveruserID` int(2) DEFAULT NULL,
  `groupID` int(2) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') DEFAULT 'r-',
  `currencyID` int(4) DEFAULT NULL,
  PRIMARY KEY (`setID`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `shopping_items`
--

DROP TABLE IF EXISTS `shopping_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shopping_items` (
  `itemID` int(11) NOT NULL AUTO_INCREMENT,
  `shoppingListID` int(11) DEFAULT NULL,
  `itemName` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`itemID`),
  KEY `shoppingListID` (`shoppingListID`),
  CONSTRAINT `shopping_items_ibfk_1` FOREIGN KEY (`shoppingListID`) REFERENCES `shopping_lists` (`shoppingListID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `shopping_lists`
--

DROP TABLE IF EXISTS `shopping_lists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shopping_lists` (
  `shoppingListID` int(11) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(11) NOT NULL,
  `groupID` int(11) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') DEFAULT 'r-',
  `listName` char(20) NOT NULL,
  `comment` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`shoppingListID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `shopping_lists_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `shopping_lists_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tariffs_payable`
--

DROP TABLE IF EXISTS `tariffs_payable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tariffs_payable` (
  `tariffID` int(3) NOT NULL AUTO_INCREMENT,
  `contractID` int(3) DEFAULT NULL,
  `monthlyCharge` decimal(6,2) DEFAULT NULL,
  `dailyCharge` decimal(5,3) DEFAULT NULL,
  `usageRate` decimal(6,4) DEFAULT NULL COMMENT 'in pence, 4 decimal places',
  `usageUnits` enum('KWh','mB','m3','minutes','none') DEFAULT NULL,
  `taxRate` int(1) DEFAULT 0,
  PRIMARY KEY (`tariffID`),
  KEY `contractID` (`contractID`),
  CONSTRAINT `tariffs_payable_ibfk_2` FOREIGN KEY (`contractID`) REFERENCES `contracts_payable` (`contractID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tariffs_receivable`
--

DROP TABLE IF EXISTS `tariffs_receivable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tariffs_receivable` (
  `tariffID` int(3) NOT NULL AUTO_INCREMENT,
  `contractID` int(3) DEFAULT NULL,
  `monthlyCharge` decimal(6,2) DEFAULT NULL,
  `dailyCharge` decimal(5,3) DEFAULT NULL,
  `usageRate` decimal(6,4) DEFAULT NULL COMMENT 'in pence, 4 decimal places',
  `usageUnits` enum('KWh','mB','m3','minutes','none') DEFAULT NULL,
  `taxRate` int(1) DEFAULT 0,
  PRIMARY KEY (`tariffID`),
  KEY `contractID` (`contractID`),
  CONSTRAINT `tariffs_receivable_ibfk_1` FOREIGN KEY (`contractID`) REFERENCES `contracts_receivable` (`contractID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `templates`
--

DROP TABLE IF EXISTS `templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `templates` (
  `templateID` int(4) NOT NULL AUTO_INCREMENT,
  `schemeID` int(2) DEFAULT NULL,
  `report` enum('BS','PL','CF','MA') DEFAULT NULL,
  `header` varchar(50) DEFAULT NULL,
  `line1` varchar(50) DEFAULT NULL,
  `line2` varchar(50) DEFAULT NULL,
  `isCustom` tinyint(1) DEFAULT 1,
  `hasSubAccounts` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`templateID`)
) ENGINE=InnoDB AUTO_INCREMENT=256 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transactions` (
  `transactionID` int(7) NOT NULL AUTO_INCREMENT,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `enteredBy` int(5) DEFAULT NULL,
  `description` varchar(100) NOT NULL,
  `type` enum('JOURNAL','CORRECTION','INCORPORATION','TRANSACTION','TRIAL BALANCE','CLOSING') DEFAULT 'TRANSACTION',
  `method` varchar(35) DEFAULT NULL,
  `transactionTime` datetime DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `debitAccountID` int(11) NOT NULL,
  `creditAccountID` int(11) NOT NULL,
  `value` decimal(12,2) NOT NULL,
  PRIMARY KEY (`transactionID`)
) ENGINE=InnoDB AUTO_INCREMENT=573 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

