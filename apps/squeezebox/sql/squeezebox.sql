--
-- Current Database: `music`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `music` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `music`;

--
-- Table structure for table `albums`
--

DROP TABLE IF EXISTS `albums`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `albums` (
  `albumID` int(11) NOT NULL AUTO_INCREMENT,
  `genre` varchar(255) DEFAULT NULL,
  `primaryGenre` varchar(25) DEFAULT NULL,
  `artist` varchar(100) NOT NULL,
  `album` varchar(100) NOT NULL,
  `releaseDate` date DEFAULT NULL,
  `firstRelease` date DEFAULT NULL,
  `country` varchar(2) DEFAULT NULL,
  `albumDuration` varchar(16) DEFAULT NULL,
  `numOfTracks` int(2) DEFAULT NULL,
  `label` varchar(100) DEFAULT NULL,
  `labelID` varchar(36) DEFAULT NULL,
  `barcode` varchar(20) DEFAULT NULL,
  `amazonCode` varchar(10) DEFAULT NULL,
  `mbDiscID` varchar(28) DEFAULT NULL,
  `mbReleaseGroupID` varchar(36) DEFAULT NULL,
  `mbReleaseID` varchar(36) DEFAULT NULL,
  `mbArtistID` varchar(36) DEFAULT NULL,
  `frontCoverPath` varchar(200) DEFAULT NULL,
  `backCoverPath` varchar(200) DEFAULT NULL,
  `thumbPath` varchar(100) DEFAULT NULL,
  `isDeleted` tinyint(4) NOT NULL DEFAULT 0,
  `parentalAdvisory` tinyint(4) NOT NULL DEFAULT 0,
  `hits` int(11) NOT NULL DEFAULT 0,
  `currentTrack` int(11) DEFAULT NULL,
  `lastListened` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00' ON UPDATE current_timestamp(),
  PRIMARY KEY (`albumID`),
  FULLTEXT KEY `album_2` (`album`,`artist`)
) ENGINE=InnoDB AUTO_INCREMENT=474 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lyrics`
--

DROP TABLE IF EXISTS `lyrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lyrics` (
  `lyricsID` int(11) NOT NULL AUTO_INCREMENT,
  `trackID` int(11) DEFAULT NULL,
  `songTitle` varchar(255) DEFAULT NULL,
  `artist` varchar(255) DEFAULT NULL,
  `album` varchar(255) DEFAULT NULL,
  `lyricsText` text NOT NULL,
  `isHTML` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`lyricsID`),
  KEY `trackID` (`trackID`),
  CONSTRAINT `lyrics_ibfk_2` FOREIGN KEY (`trackID`) REFERENCES `tracks` (`trackID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2804 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `playlistItems`
--

DROP TABLE IF EXISTS `playlistItems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `playlistItems` (
  `playlistItemID` int(11) NOT NULL AUTO_INCREMENT,
  `playlistID` int(11) DEFAULT NULL,
  `trackID` int(11) DEFAULT NULL,
  PRIMARY KEY (`playlistItemID`),
  KEY `songID` (`trackID`),
  KEY `playlist` (`playlistID`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `playlists`
--

DROP TABLE IF EXISTS `playlists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `playlists` (
  `playlistID` int(3) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `serveruserID` int(2) DEFAULT NULL,
  `groupID` int(2) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  PRIMARY KEY (`playlistID`),
  KEY `playlist_idx` (`title`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `playlists_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `playlists_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL,
  CONSTRAINT `playlists_ibfk_3` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `playlists_ibfk_4` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tracks`
--

DROP TABLE IF EXISTS `tracks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tracks` (
  `trackID` int(11) NOT NULL AUTO_INCREMENT,
  `albumID` int(11) NOT NULL,
  `mbTrackID` varchar(36) DEFAULT NULL,
  `mbWorkID` varchar(36) DEFAULT NULL,
  `mbRecordingID` varchar(36) DEFAULT NULL,
  `trackLength` varchar(16) DEFAULT NULL,
  `trackNum` int(2) NOT NULL,
  `trackDate` date DEFAULT NULL,
  `title` varchar(255) NOT NULL DEFAULT 'No title',
  `aliasPath` varchar(255) DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `isBinned` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`trackID`),
  KEY `albumID` (`albumID`),
  CONSTRAINT `tracks_ibfk_1` FOREIGN KEY (`albumID`) REFERENCES `albums` (`albumID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5007 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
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
  `artist` varchar(100) DEFAULT NULL,
  `album` varchar(100) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  PRIMARY KEY (`wishID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `sharing`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

