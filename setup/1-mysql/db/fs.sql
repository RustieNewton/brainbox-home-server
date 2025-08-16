--
-- Current Database: `fs`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `fs` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `fs`;

--
-- Table structure for table `fs`
--

DROP TABLE IF EXISTS `fs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fs` (
  `fsID` int(11) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(11) DEFAULT NULL,
  `groupID` int(11) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') DEFAULT 'r-',
  `filePath` varchar(255) NOT NULL,
  `filesize` int(10) unsigned DEFAULT NULL,
  `contentType` char(50) DEFAULT NULL,
  `atime` int(11) DEFAULT NULL,
  `mtime` int(11) DEFAULT NULL,
  `ctime` int(11) DEFAULT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  `isArchived` tinyint(4) DEFAULT 0,
  `isScrambled` tinyint(4) DEFAULT 0,
  `isProcessed` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`fsID`),
  UNIQUE KEY `filePath` (`filePath`),
  KEY `groupID` (`groupID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `fs_ibfk_1` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL,
  CONSTRAINT `fs_ibfk_2` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33391 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


