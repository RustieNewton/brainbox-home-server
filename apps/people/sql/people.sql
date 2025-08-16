--
-- Current Database: `people`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `people` /*!40100 DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci */;

USE `people`;

--
-- Table structure for table `data`
--

DROP TABLE IF EXISTS `data`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `data` (
  `dataID` int(11) NOT NULL AUTO_INCREMENT,
  `timeUpdated` datetime DEFAULT current_timestamp(),
  `personID` int(4) DEFAULT NULL,
  `addressLabel` varchar(100) NOT NULL,
  `addressValue` varchar(255) NOT NULL,
  PRIMARY KEY (`dataID`),
  KEY `personID` (`personID`),
  FULLTEXT KEY `addressValue` (`addressValue`),
  CONSTRAINT `data_ibfk_1` FOREIGN KEY (`personID`) REFERENCES `people` (`personID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5098 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `labels`
--

DROP TABLE IF EXISTS `labels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `labels` (
  `labelID` tinyint(4) NOT NULL AUTO_INCREMENT,
  `label` varchar(100) NOT NULL,
  `isCustom` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`labelID`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `people`
--

DROP TABLE IF EXISTS `people`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `people` (
  `personID` int(11) NOT NULL AUTO_INCREMENT,
  `androidContactID` varchar(100) DEFAULT NULL,
  `timeCreated` datetime NOT NULL DEFAULT current_timestamp(),
  `timeUpdated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `personName` varchar(100) DEFAULT NULL,
  `relationshipID` int(4) DEFAULT NULL,
  `thumbPath` varchar(100) DEFAULT '/images/personDefault.png',
  `imageData` text DEFAULT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  `timeDeleted` datetime DEFAULT NULL,
  PRIMARY KEY (`personID`),
  UNIQUE KEY `personName_2` (`personName`),
  KEY `relationshipID` (`relationshipID`),
  FULLTEXT KEY `personName` (`personName`),
  CONSTRAINT `people_ibfk_1` FOREIGN KEY (`relationshipID`) REFERENCES `relationships` (`relationshipID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1298 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `relationships`
--

DROP TABLE IF EXISTS `relationships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `relationships` (
  `relationshipID` int(4) NOT NULL AUTO_INCREMENT,
  `relationshipName` varchar(50) DEFAULT 'None',
  `serveruserID` int(11) DEFAULT NULL,
  `groupID` int(11) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') DEFAULT 'r-',
  `isCustom` tinyint(4) DEFAULT 1,
  PRIMARY KEY (`relationshipID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `relationships_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `relationships_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci COMMENT='xref with relationship col in addressbook';
/*!40101 SET character_set_client = @saved_cs_client */;


