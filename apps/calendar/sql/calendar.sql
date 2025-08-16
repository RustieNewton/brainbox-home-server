--
-- Current Database: `calendar`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `calendar` /*!40100 DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci */;

USE `calendar`;

--
-- Table structure for table `calendars`
--

DROP TABLE IF EXISTS `calendars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `calendars` (
  `calendarID` int(4) NOT NULL AUTO_INCREMENT,
  `isDeleted` tinyint(4) DEFAULT 0,
  `calendarName` varchar(25) NOT NULL,
  `serveruserID` int(11) DEFAULT NULL,
  `groupID` int(2) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') DEFAULT 'r-',
  PRIMARY KEY (`calendarID`),
  KEY `cal_name` (`calendarName`),
  KEY `serveruserID` (`serveruserID`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `eventID` int(5) NOT NULL AUTO_INCREMENT,
  `eventSyncID` varchar(255) DEFAULT NULL,
  `calendarID` int(11) DEFAULT NULL,
  `timeCreated` datetime NOT NULL DEFAULT current_timestamp(),
  `timeUpdated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `timeDeleted` datetime DEFAULT NULL,
  `allDay` tinyint(4) NOT NULL DEFAULT 0,
  `dtstart` datetime DEFAULT NULL,
  `dtend` datetime DEFAULT NULL,
  `rrule` varchar(100) DEFAULT NULL,
  `rdate` text DEFAULT NULL,
  `exdate` text DEFAULT NULL,
  `exrule` text DEFAULT NULL,
  `availability` tinyint(4) NOT NULL DEFAULT 0,
  `eventTimezone` text DEFAULT NULL,
  `duration` varchar(10) DEFAULT NULL,
  `eventEndTimezone` text DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `class` enum('PRIVATE','PUBLIC','CONFIDENTIAL') NOT NULL DEFAULT 'PRIVATE',
  `status` enum('TENTATIVE','CONFIRMED','CANCELLED') NOT NULL DEFAULT 'CONFIRMED',
  `description` text DEFAULT NULL,
  `eventLocation` text DEFAULT NULL,
  `organiser` varchar(100) DEFAULT NULL COMMENT 'email of the event creator',
  `guestsCanModify` tinyint(4) NOT NULL DEFAULT 0,
  `guestsCanInviteOthers` tinyint(4) NOT NULL DEFAULT 0,
  `guestsCanSeeGuests` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`eventID`),
  KEY `calendarID` (`calendarID`),
  CONSTRAINT `events_ibfk_12` FOREIGN KEY (`calendarID`) REFERENCES `calendars` (`calendarID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1652 DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `exdates`
--

DROP TABLE IF EXISTS `exdates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exdates` (
  `exdateID` int(11) NOT NULL AUTO_INCREMENT,
  `repeatID` int(11) DEFAULT NULL,
  `exdate` date NOT NULL,
  PRIMARY KEY (`exdateID`),
  KEY `repeatID` (`repeatID`),
  CONSTRAINT `exdates_ibfk_1` FOREIGN KEY (`repeatID`) REFERENCES `repeating` (`repeatID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `guests`
--

DROP TABLE IF EXISTS `guests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `guests` (
  `guestID` int(11) NOT NULL AUTO_INCREMENT,
  `eventID` int(11) NOT NULL,
  `personID` int(11) NOT NULL,
  `attendee_email` varchar(100) DEFAULT NULL,
  `attendee_relationship` tinyint(4) DEFAULT NULL COMMENT 'one of 4 int values',
  `attendee_type` tinyint(4) DEFAULT NULL COMMENT '0=none,1=required,2=optional',
  `attendee_status` tinyint(4) DEFAULT NULL COMMENT '0=none,1=accepted,2=declined,3=invited,4=tentative',
  PRIMARY KEY (`guestID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `reminders`
--

DROP TABLE IF EXISTS `reminders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reminders` (
  `reminderID` int(11) NOT NULL AUTO_INCREMENT,
  `eventID` int(11) NOT NULL,
  `minutes` tinyint(4) DEFAULT NULL COMMENT '-1=use default, else int minutes before event to remind',
  `method` tinyint(4) DEFAULT NULL COMMENT '0=default,1=system alert,2=email,3=sms',
  PRIMARY KEY (`reminderID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `repeating`
--

DROP TABLE IF EXISTS `repeating`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `repeating` (
  `repeatID` int(11) NOT NULL AUTO_INCREMENT,
  `eventID` int(5) NOT NULL,
  `freq` enum('DAILY','WEEKLY','MONTHLY','TERMLY','YEARLY') NOT NULL DEFAULT 'DAILY',
  `byday` varchar(150) DEFAULT NULL,
  `bymonth` varchar(30) DEFAULT NULL,
  `bymonthday` varchar(140) DEFAULT NULL,
  `interval` int(3) NOT NULL DEFAULT 1,
  `count` int(3) NOT NULL DEFAULT 2,
  `until` date DEFAULT NULL,
  PRIMARY KEY (`repeatID`),
  KEY `eventID` (`eventID`)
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
  `groupPermissions` enum('rw','r-') DEFAULT 'r-',
  PRIMARY KEY (`shareID`),
  KEY `groupID` (`groupID`),
  KEY `serveruserID` (`serveruserID`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `subscriptions`
--

DROP TABLE IF EXISTS `subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscriptions` (
  `subscriptionID` int(2) NOT NULL AUTO_INCREMENT,
  `url` varchar(200) DEFAULT NULL,
  `calendarName` varchar(50) DEFAULT NULL,
  `isDeleted` enum('true','false') NOT NULL DEFAULT 'false',
  `timeDeleted` datetime DEFAULT NULL,
  `serveruserID` int(2) DEFAULT NULL,
  `groupID` int(2) DEFAULT NULL,
  `groupPermissions` enum('r-','rw') NOT NULL DEFAULT 'r-',
  PRIMARY KEY (`subscriptionID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `calsubs_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `calsubs_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `pwd`.`groupNames` (`groupID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

