--
-- Current Database: `notes`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `notes` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `notes`;

--
-- Table structure for table `notes`
--

DROP TABLE IF EXISTS `notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notes` (
  `noteID` int(11) NOT NULL AUTO_INCREMENT,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `timeUpdated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `serveruserID` int(11) DEFAULT NULL,
  `groupID` int(11) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') NOT NULL DEFAULT 'r-',
  `tags` varchar(200) DEFAULT NULL,
  `title` varchar(100) DEFAULT NULL,
  `content` mediumtext DEFAULT NULL,
  `personID` int(11) DEFAULT NULL,
  `url` text DEFAULT NULL,
  `isDeleted` enum('true','false') NOT NULL DEFAULT 'false',
  `timeDeleted` datetime DEFAULT NULL,
  PRIMARY KEY (`noteID`),
  FULLTEXT KEY `subject` (`title`,`content`)
) ENGINE=InnoDB AUTO_INCREMENT=409 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

