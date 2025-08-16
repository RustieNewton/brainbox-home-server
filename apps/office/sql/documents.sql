--
-- Current Database: `documents`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `documents` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `documents`;

--
-- Table structure for table `cms`
--

DROP TABLE IF EXISTS `cms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms` (
  `cmsID` int(11) NOT NULL AUTO_INCREMENT,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `timeUpdated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `timeFinal` enum('yes','no') NOT NULL DEFAULT 'no' COMMENT 'for docs sent out',
  `CMSType` enum('fileNote','letter','meetingNote','telNote') NOT NULL,
  `serveruserID` int(2) DEFAULT NULL,
  `groupID` int(2) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') DEFAULT 'r-',
  `personID` int(3) DEFAULT NULL,
  `address` varchar(500) NOT NULL,
  `tags` varchar(255) DEFAULT NULL,
  `subject` varchar(256) NOT NULL COMMENT '= subject/header for db docs',
  `hash` char(64) DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `salutation` varchar(50) NOT NULL COMMENT 'ie Dear Mr. Peters ',
  `enc` varchar(100) NOT NULL COMMENT 'link to /files',
  `cc` varchar(500) NOT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  `timeDeleted` datetime NOT NULL,
  PRIMARY KEY (`cmsID`),
  KEY `personID` (`personID`),
  CONSTRAINT `cms_ibfk_1` FOREIGN KEY (`personID`) REFERENCES `people`.`people` (`personID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1886 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `documents`
--

DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documents` (
  `documentID` int(6) NOT NULL AUTO_INCREMENT,
  `fsID` int(11) DEFAULT NULL,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `timeUpdated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `tags` varchar(200) DEFAULT NULL,
  `subject` varchar(255) NOT NULL DEFAULT 'CopyToTheBox upload',
  `hash` char(64) DEFAULT NULL,
  `url` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`documentID`),
  KEY `fsID` (`fsID`),
  CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`fsID`) REFERENCES `fs`.`fs` (`fsID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=848 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `scrambling`
--

DROP TABLE IF EXISTS `scrambling`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scrambling` (
  `serveruserID` int(11) NOT NULL,
  `scrambleDocument` tinyint(4) NOT NULL DEFAULT 0,
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `scrambling_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `sharing_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `sharing_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


