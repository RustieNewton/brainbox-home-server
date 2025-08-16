--
-- Current Database: `devices`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `devices` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `devices`;

--
-- Table structure for table `devices`
--

DROP TABLE IF EXISTS `devices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `devices` (
  `deviceID` int(11) NOT NULL AUTO_INCREMENT,
  `accountID` int(5) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `model` varchar(50) DEFAULT NULL,
  `maker` char(25) DEFAULT NULL,
  `deviceStr` varchar(255) NOT NULL,
  PRIMARY KEY (`deviceID`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

