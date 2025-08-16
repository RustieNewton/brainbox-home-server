--
-- Current Database: `photos`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `photos` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `photos`;

--
-- Table structure for table `detected_faces`
--

DROP TABLE IF EXISTS `detected_faces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detected_faces` (
  `faceID` int(11) NOT NULL AUTO_INCREMENT,
  `x` int(11) DEFAULT NULL,
  `y` int(11) DEFAULT NULL,
  `w` int(11) DEFAULT NULL,
  `h` int(11) DEFAULT NULL,
  `photoID` int(11) DEFAULT NULL,
  PRIMARY KEY (`faceID`),
  KEY `photoID` (`photoID`),
  CONSTRAINT `detected_faces_ibfk_1` FOREIGN KEY (`photoID`) REFERENCES `photos` (`photoID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `photos`
--

DROP TABLE IF EXISTS `photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `photos` (
  `photoID` int(11) NOT NULL AUTO_INCREMENT,
  `fsID` int(11) DEFAULT NULL,
  `tags` varchar(200) DEFAULT NULL,
  `timeCreated` timestamp NOT NULL DEFAULT current_timestamp(),
  `subject` varchar(255) DEFAULT 'CopyToTheBox uploaded photo',
  `hash` char(64) DEFAULT NULL,
  `album` char(50) DEFAULT 'uploads',
  `url` varchar(200) DEFAULT NULL,
  `thumbPath` varchar(100) DEFAULT '/images/photoThumb.png',
  `geoLocation` varchar(256) NOT NULL,
  `cameraMake` varchar(50) NOT NULL,
  `focalLength` decimal(3,2) DEFAULT NULL,
  `aperture` decimal(3,2) DEFAULT NULL,
  `fNumber` varchar(6) DEFAULT NULL,
  `shutterSpeed` varchar(6) DEFAULT NULL,
  `isoSpeed` int(2) DEFAULT NULL,
  `height` int(4) DEFAULT NULL,
  `width` int(4) DEFAULT NULL,
  PRIMARY KEY (`photoID`),
  KEY `fsID` (`fsID`),
  CONSTRAINT `photos_ibfk_1` FOREIGN KEY (`fsID`) REFERENCES `fs`.`fs` (`fsID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6272 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


