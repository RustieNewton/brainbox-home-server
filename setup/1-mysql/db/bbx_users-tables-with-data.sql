-- MySQL dump 10.19  Distrib 10.3.34-MariaDB, for debian-linux-gnueabihf (armv8l)
--
-- Host: localhost    Database: pwd
-- ------------------------------------------------------
-- Server version	10.3.34-MariaDB-0+deb10u1

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `pwd`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `pwd` /*!40100 DEFAULT CHARACTER SET utf8mb4 */;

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
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `labels`
--

LOCK TABLES `labels` WRITE;
/*!40000 ALTER TABLE `labels` DISABLE KEYS */;
INSERT INTO `labels` VALUES (1,'Short readable name',0),(3,'Postal address',0),(4,'Best phone number',0),(5,'Best email',0),(6,'Tax Reference Number',0),(7,'Driving Licence Number',0),(8,'Passport Number',0),(9,'National Insurance Number',0),(10,'Height',0),(11,'Shoe size',0),(12,'Chest size',0),(13,'Waist size',0),(14,'Inside leg length',0),(15,'Arm length',0);
/*!40000 ALTER TABLE `labels` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `userData`
--

LOCK TABLES `userData` WRITE;
/*!40000 ALTER TABLE `userData` DISABLE KEYS */;
INSERT INTO `userData` VALUES (1,14,'Short readable name','Russell Newton'),(2,14,'What Brainbox calls you','Your fluffiness'),(3,14,'Postal address','Hillside House, Kirstead Green,Norfolk, NR15 1EB'),(4,14,'Best phone number','0330 122 9810'),(5,14,'Best email','russell@newton.house'),(6,14,'Driving licence number','NEWTO605157RS9YG'),(7,14,'Passport number','532098207'),(8,14,'National Insurance number','NM855112D');
/*!40000 ALTER TABLE `userData` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `userDefaults`
--

LOCK TABLES `userDefaults` WRITE;
/*!40000 ALTER TABLE `userDefaults` DISABLE KEYS */;
INSERT INTO `userDefaults` VALUES (1,14,4,4,4,18,4,6,NULL,0,1,'Dr Russell Newton','true','false','opus','false','true','mp4'),(3,13,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,'','false','true','opus','false','true','mp4');
/*!40000 ALTER TABLE `userDefaults` ENABLE KEYS */;
UNLOCK TABLES;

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
  PRIMARY KEY (`serveruserID`),
  UNIQUE KEY `rsyncID` (`rsyncID`),
  KEY `author_indx` (`serverUser`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8 ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (13,1,'Administrator','$2y$12$oJGIWPnoed09DfT4g7qz9O6lS81o9Xy0XYmTgGORocof7uh0OWKFi','ZGVmNTAyMDAwMWY0NjkwM2I4MTE3ZjZmNTA1ZDA3MGU1Y2YzZDVlZTNhOTE4YzRkODU1ZmZlYTllZGQyNDI2ZjM2NTYyYjg0NDkzM2NmNDJiZTdjMDZlMjlkMTRmNGI4OGRiOTAwZDc3MWMyZTRjYTE2ZDQxYmMxMDA1ZmNjYWU2ZTVhNzIzZWY3OWRlMDY2Mjk1YTBlNDA0ODdhZTUzM2RiNTM0MWM4NGM1NGUyZjk2OTY5ZTE0NDljNTNhYjFlOGZmNWViODdjNzU5MWNlZGQ1ZTNmN2Y0OTc5YjQ2MDM3OTJiODU4OTFiZDIxZmNlNjY0ZjcwYzFmNzc4ZjZkNmJmYjFiODQ0OGY4MDZmYjhhYjEyMmNhNzk3MDIzMWE3ZGI4NDU2ZTkyNDQ0MTNiOGNjYjQzODA1MmQyYTZmMjFmNmUzYjEyMGRiZmRjOTE2NzBjMzA0ZjhkMjJlMmI4YWY0OGZkNTlmM2MzOGI0MWMyZjNmZjM0MzBhMmU0ODI1NjNkMzE3MmZlYmZiMzg3MTE0OWY4OWQ0OGM0ZmU1Mzk2MTY5MTUyYTVmMWY5OThlYzVjZWFhNzI=',0,0,NULL,'','administrator'),(14,1,'Russ','$2y$12$upHRPWzRqKlV6NjvSXmfu.g/jZ3e.3Vr/04oEjPpaeZhAe3gtal2a','ZGVmNTAyMDA1YzQwY2JkMzdlNjdjMTZlYzNlN2RlZmJiODRmNzg1M2QyYTJiZjRmZjZlYzA5ZmNlN2Q0OTYxZjlkNGRjZmY3MWVkYzc0OWQ3MDNjODlkNTA3ODUzM2M0NDJkYmE5ZWUyMjk1YjMyNTI0Y2JlMmMyMzZmZmNlYjY0YjYzYjk3NTU0ODQ5NTZlNjkyMjI1MTIzMjYyZmM2NTM1MTc1NDc0N2VlMGVjNWUzMDMzMjM5Y2Q1Zjk4MTdmZWZhMzRkOWMwNDE0MjRlY2EyMDI5Yjg3Njk5NTYwZGVkM2NhNDIxNThhNDVmYTY2ZjI4ZTU1M2E1NzJhMzBhZjBkZTg1OWFjMzMzNDFkOWQ2NjZlNDAzOGY1ODg3NGRhYWVkY2JjNDBmY2MyNGFmMzljN2FkYTZjMzcxZGQzYThjOTllNGUwNjQwNDFiMDA2YTg0ODk3MWQ1NTU4M2FkMjc2YTUyZGFkMDEzOTUxOTg0ZTg4Njg3NmNlMDU5Yjk3OTgyZTM0NmU3YjUyY2U5OTg4Nzg4NTA0ZjhmOTY3N2MyNjczMmNjYjAxYzA1NjVhN2Q4MmM5ZjU=',0,0,'vu65efsi','Russell_Newton','Your highness'),(48,0,'Captain Hook','$2y$12$llrBXGevJPlY3IS5y/pOFOf6TzZmbxhTfKsOYyTFRBXgbiq578eHq','',0,1,'4YG2icH3','Captain_Hook',NULL),(50,0,'Wendy Darling','$2y$12$HpoA9yPP0BShpX4kQ.2EJO4mHn8O/lzwQJURNBoLEaLVJCfGQd3X6','ZGVmNTAyMDA2ZmIzMmJkNDA0YjA3ODUxNWQyZmI4YTY4ZmFjMTg5NzYwZDU0Yzg2NGQxNDg2ZWY5NjVjNjI1YWU1ODRlZWJjM2FmZTBlYTY5NThkMzc3NDE2ODBkY2YzZTRhODc5MDM3ZDI0YWJhZjljYjg0Zjg2ZGVmZTVjZjNiNzU0ZmNkYmM3NGRjZDQyMmE5NzA2NjFmMDliZWY4Y2I1MTc4YmRhNjlhN2U1Y2I2NjFhOTc4ZjhjYjk3YTBkMDc0NjQ3OWQ5NmEzNTFjZDUwYTVmODUwZTM1MzNkNTUwNmNkYjlmMGQwY2RlMTIwYTI1NTJiMjhlNDhkMDczOGI5MmRlZDYzZjVjYTNjN2FhNmU3ZTFlMGE4NmNiYWE0OGM2ZjI5ZDExODU0YjA5Mzk5ODRiN2MwMjMzZGUxMTFlZDE3MWIwOTBlOGQ5NjEyNDI0ZDViM2Q5ZDA5ZTA0ZTVjOTdmYzc5NzJhZjkwYWJjODZmNjFjZmI2NDQwNTFkMWQwMjFmYWVmY2Q0ZDVkMmZkMTRiM2FkODBkMmNmYzZmZmFmNWQwOGM3NDM3YTE5YjVhMzYxNDA=',0,0,'aDRf2SLz','Wendy_Darling',NULL),(51,0,'Captain Pugwash','$2y$12$wiq1FO0VtqLipMLXD9.HAOzA7yeW8CUxe0CFlFmw2C6JfXtIFQCsW','',0,0,'24aPdGid','Captain_Pugwash',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2023-05-21 12:47:55
