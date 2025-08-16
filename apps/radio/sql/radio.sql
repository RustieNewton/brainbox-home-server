--
-- Current Database: `radio`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `radio` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `radio`;

--
-- Table structure for table `favourites`
--

DROP TABLE IF EXISTS `favourites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `favourites` (
  `id` int(2) NOT NULL AUTO_INCREMENT,
  `stationName` varchar(50) DEFAULT NULL,
  `hits` int(5) DEFAULT 1,
  `url` varchar(200) DEFAULT NULL,
  `uuid` varchar(36) DEFAULT NULL,
  `icon` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `recordings`
--

DROP TABLE IF EXISTS `recordings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recordings` (
  `recordingID` int(11) NOT NULL AUTO_INCREMENT,
  `fsID` int(11) NOT NULL,
  `Title` varchar(50) DEFAULT 'No title',
  `Artist` varchar(50) DEFAULT 'No artist',
  `aliasPath` varchar(100) NOT NULL,
  PRIMARY KEY (`recordingID`),
  KEY `fsID` (`fsID`),
  CONSTRAINT `recordings_ibfk_1` FOREIGN KEY (`fsID`) REFERENCES `fs`.`fs` (`fsID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


