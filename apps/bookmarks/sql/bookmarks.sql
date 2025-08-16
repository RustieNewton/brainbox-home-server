--
-- Current Database: `bookmarks`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `bookmarks` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `bookmarks`;

--
-- Table structure for table `bookmarks`
--

DROP TABLE IF EXISTS `bookmarks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookmarks` (
  `bookmarkID` int(5) NOT NULL AUTO_INCREMENT,
  `browserBookmarkID` varchar(20) DEFAULT NULL,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `timeUpdated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `type` varchar(25) NOT NULL DEFAULT 'web page',
  `serveruserID` int(11) NOT NULL,
  `groupID` int(11) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') NOT NULL DEFAULT 'r-',
  `tags` varchar(200) DEFAULT NULL,
  `title` varchar(200) DEFAULT NULL,
  `url` varchar(500) NOT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  `timeDeleted` datetime DEFAULT NULL,
  PRIMARY KEY (`bookmarkID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  FULLTEXT KEY `www_sub_ft` (`title`),
  CONSTRAINT `bookmarks_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `bookmarks_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4522 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `history`
--

DROP TABLE IF EXISTS `history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `history` (
  `historyID` int(5) NOT NULL AUTO_INCREMENT,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `url` varchar(200) DEFAULT NULL,
  `domain` varchar(50) DEFAULT NULL,
  `hits` int(11) DEFAULT 1,
  `serveruserID` int(2) DEFAULT NULL,
  `groupID` int(2) DEFAULT NULL,
  PRIMARY KEY (`historyID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `history_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `history_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10036 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `protectedWebsites`
--

DROP TABLE IF EXISTS `protectedWebsites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `protectedWebsites` (
  `passwordID` int(4) NOT NULL AUTO_INCREMENT,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `timeUpdated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `serveruserID` int(2) NOT NULL,
  `url` varchar(100) DEFAULT NULL,
  `siteName` varchar(125) DEFAULT NULL,
  `searchableName` varchar(125) DEFAULT NULL,
  `userName` varchar(50) NOT NULL,
  `hint1` varchar(100) DEFAULT NULL,
  `cryptoPass1` varchar(588) DEFAULT NULL,
  `hint2` varchar(100) DEFAULT NULL,
  `cryptoPass2` varchar(588) DEFAULT NULL,
  `hint3` varchar(100) DEFAULT NULL,
  `cryptoPass3` varchar(588) DEFAULT NULL,
  `hint4` varchar(100) DEFAULT NULL,
  `cryptoPass4` varchar(588) DEFAULT NULL,
  `hint5` varchar(100) DEFAULT NULL,
  `cryptoPass5` varchar(588) DEFAULT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`passwordID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `protectedWebsites_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3877 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sharing`
--

DROP TABLE IF EXISTS `sharing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sharing` (
  `shareID` int(11) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(11) NOT NULL,
  `groupID` int(11) DEFAULT NULL,
  PRIMARY KEY (`shareID`),
  KEY `groupID` (`groupID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `sharing_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `types`
--

DROP TABLE IF EXISTS `types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `types` (
  `id` int(2) NOT NULL AUTO_INCREMENT,
  `wwwType` varchar(25) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


