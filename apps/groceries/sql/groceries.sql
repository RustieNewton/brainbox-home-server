--
-- Current Database: `groceries`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `groceries` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `groceries`;

--
-- Table structure for table `core`
--

DROP TABLE IF EXISTS `core`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `core` (
  `coreID` int(11) NOT NULL AUTO_INCREMENT,
  `sectionID` int(11) DEFAULT NULL,
  `nutritionID` int(11) NOT NULL DEFAULT 0,
  `itemStr` varchar(100) DEFAULT NULL,
  `coreSubs` varchar(100) DEFAULT 'None',
  `subCoreID` int(11) DEFAULT NULL COMMENT 'X',
  `coreRating` tinyint(4) NOT NULL DEFAULT 5,
  `dailyUsageRate` double(20,16) DEFAULT 100.0000000000000000,
  `usageRateUnits` enum('g','ml','m','item') NOT NULL,
  `freq` int(11) DEFAULT 0,
  `defaultSize` int(11) DEFAULT NULL,
  `restockDate` date DEFAULT NULL,
  `celebrationDate` date DEFAULT NULL,
  `imgUrl` varchar(255) NOT NULL DEFAULT 'images/itemDefault.png',
  `k1` varchar(25) DEFAULT NULL,
  `k2` varchar(25) DEFAULT NULL,
  PRIMARY KEY (`coreID`)
) ENGINE=InnoDB AUTO_INCREMENT=1261 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `deliveries`
--

DROP TABLE IF EXISTS `deliveries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deliveries` (
  `deliveryID` int(3) NOT NULL AUTO_INCREMENT,
  `deliveryDate` date DEFAULT NULL,
  `theirReference` varchar(20) DEFAULT NULL,
  `windowStart` time DEFAULT NULL,
  `windowEnd` time DEFAULT NULL,
  PRIMARY KEY (`deliveryID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `items`
--

DROP TABLE IF EXISTS `items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `items` (
  `itemID` int(4) NOT NULL AUTO_INCREMENT,
  `coreID` int(11) DEFAULT NULL,
  `nutritionID` int(11) DEFAULT NULL,
  `itemStr` varchar(255) DEFAULT NULL,
  `itemRating` tinyint(4) NOT NULL DEFAULT 5,
  `freq` int(11) DEFAULT 0,
  `imgUrl` varchar(50) DEFAULT 'images/itemDefault.png',
  `barcode` varchar(20) DEFAULT NULL,
  `neverAgain` tinyint(1) DEFAULT 0,
  `subs` varchar(100) DEFAULT 'None',
  PRIMARY KEY (`itemID`)
) ENGINE=InnoDB AUTO_INCREMENT=1936 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `nutrition`
--

DROP TABLE IF EXISTS `nutrition`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nutrition` (
  `nutritionID` int(4) NOT NULL AUTO_INCREMENT,
  `foodName` varchar(100) DEFAULT NULL,
  `Details` varchar(255) DEFAULT NULL,
  `Water` decimal(6,2) DEFAULT NULL,
  `Nitrogen` decimal(6,2) DEFAULT NULL,
  `Protein` decimal(6,2) DEFAULT NULL,
  `Fat` decimal(6,2) DEFAULT NULL,
  `Carbohydrate` decimal(6,2) DEFAULT NULL,
  `Calories` int(4) DEFAULT NULL,
  `Starch` decimal(6,2) DEFAULT NULL,
  `Glucose` decimal(6,2) DEFAULT NULL,
  `Fructose` decimal(6,2) DEFAULT NULL,
  `Sucrose` decimal(6,2) DEFAULT NULL,
  `Maltose` decimal(6,2) DEFAULT NULL,
  `Lactose` decimal(6,2) DEFAULT NULL,
  `NonStarchFibre` decimal(6,2) DEFAULT NULL,
  `AOACFibre` decimal(6,2) DEFAULT NULL,
  `SatFattyAcids` decimal(6,2) DEFAULT NULL,
  `N6polyunsatFattyAcids` decimal(6,2) DEFAULT NULL,
  `N3polyunsatFattyAcids` decimal(6,2) DEFAULT NULL,
  `Cis-mono-unsat-FattyAcids` decimal(6,2) DEFAULT NULL,
  `Mono-unsat-FattyAcids` decimal(6,2) DEFAULT NULL,
  `Cis-poly-unsat-FattyAcids` decimal(6,2) DEFAULT NULL,
  `Poly-unsat-FattyAcids` decimal(6,2) DEFAULT NULL,
  `Sat-FattyAcids` decimal(6,2) DEFAULT NULL,
  `Trans-fats` decimal(6,2) DEFAULT NULL,
  `Cholesterol` decimal(6,2) DEFAULT NULL,
  `Retinol` int(5) DEFAULT NULL,
  `carotene` int(5) DEFAULT NULL,
  `vitamin D` decimal(6,2) DEFAULT NULL,
  `Vitamin E` decimal(6,2) DEFAULT NULL,
  `Vitamin K1` decimal(6,2) DEFAULT NULL,
  `Thiamin` decimal(6,2) DEFAULT NULL,
  `Riboflavin` decimal(6,2) DEFAULT NULL,
  `Niacin` decimal(6,2) DEFAULT NULL,
  `Tryptophan/60` decimal(6,2) DEFAULT NULL,
  `NiacinEqivalent` decimal(6,2) DEFAULT NULL,
  `Vitamin B6` decimal(6,2) DEFAULT NULL,
  `Vitamin B12` decimal(6,2) DEFAULT NULL,
  `Folate` int(4) DEFAULT NULL,
  `Pantothenate` decimal(6,2) DEFAULT NULL,
  `Biotin` decimal(6,2) DEFAULT NULL,
  `Vitamin C` int(4) DEFAULT NULL,
  `NitrogenConversionFactor` decimal(6,2) DEFAULT NULL,
  `GlycerolConversionFactor` decimal(4,3) DEFAULT NULL,
  `Sodium` int(6) DEFAULT NULL,
  `Potassium` int(5) DEFAULT NULL,
  `Calcium` int(5) DEFAULT NULL,
  `Magnesium` int(5) DEFAULT NULL,
  `Phosphorus` int(5) DEFAULT NULL,
  `Iron` decimal(6,2) DEFAULT NULL,
  `Copper` decimal(6,2) DEFAULT NULL,
  `Zinc` decimal(6,2) DEFAULT NULL,
  `Chloride` int(5) DEFAULT NULL,
  `Manganese` decimal(6,2) DEFAULT NULL,
  `Selenium` int(5) DEFAULT NULL,
  `Iodine` int(7) DEFAULT NULL,
  PRIMARY KEY (`nutritionID`),
  FULLTEXT KEY `foodName` (`foodName`)
) ENGINE=InnoDB AUTO_INCREMENT=2911 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pricing`
--

DROP TABLE IF EXISTS `pricing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pricing` (
  `methodID` int(11) NOT NULL AUTO_INCREMENT,
  `optgroup` varchar(25) DEFAULT NULL,
  `method` varchar(50) DEFAULT NULL,
  `isPack` tinyint(4) NOT NULL,
  `explanatory` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`methodID`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `purchases`
--

DROP TABLE IF EXISTS `purchases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchases` (
  `purchaseID` int(6) NOT NULL AUTO_INCREMENT,
  `confirmed` tinyint(4) NOT NULL DEFAULT 0,
  `coreID` int(11) NOT NULL,
  `itemID` int(11) NOT NULL DEFAULT 0,
  `accountID` int(4) DEFAULT NULL,
  `purchaseDate` datetime DEFAULT NULL,
  `isPack` tinyint(4) NOT NULL DEFAULT 0,
  `ipp` int(11) NOT NULL DEFAULT 0,
  `q` int(11) NOT NULL DEFAULT 1,
  `pc` decimal(4,2) NOT NULL DEFAULT 0.00,
  `ic` decimal(4,2) NOT NULL DEFAULT 0.00,
  `iv` int(11) NOT NULL DEFAULT 0,
  `pv` int(11) NOT NULL DEFAULT 0,
  `iw` int(11) NOT NULL DEFAULT 0,
  `pw` int(11) NOT NULL DEFAULT 0,
  `il` int(11) NOT NULL DEFAULT 0,
  `pl` int(11) NOT NULL DEFAULT 0,
  `defaultSize` int(11) DEFAULT NULL,
  `pm` tinyint(4) NOT NULL,
  `lastChanged` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`purchaseID`)
) ENGINE=InnoDB AUTO_INCREMENT=11365 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sections`
--

DROP TABLE IF EXISTS `sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sections` (
  `sectionID` int(11) NOT NULL AUTO_INCREMENT,
  `sectionName` varchar(45) DEFAULT NULL,
  `sectionType` varchar(25) DEFAULT NULL,
  `methodID` int(11) DEFAULT NULL,
  PRIMARY KEY (`sectionID`)
) ENGINE=InnoDB AUTO_INCREMENT=84 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


