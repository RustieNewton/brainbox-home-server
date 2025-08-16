--
-- Current Database: `domains`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `domains` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `domains`;

--
-- Table structure for table `domain`
--

DROP TABLE IF EXISTS `domain`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `domain` (
  `domainID` int(11) NOT NULL AUTO_INCREMENT,
  `accountID` int(11) DEFAULT NULL,
  `name` varchar(50) NOT NULL,
  `ddnsPassword` varchar(125) DEFAULT NULL,
  `IPv4Address` varchar(14) NOT NULL,
  `IPv6Address` varchar(39) DEFAULT NULL,
  `webRoot` varchar(50) DEFAULT NULL,
  `domainPriority` enum('primary','secondary') DEFAULT 'secondary',
  `datePurchased` date DEFAULT NULL,
  `dateExpires` date DEFAULT NULL,
  `serveruserID` int(2) DEFAULT NULL,
  `dnsUpdated` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`domainID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `domain_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `subdomain`
--

DROP TABLE IF EXISTS `subdomain`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subdomain` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `domainID` int(11) NOT NULL,
  `subdomain` varchar(20) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `domainID` (`domainID`),
  CONSTRAINT `subdomain_ibfk_1` FOREIGN KEY (`domainID`) REFERENCES `domain` (`domainID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

