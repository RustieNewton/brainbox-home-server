--
-- Current Database: `videos`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `videos` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `videos`;

--
-- Table structure for table `detected_faces`
--

DROP TABLE IF EXISTS `detected_faces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detected_faces` (
  `faceID` int(11) NOT NULL AUTO_INCREMENT,
  `videoID` int(11) NOT NULL,
  `x` int(11) DEFAULT NULL,
  `y` int(11) DEFAULT NULL,
  `w` int(11) DEFAULT NULL,
  `h` int(11) DEFAULT NULL,
  PRIMARY KEY (`faceID`),
  KEY `videoID` (`videoID`),
  CONSTRAINT `detected_faces_ibfk_1` FOREIGN KEY (`videoID`) REFERENCES `videos` (`videoID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `recognised_faces`
--

DROP TABLE IF EXISTS `recognised_faces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recognised_faces` (
  `recogID` int(11) NOT NULL AUTO_INCREMENT,
  `faceID` int(11) NOT NULL,
  `personID` int(11) NOT NULL,
  PRIMARY KEY (`recogID`),
  KEY `faceID` (`faceID`),
  CONSTRAINT `recognised_faces_ibfk_1` FOREIGN KEY (`faceID`) REFERENCES `detected_faces` (`faceID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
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
  KEY `groupID` (`groupID`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `transcoding`
--

DROP TABLE IF EXISTS `transcoding`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transcoding` (
  `serveruserID` int(11) NOT NULL,
  `format` enum('ogg','webm','mp4','m4v') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `videos`
--

DROP TABLE IF EXISTS `videos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `videos` (
  `videoID` int(6) NOT NULL,
  `fsID` int(11) DEFAULT NULL,
  `tags` varchar(200) DEFAULT NULL,
  `timeCreated` datetime NOT NULL DEFAULT current_timestamp(),
  `subject` varchar(100) DEFAULT 'CopyToTheBox uploaded video',
  `hash` char(64) DEFAULT NULL,
  `album` varchar(50) DEFAULT 'uploads',
  `url` varchar(200) DEFAULT NULL,
  `thumbPath` varchar(100) DEFAULT '/images/videoThumb.png',
  `geoLocation` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`videoID`),
  KEY `fsID` (`fsID`),
  CONSTRAINT `videos_ibfk_1` FOREIGN KEY (`fsID`) REFERENCES `fs`.`fs` (`fsID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


