--
-- Current Database: `pwd`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `pwd` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `pwd`;

--
-- Table structure for table `labels`
--

DROP TABLE IF EXISTS `labels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `labels` (
  `id` tinyint(1) NOT NULL AUTO_INCREMENT,
  `label` varchar(100) NOT NULL,
  `isCustom` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `userData`
--

DROP TABLE IF EXISTS `userData`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `userData` (
  `dataID` int(3) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(4) DEFAULT NULL,
  `label` varchar(50) DEFAULT NULL,
  `value` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`dataID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `userData_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `userDefaults`
--

DROP TABLE IF EXISTS `userDefaults`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `userDefaults` (
  `id` int(1) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(2) DEFAULT NULL,
  `docGroupID` int(4) DEFAULT NULL,
  `dataGroupID` int(4) DEFAULT NULL,
  `contactsGroupID` int(4) DEFAULT NULL,
  `emailGroupID` int(4) DEFAULT NULL,
  `calendarGroupID` int(4) DEFAULT NULL,
  `mediaGroupID` int(4) DEFAULT NULL,
  `videoGroupID` int(4) DEFAULT NULL,
  `emailID` int(4) DEFAULT NULL,
  `calendarID` int(4) DEFAULT NULL,
  `Letter Sign Off Name` varchar(100) NOT NULL,
  `audio_transcode` enum('true','false') DEFAULT 'false',
  `audio_original` enum('true','false') DEFAULT 'true',
  `audio_format` enum('opus','flac','mp3','ogg') DEFAULT 'opus',
  `video_transcode` enum('true','false') DEFAULT 'false',
  `video_original` enum('true','false') DEFAULT 'true',
  `video_format` enum('mp4','m4v','webm') DEFAULT 'mp4',
  PRIMARY KEY (`id`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `userDefaults_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `serveruserID` int(2) NOT NULL AUTO_INCREMENT,
  `isAdult` tinyint(4) DEFAULT 0,
  `serverUser` varchar(50) NOT NULL,
  `hash` varchar(256) NOT NULL,
  `protectedKey` varchar(588) DEFAULT NULL,
  `loginFlag` int(1) NOT NULL DEFAULT 0,
  `adminPassword` tinyint(1) NOT NULL DEFAULT 1,
  `rsyncID` varchar(8) DEFAULT NULL,
  `homeDirectory` varchar(50) DEFAULT NULL,
  `familiarName` varchar(50) DEFAULT NULL,
  `recoveryQuestion` varchar(100) DEFAULT NULL,
  `lastRecovered` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`serveruserID`),
  UNIQUE KEY `rsyncID` (`rsyncID`),
  KEY `author_indx` (`serverUser`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;


