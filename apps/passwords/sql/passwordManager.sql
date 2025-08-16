--
-- Current Database: `password_manager`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `password_manager` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `password_manager`;

--
-- Table structure for table `websites`
--

DROP TABLE IF EXISTS `websites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `websites` (
  `passwordID` int(4) NOT NULL AUTO_INCREMENT,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `timeUpdated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `serveruserID` int(2) NOT NULL,
  `url` varchar(100) DEFAULT NULL,
  `siteName` varchar(125) DEFAULT NULL,
  `searchableName` varchar(125) DEFAULT NULL,
  `userName` varchar(50) NOT NULL,
  `hint1` varchar(100) DEFAULT NULL,
  `cryptoPass1` varchar(588) DEFAULT NULL,
  `hint2` varchar(100) DEFAULT NULL,
  `cryptoPass2` varchar(588) DEFAULT NULL,
  `hint3` varchar(100) DEFAULT NULL,
  `cryptoPass3` varchar(588) DEFAULT NULL,
  `hint4` varchar(100) DEFAULT NULL,
  `cryptoPass4` varchar(588) DEFAULT NULL,
  `hint5` varchar(100) DEFAULT NULL,
  `cryptoPass5` varchar(588) DEFAULT NULL,
  `isDeleted` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`passwordID`),
  KEY `serveruserID` (`serveruserID`)
) ENGINE=InnoDB AUTO_INCREMENT=3924 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;


