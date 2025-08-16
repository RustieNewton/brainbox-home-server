--
-- Current Database: `books`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `books` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `books`;

--
-- Table structure for table `books`
--

DROP TABLE IF EXISTS `books`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `books` (
  `bookID` int(5) NOT NULL AUTO_INCREMENT,
  `fsID` int(11) DEFAULT NULL,
  `timeCreated` timestamp NOT NULL DEFAULT current_timestamp(),
  `tags` varchar(200) NOT NULL,
  `hash` char(64) DEFAULT NULL,
  `genre` varchar(100) NOT NULL,
  `bookAuthor` varchar(100) NOT NULL,
  `bookTitle` varchar(256) NOT NULL,
  `url` varchar(100) DEFAULT NULL,
  `comment` varchar(500) NOT NULL,
  PRIMARY KEY (`bookID`),
  KEY `fsID` (`fsID`),
  FULLTEXT KEY `bookAuthor` (`bookAuthor`,`bookTitle`,`comment`),
  CONSTRAINT `books_ibfk_3` FOREIGN KEY (`fsID`) REFERENCES `fs`.`fs` (`fsID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=878 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `genres`
--

DROP TABLE IF EXISTS `genres`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `genres` (
  `genreID` int(11) NOT NULL AUTO_INCREMENT,
  `genreStr` char(50) NOT NULL,
  PRIMARY KEY (`genreID`)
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
  `author` varchar(100) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  PRIMARY KEY (`wishID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

