--
-- Current Database: `lists`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `lists` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `lists`;

--
-- Table structure for table `items`
--

DROP TABLE IF EXISTS `items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `items` (
  `listItemID` int(6) NOT NULL AUTO_INCREMENT,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `timeUpdated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `dtstart` datetime DEFAULT NULL,
  `dtend` datetime DEFAULT NULL,
  `listID` int(2) DEFAULT NULL,
  `summary` varchar(250) DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  `url` varchar(255) NOT NULL,
  `isDone` tinyint(4) DEFAULT 0,
  `geoLocation` varchar(500) DEFAULT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `isdeleted` tinyint(4) DEFAULT 0,
  `timeDeleted` datetime DEFAULT NULL,
  PRIMARY KEY (`listItemID`),
  KEY `listID` (`listID`),
  FULLTEXT KEY `item` (`summary`,`description`),
  CONSTRAINT `items_ibfk_8` FOREIGN KEY (`listID`) REFERENCES `lists` (`listID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=909 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lists`
--

DROP TABLE IF EXISTS `lists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lists` (
  `listID` int(4) NOT NULL AUTO_INCREMENT,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `timeUpdated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `listName` varchar(100) NOT NULL,
  `serveruserID` int(2) DEFAULT NULL,
  `groupID` int(2) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') DEFAULT 'r-',
  `isdeleted` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`listID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `lists_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `lists_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `research`
--

DROP TABLE IF EXISTS `research`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `research` (
  `researchID` int(11) NOT NULL AUTO_INCREMENT,
  `listItemID` int(11) DEFAULT NULL,
  `noteID` int(11) DEFAULT NULL,
  `serveruserID` int(2) DEFAULT NULL,
  `groupID` int(2) DEFAULT NULL,
  `groupPermissions` enum('rw','r-') DEFAULT 'r-',
  `url` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `imagePath` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`researchID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  KEY `noteID` (`noteID`),
  KEY `listItemID` (`listItemID`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


