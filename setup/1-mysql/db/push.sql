--
-- Current Database: `push`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `push` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `push`;

--
-- Table structure for table `subscriptions`
--

DROP TABLE IF EXISTS `subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscriptions` (
  `subscriptionID` int(11) NOT NULL AUTO_INCREMENT,
  `endpoint` varchar(255) NOT NULL,
  `p256dh` varchar(88) DEFAULT NULL,
  `auth` varchar(24) DEFAULT NULL,
  PRIMARY KEY (`subscriptionID`),
  UNIQUE KEY `ep` (`endpoint`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


