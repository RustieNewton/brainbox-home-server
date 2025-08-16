--
-- Current Database: `mailserver`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `mailserver` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `mailserver`;

--
-- Table structure for table `attachments`
--

DROP TABLE IF EXISTS `attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attachments` (
  `attachmentID` int(11) NOT NULL AUTO_INCREMENT,
  `emailID` int(11) DEFAULT NULL,
  `fsID` int(11) DEFAULT NULL,
  `hash` char(64) DEFAULT NULL,
  PRIMARY KEY (`attachmentID`)
) ENGINE=InnoDB AUTO_INCREMENT=203 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `blocked`
--

DROP TABLE IF EXISTS `blocked`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `blocked` (
  `blockID` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(100) DEFAULT NULL,
  `serveruserID` int(11) NOT NULL,
  PRIMARY KEY (`blockID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `blocked_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `custom_footer`
--

DROP TABLE IF EXISTS `custom_footer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `custom_footer` (
  `footerID` int(11) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(11) NOT NULL,
  `isSelected` tinyint(4) DEFAULT NULL,
  `footerContent` text DEFAULT NULL,
  PRIMARY KEY (`footerID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `custom_footer_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `emails`
--

DROP TABLE IF EXISTS `emails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `emails` (
  `emailID` int(11) NOT NULL AUTO_INCREMENT,
  `timeReceived` timestamp NOT NULL DEFAULT current_timestamp(),
  `timeSent` datetime NOT NULL,
  `serveruserID` int(2) DEFAULT NULL,
  `groupID` int(2) DEFAULT NULL,
  `personID` int(11) DEFAULT NULL,
  `toName` varchar(255) DEFAULT NULL,
  `toEmail` varchar(100) NOT NULL,
  `fromName` varchar(255) DEFAULT NULL,
  `fromEmail` varchar(100) NOT NULL,
  `cc` varchar(500) DEFAULT NULL,
  `bcc` varchar(500) DEFAULT NULL,
  `tags` varchar(100) DEFAULT NULL,
  `labelID` int(11) DEFAULT 999,
  `subject` varchar(255) NOT NULL,
  `emailText` mediumtext DEFAULT NULL,
  `html` mediumtext DEFAULT NULL,
  `hash` char(64) DEFAULT NULL,
  `isRead` tinyint(4) DEFAULT 0,
  `isStarred` tinyint(4) DEFAULT 0,
  `direction` enum('in','out') DEFAULT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`emailID`),
  KEY `person_email` (`fromName`),
  KEY `groupID` (`groupID`),
  KEY `labelID` (`labelID`),
  FULLTEXT KEY `subject` (`subject`,`emailText`,`html`),
  CONSTRAINT `emails_ibfk_1` FOREIGN KEY (`groupID`) REFERENCES `people`.`people` (`personID`) ON DELETE SET NULL,
  CONSTRAINT `emails_ibfk_2` FOREIGN KEY (`labelID`) REFERENCES `labels` (`labelID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1949 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `labels`
--

DROP TABLE IF EXISTS `labels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `labels` (
  `labelID` int(11) NOT NULL AUTO_INCREMENT,
  `labelName` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`labelID`)
) ENGINE=InnoDB AUTO_INCREMENT=1002 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `out_of_office`
--

DROP TABLE IF EXISTS `out_of_office`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `out_of_office` (
  `outID` int(11) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(11) NOT NULL,
  `out_of_office` tinyint(4) DEFAULT NULL,
  `expires` datetime DEFAULT NULL,
  `message` text DEFAULT NULL,
  PRIMARY KEY (`outID`),
  KEY `CONTRAINT` (`serveruserID`),
  CONSTRAINT `CONTRAINT` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
  `groupID` int(11) NOT NULL,
  PRIMARY KEY (`shareID`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `virtual_aliases`
--

DROP TABLE IF EXISTS `virtual_aliases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `virtual_aliases` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `source` varchar(100) DEFAULT NULL,
  `destination` varchar(100) DEFAULT NULL,
  `displayName` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `users_fk` (`user_id`),
  KEY `displayName` (`displayName`),
  KEY `source` (`source`),
  CONSTRAINT `users_fk` FOREIGN KEY (`user_id`) REFERENCES `virtual_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `virtual_users`
--

DROP TABLE IF EXISTS `virtual_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `virtual_users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `domain_id` int(11) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `serveruserID` int(11) DEFAULT NULL,
  `displayName` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  KEY `displayName` (`displayName`),
  KEY `email` (`email`),
  KEY `serveruserID` (`serveruserID`),
  KEY `domain_id` (`domain_id`),
  CONSTRAINT `virtual_users_ibfk_3` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `virtual_users_ibfk_4` FOREIGN KEY (`domain_id`) REFERENCES `domains`.`domain` (`domainID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


