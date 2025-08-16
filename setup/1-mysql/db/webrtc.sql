--
-- Current Database: `webrtc`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `webrtc` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `webrtc`;

--
-- Table structure for table `connections`
--

DROP TABLE IF EXISTS `connections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `connections` (
  `connectionID` varchar(32) NOT NULL,
  `meetingTime` datetime DEFAULT NULL,
  `meetingDescription` varchar(100) DEFAULT NULL,
  `A_sdp` longtext DEFAULT NULL,
  `B_sdp` longtext DEFAULT NULL,
  `A_ice` varchar(1028) DEFAULT NULL,
  `B_ice` varchar(1028) DEFAULT NULL,
  PRIMARY KEY (`connectionID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


