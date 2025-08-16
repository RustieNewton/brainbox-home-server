--
-- Current Database: `sync`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `sync` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `sync`;

--
-- Table structure for table `babble`
--

DROP TABLE IF EXISTS `babble`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `babble` (
  `babbleID` int(11) NOT NULL AUTO_INCREMENT,
  `syncID` int(11) DEFAULT NULL,
  `publicDomain` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`babbleID`),
  KEY `syncID` (`syncID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cloud`
--

DROP TABLE IF EXISTS `cloud`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cloud` (
  `cloudID` int(11) NOT NULL AUTO_INCREMENT,
  `syncID` int(11) DEFAULT NULL,
  `publicDomain` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`cloudID`),
  KEY `syncID` (`syncID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `faf`
--

DROP TABLE IF EXISTS `faf`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faf` (
  `fafID` int(11) NOT NULL AUTO_INCREMENT,
  `syncID` int(11) DEFAULT NULL,
  `publicDomain` varchar(50) DEFAULT NULL,
  `opts` varchar(10) DEFAULT NULL,
  `rsyncID` varchar(8) DEFAULT NULL,
  PRIMARY KEY (`fafID`),
  KEY `syncID` (`syncID`),
  CONSTRAINT `faf_ibfk_1` FOREIGN KEY (`syncID`) REFERENCES `sync` (`syncID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `nas`
--

DROP TABLE IF EXISTS `nas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `nas` (
  `nasID` int(11) NOT NULL AUTO_INCREMENT,
  `syncID` int(11) DEFAULT NULL,
  PRIMARY KEY (`nasID`),
  KEY `syncID` (`syncID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sync`
--

DROP TABLE IF EXISTS `sync`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sync` (
  `syncID` int(11) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(11) DEFAULT NULL,
  `firstrun` timestamp NOT NULL DEFAULT current_timestamp(),
  `intervalSeconds` int(11) DEFAULT 86400,
  `usingNAS` tinyint(4) DEFAULT 0,
  `usingFAF` tinyint(4) DEFAULT 0,
  `usingBabble` tinyint(4) DEFAULT 0,
  `usingCloud` tinyint(4) DEFAULT 0,
  `usingMaidsafe` tinyint(4) DEFAULT 0,
  `usingCubbit` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`syncID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `sync_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


