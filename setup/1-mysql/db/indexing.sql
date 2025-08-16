--
-- Current Database: `indexing`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `indexing` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `indexing`;

--
-- Table structure for table `indexes`
--

DROP TABLE IF EXISTS `indexes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `indexes` (
  `indexID` int(11) NOT NULL AUTO_INCREMENT,
  `hash` char(64) NOT NULL,
  `token` char(100) NOT NULL,
  `freq` int(11) NOT NULL,
  `tokenStr` char(255) DEFAULT NULL,
  PRIMARY KEY (`indexID`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

