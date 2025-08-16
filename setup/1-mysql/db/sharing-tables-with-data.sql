-- MySQL dump 10.19  Distrib 10.3.34-MariaDB, for debian-linux-gnueabihf (armv8l)
--
-- Host: localhost    Database: sharing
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
-- Current Database: `sharing`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `sharing` /*!40100 DEFAULT CHARACTER SET utf8mb4 */;

USE `sharing`;
--
-- Table structure for table `groupNames`
--

DROP TABLE IF EXISTS `groupNames`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `groupNames` (
  `groupID` int(3) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(2) NOT NULL,
  `groupName` varchar(50) NOT NULL,
  `isCustom` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`groupID`),
  KEY `serveruserID` (`serveruserID`),
  CONSTRAINT `groupNames_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE
) ENGINE=InnoDB  DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `groupNames` WRITE;
/*!40000 ALTER TABLE `groupNames` DISABLE KEYS */;
INSERT INTO `groupNames` VALUES (1,1,"The world",0),(2,1,"All Brainbox users",0),(3,1,"Nobody",0) ;
/*!40000 ALTER TABLE `groupNames` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `userGroups`
--

DROP TABLE IF EXISTS `userGroups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `userGroups` (
  `usergroupID` int(2) NOT NULL AUTO_INCREMENT,
  `serveruserID` int(2) NOT NULL,
  `groupID` int(2) NOT NULL,
  PRIMARY KEY (`usergroupID`),
  KEY `serveruserID` (`serveruserID`),
  KEY `groupID` (`groupID`),
  CONSTRAINT `userGroups_ibfk_1` FOREIGN KEY (`serveruserID`) REFERENCES `pwd`.`users` (`serveruserID`) ON DELETE CASCADE,
  CONSTRAINT `userGroups_ibfk_2` FOREIGN KEY (`groupID`) REFERENCES `groupNames` (`groupID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
/*!40101 SET character_set_client = @saved_cs_client */;


