-- MySQL dump 10.19  Distrib 10.3.34-MariaDB, for debian-linux-gnueabihf (armv8l)
--
-- Host: localhost    Database: apps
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
-- Current Database: `apps`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `apps` /*!40100 DEFAULT CHARACTER SET utf8mb4 */;

USE `apps`;

--
-- Table structure for table `appNames`
--

DROP TABLE IF EXISTS `appNames`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appNames` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(30) DEFAULT NULL,
  `icon` varchar(50) NOT NULL,
  `colour` varchar(10) NOT NULL,
  `linkPage` varchar(100) NOT NULL,
  `hits` smallint(6) DEFAULT 0,
  `db` varchar(25) DEFAULT NULL,
  `tb` varchar(25) DEFAULT NULL,
  `isDisplayed` tinyint(4) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appNames`
--

LOCK TABLES `appNames` WRITE;
/*!40000 ALTER TABLE `appNames` DISABLE KEYS */;
INSERT INTO `appNames` VALUES (2,'Timers','fa fa-clock-o','#e56661','/apps/timers/',7,NULL,NULL,1),(3,'Office','fa fa-file-o','#b9218b','/apps/office/',26,NULL,NULL,1),(5,'SqueezeBox','fa fa-music','#ff33cc','/apps/squeezebox/',634,NULL,NULL,1),(8,'HomeLock','fa fa-lock','#33cc33','/apps/homelock/',2,NULL,NULL,1),(10,'Health','fa fa-heartbeat','#e0ead1','/apps/health/',9,NULL,NULL,1),(11,'homeCare','fa fa-heart-o','pink','/apps/homeCare/',4,NULL,NULL,1),(12,'Assistive','fa fa-wheelchair-alt','#ff1a1a','/apps/assistive/',4,NULL,NULL,1),(13,'Warmbox','fa fa-thermometer-3','#ff9900','/apps/warmbox/',2,NULL,NULL,1),(15,'Growbox','fa fa-leaf','green','/apps/growbox/',18,NULL,NULL,1),(16,'Pets','fa fa-paw','#33a592','/apps/pets/',9,NULL,NULL,1),(17,'Inventory','fa fa-umbrella','#f4e61a','/apps/inventory/',5,NULL,NULL,1),(18,'Calendar','fa fa-calendar','#FFCC66','/apps/calendar/',122,NULL,NULL,1),(19,'Movies','fa fa-film','#0c7bf1','/apps/movies/',458,NULL,NULL,1),(20,'Photos','fa fa-camera','#d7f6f4','/apps/photos/',7,NULL,NULL,1),(21,'Lists','fa fa-list','#c4512d','/apps/lists/',176,NULL,NULL,1),(22,'People','fa fa-address-card','#8598b5','/apps/people/',236,NULL,NULL,1),(23,'Notes','fa fa-paperclip','#9df221','/apps/notes/',150,'notes','notes',1),(24,'Bookmarks','fa fa-bookmark-o','#3366ff','/apps/bookmarks/',200,NULL,NULL,1),(25,'PhoneBox','fa fa-phone','#ec1461','/apps/phoneBox/',148,NULL,NULL,1),(26,'Groceries','fa fa-shopping-cart','#2ce81c','/apps/groceries/',219,NULL,NULL,1),(28,'Websites','fa fa-globe','#90f0eb','/apps/websiteMaker/',5,'mailserver','virtual_domains',1),(30,'inBox','fa fa-paper-plane-o','#3399ff','/apps/inBox/',363,NULL,NULL,1),(31,'Electric','fa fa-plug','#d53000','/apps/electric/',2,NULL,NULL,1),(34,'heatingOil','fa fa-fire','#71affd','/apps/heatingOil/',2,NULL,NULL,1),(35,'Water','fa fa-tint','blue','/apps/water/',4,NULL,NULL,1),(36,'Appliances','fa fa-plug','#5351eb','/apps/appliances/',5,NULL,NULL,1),(37,'Banking','fa fa-bank','#ff704d','/apps/banking/',4,NULL,NULL,1),(38,'homeVideos','fa fa-video-camera','#a1eb3a','/apps/homeVideos/',29,NULL,NULL,1),(39,'BookBox','fa fa-book','#161d5f','/apps/bookBox/',130,NULL,NULL,1),(40,'News','fa fa-info-circle','#000044','/apps/news/',3,NULL,NULL,1),(41,'Vehicles','fa fa-car','#935adc','/apps/vehicles/',14,'vehicles','vehicles',1),(42,'Savings','fa fa-gbp','#10f60a','/apps/savings/',4,NULL,NULL,1),(44,'Passwords','fa fa-key','#b56f30','/apps/passwords/',283,'bookmarks','protectedWebsites',1),(46,'Radio','fa fa-podcast','#8598b5','/apps/radio/',152,NULL,NULL,1),(47,'Gogglebox','fa fa-television','#8598b5','/apps/gogglebox/',66,NULL,NULL,1),(49,'MoneyBox','fa fa-calculator','#aabf62','/apps/moneybox/',54,'accounts',NULL,1),(50,'ToyBox','fa fa-child','#5c8535','/apps/toybox/',5,NULL,NULL,1),(52,'Investments','fa fa-line-chart','#991f00','/apps/investments/',3,'investments','investments',1),(55,'Properties','fa fa-home','#aabf62','/apps/properties/',7,'house','properties',1),(56,'Lighting','fa fa-lightbulb-o','#ffff33','/apps/lightbox/',2,'homeAuto','actuators',1),(57,'zoom','fa fa-fighter-jet','green','/apps/zoom/',2,NULL,NULL,1),(59,'Lunchbox','fa fa-cutlery','#20fe51','/apps/lunchbox/',50,'recipes','meals',1),(60,'House','fa fa-home','#c4512d','/apps/house/',2,NULL,NULL,1),(63,'Gas','fa fa-fire','orange','/apps/gas/',2,NULL,NULL,1),(64,'PostBox','fa fa-envelope-o','indigo','/apps/postbox/',2,NULL,NULL,1),(65,'Doorbell','fa fa-bell','olive','/apps/intercom/',2,NULL,NULL,1),(66,'Weather','fa fa-sun-o','#f7eb45','/apps/weather',0,'weather',NULL,1);
/*!40000 ALTER TABLE `appNames` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lifestyleApps`
--

DROP TABLE IF EXISTS `lifestyleApps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lifestyleApps` (
  `id` int(4) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(11) DEFAULT NULL,
  `groupID` int(4) DEFAULT NULL,
  `appID` varchar(16) DEFAULT NULL,
  `developerID` varchar(16) DEFAULT NULL,
  `version` varchar(6) DEFAULT NULL,
  `short_name` varchar(30) DEFAULT NULL,
  `description` varchar(70) DEFAULT NULL,
  `icon_path` varchar(50) DEFAULT NULL,
  `image_path` varchar(50) DEFAULT NULL,
  `theme_colour` varchar(7) DEFAULT NULL,
  `app_category` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `lifestyleApps_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `lifestyleApps_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `pwd`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lifestyleApps`
--

LOCK TABLES `lifestyleApps` WRITE;
/*!40000 ALTER TABLE `lifestyleApps` DISABLE KEYS */;
INSERT INTO `lifestyleApps` VALUES (2,14,4,'1f2d5e54a66f8fdd',NULL,NULL,'Weather','your local weather report','',NULL,'#cc3300','news/info'),(3,14,4,'CAZNDF25PFWR73RQ','1234554321aabbcc','0.1','Brainfeed','Get suitable news for your brain','',NULL,'#070934','news/info'),(4,14,4,'IHJYUGYRHTJG7T8T','1234554321aabbcc','0.1','Weight','Track your body weight','fa fa-balance-scale',NULL,'#224456','home health'),(5,14,4,'IHJYUGYRHTkihj5','1234554321aabbcc','0.1','Jabs','Track your family vaccinations','fa fa-medkit',NULL,'#224456','home health'),(6,14,4,'l9jnUGYRkn7ihj5','1234554321aabbcc','0.1','Medical history','Keep your family medical history','fa fa-stethoscope',NULL,'#22fd56','home health'),(7,14,4,'myh7UGYRkn7ihj5','1234554321aabbcc','0.1','Your baby','Keep your baby\'s steps','fa fa-child',NULL,'#22fd88','home health'),(8,14,4,'ges3UGYRkn7ihj5','1234554321aabbcc','0.1','Fit box','Record your fitness plan','fa fa-heartbeat',NULL,'#76ee88','home health'),(9,14,4,'lx3sUGYRkn7ihj5','1234554321aabbcc','0.1','Blob box','Record your bleeding','',NULL,'#76e9a8','home health');
/*!40000 ALTER TABLE `lifestyleApps` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2023-05-19 16:39:38
