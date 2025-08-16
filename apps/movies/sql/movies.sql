--
-- Current Database: `movies`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `movies` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `movies`;

--
-- Table structure for table `movies`
--

DROP TABLE IF EXISTS `movies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `movies` (
  `movieID` int(4) NOT NULL AUTO_INCREMENT,
  `aliasPath` varchar(255) NOT NULL,
  `imdbID` varchar(10) DEFAULT NULL,
  `imdbRating` varchar(3) DEFAULT NULL,
  `imdbVotes` varchar(20) DEFAULT NULL,
  `timeCreated` datetime DEFAULT current_timestamp(),
  `lastWatched` datetime DEFAULT NULL,
  `lastPosition` decimal(12,8) DEFAULT NULL,
  `Genre` varchar(100) DEFAULT NULL,
  `Title` varchar(200) DEFAULT NULL,
  `Released` varchar(20) DEFAULT NULL,
  `Year` varchar(4) DEFAULT NULL,
  `Rated` varchar(5) DEFAULT NULL,
  `Runtime` varchar(20) DEFAULT NULL,
  `Director` varchar(50) DEFAULT NULL,
  `Writer` varchar(512) DEFAULT NULL,
  `Actors` varchar(100) DEFAULT NULL,
  `Plot` varchar(1000) DEFAULT NULL,
  `Awards` varchar(100) DEFAULT NULL,
  `Country` varchar(100) DEFAULT NULL,
  `Language` varchar(100) DEFAULT NULL,
  `Ratings` varchar(150) DEFAULT NULL,
  `Production` varchar(100) DEFAULT NULL,
  `Website` varchar(100) DEFAULT NULL,
  `Poster` varchar(255) DEFAULT NULL,
  `url` varchar(250) DEFAULT NULL,
  `thumbPath` varchar(100) DEFAULT '/images/videoThumb.png',
  `hits` int(3) NOT NULL DEFAULT 0,
  `isAdult` tinyint(4) NOT NULL DEFAULT 1,
  `isDeleted` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`movieID`)
) ENGINE=InnoDB AUTO_INCREMENT=134 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `wishlist`
--

DROP TABLE IF EXISTS `wishlist`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wishlist` (
  `wishID` int(11) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(11) DEFAULT NULL,
  `groupID` int(11) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `comment` text DEFAULT NULL,
  `isScheduled` tinyint(4) NOT NULL DEFAULT 0,
  `isRecorded` tinyint(4) NOT NULL DEFAULT 0,
  `isCopied` tinyint(4) NOT NULL DEFAULT 0,
  `isTranscoded` tinyint(4) NOT NULL DEFAULT 0,
  `isProcessed` tinyint(4) NOT NULL DEFAULT 0,
  `isTwoPart` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`wishID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`)
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;


