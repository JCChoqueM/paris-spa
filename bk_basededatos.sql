-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: tvp_estetica_spa
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `bono_consumos`
--

DROP TABLE IF EXISTS `bono_consumos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bono_consumos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `bono_id` bigint unsigned NOT NULL,
  `cita_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `fecha` date NOT NULL,
  `descripcion` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bono_consumos_bono_id_foreign` (`bono_id`),
  KEY `bono_consumos_cita_id_foreign` (`cita_id`),
  KEY `bono_consumos_user_id_foreign` (`user_id`),
  CONSTRAINT `bono_consumos_bono_id_foreign` FOREIGN KEY (`bono_id`) REFERENCES `bonos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bono_consumos_cita_id_foreign` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bono_consumos_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bono_consumos`
--

LOCK TABLES `bono_consumos` WRITE;
/*!40000 ALTER TABLE `bono_consumos` DISABLE KEYS */;
INSERT INTO `bono_consumos` VALUES (1,1,25,1,'2026-12-20','Consumo automático cita #25','2026-12-25 08:46:12','2026-12-25 08:46:12'),(2,2,26,1,'2026-12-21','Consumo automático cita #26','2026-12-25 08:46:12','2026-12-25 08:46:12'),(3,5,29,1,'2026-12-24','Consumo automático cita #29','2026-12-25 08:46:12','2026-12-25 08:46:12');
/*!40000 ALTER TABLE `bono_consumos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bonos`
--

DROP TABLE IF EXISTS `bonos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bonos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cliente_id` bigint unsigned NOT NULL,
  `plantilla_id` bigint unsigned DEFAULT NULL,
  `nombre` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sesiones_total` int NOT NULL,
  `sesiones_usadas` int NOT NULL DEFAULT '0',
  `fecha_compra` date NOT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `precio_pagado` decimal(10,2) NOT NULL,
  `estado` enum('activo','agotado','vencido','cancelado') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activo',
  `notas` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bonos_codigo_unique` (`codigo`),
  KEY `bonos_cliente_id_foreign` (`cliente_id`),
  KEY `bonos_plantilla_id_foreign` (`plantilla_id`),
  CONSTRAINT `bonos_cliente_id_foreign` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bonos_plantilla_id_foreign` FOREIGN KEY (`plantilla_id`) REFERENCES `bonos_plantillas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bonos`
--

LOCK TABLES `bonos` WRITE;
/*!40000 ALTER TABLE `bonos` DISABLE KEYS */;
INSERT INTO `bonos` VALUES (1,'BNO-U7V3WC',9,1,'Pack Facial 5 sesiones',5,2,'2026-12-07','2027-06-05',950.00,'activo',NULL,'2026-12-07 06:00:00','2026-12-07 06:00:00'),(2,'BNO-DEPD2V',15,2,'Pack Antiedad 3 sesiones',3,0,'2026-11-26','2027-03-26',1100.00,'activo',NULL,'2026-11-26 06:00:00','2026-11-26 06:00:00'),(3,'BNO-AFPCHU',12,3,'Pack Masajes 10 sesiones',10,0,'2026-12-01','2027-12-01',2100.00,'activo',NULL,'2026-12-01 06:00:00','2026-12-01 06:00:00'),(4,'BNO-CEOAPQ',23,4,'Pack Masaje Piedras 4 sesiones',4,0,'2026-12-09','2027-06-07',1380.00,'activo',NULL,'2026-12-09 06:00:00','2026-12-09 06:00:00'),(5,'BNO-87LJDA',19,5,'Pack Depilación 8 sesiones',8,0,'2026-11-20','2027-07-18',1350.00,'activo',NULL,'2026-11-20 06:00:00','2026-11-20 06:00:00'),(6,'BNO-UDDGJ3',13,6,'Pack Manicura 6 sesiones',6,0,'2026-12-15','2027-06-13',650.00,'activo',NULL,'2026-12-15 06:00:00','2026-12-15 06:00:00'),(7,'BNO-GTRKJJ',24,7,'Pack Pedicura 5 sesiones',5,0,'2026-11-20','2027-05-19',680.00,'activo',NULL,'2026-11-20 06:00:00','2026-11-20 06:00:00'),(8,'BNO-ODTTEJ',5,8,'Pack Capilar 4 sesiones',4,0,'2026-12-21','2027-05-20',860.00,'activo',NULL,'2026-12-21 06:00:00','2026-12-21 06:00:00'),(9,'BNO-VEP4J6',25,9,'Pack Keratina 3 sesiones',3,0,'2026-11-22','2027-05-21',1200.00,'activo',NULL,'2026-11-22 06:00:00','2026-11-22 06:00:00'),(10,'BNO-XI7SMS',6,10,'Pack Pestañas 3 sesiones',3,1,'2026-11-27','2027-03-27',540.00,'activo',NULL,'2026-11-27 06:00:00','2026-11-27 06:00:00'),(11,'BNO-9DYGTU',16,11,'Pack Corporales 6 sesiones',6,0,'2026-11-24','2027-07-22',2050.00,'activo',NULL,'2026-11-24 06:00:00','2026-11-24 06:00:00'),(12,'BNO-9AXDFF',7,12,'Pack VIP completo (5 rituales)',5,2,'2026-12-20','2027-12-20',3500.00,'activo',NULL,'2026-12-20 06:00:00','2026-12-20 06:00:00'),(13,'BNO-5RLTQY',17,1,'Pack Facial 5 sesiones',5,5,'2026-11-05','2027-05-04',950.00,'agotado',NULL,'2026-11-05 06:00:00','2026-11-05 06:00:00'),(14,'BNO-PUSIM5',8,2,'Pack Antiedad 3 sesiones',3,3,'2026-11-06','2027-03-06',1100.00,'agotado',NULL,'2026-11-06 06:00:00','2026-11-06 06:00:00'),(15,'BNO-N3JGWQ',18,3,'Pack Masajes 10 sesiones',10,10,'2026-11-11','2027-11-11',2100.00,'agotado',NULL,'2026-11-11 06:00:00','2026-11-11 06:00:00'),(16,'BNO-EHQS7A',20,4,'Pack Masaje Piedras 4 sesiones',4,1,'2026-06-17','2026-12-14',1380.00,'vencido',NULL,'2026-06-17 06:00:00','2026-06-17 06:00:00'),(17,'BNO-KGZ8WD',3,5,'Pack Depilación 8 sesiones',8,5,'2026-04-04','2026-11-30',1350.00,'vencido',NULL,'2026-04-04 06:00:00','2026-04-04 06:00:00'),(18,'BNO-D3O7ZG',10,6,'Pack Manicura 6 sesiones',6,1,'2026-11-25','2027-05-24',650.00,'cancelado',NULL,'2026-11-25 06:00:00','2026-11-25 06:00:00');
/*!40000 ALTER TABLE `bonos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bonos_plantillas`
--

DROP TABLE IF EXISTS `bonos_plantillas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bonos_plantillas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `precio` decimal(10,2) NOT NULL DEFAULT '0.00',
  `sesiones_total` int NOT NULL DEFAULT '1',
  `validez_dias` int NOT NULL DEFAULT '180',
  `tratamiento_id` bigint unsigned DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bonos_plantillas_tratamiento_id_foreign` (`tratamiento_id`),
  CONSTRAINT `bonos_plantillas_tratamiento_id_foreign` FOREIGN KEY (`tratamiento_id`) REFERENCES `tratamientos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bonos_plantillas`
--

LOCK TABLES `bonos_plantillas` WRITE;
/*!40000 ALTER TABLE `bonos_plantillas` DISABLE KEYS */;
INSERT INTO `bonos_plantillas` VALUES (1,'Pack Facial 5 sesiones','Pack Facial 5 sesiones',950.00,5,180,1,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(2,'Pack Antiedad 3 sesiones','Pack Antiedad 3 sesiones',1100.00,3,120,3,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(3,'Pack Masajes 10 sesiones','Pack Masajes 10 sesiones',2100.00,10,365,8,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(4,'Pack Masaje Piedras 4 sesiones','Pack Masaje Piedras 4 sesiones',1380.00,4,180,10,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(5,'Pack Depilación 8 sesiones','Pack Depilación 8 sesiones',1350.00,8,240,11,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(6,'Pack Manicura 6 sesiones','Pack Manicura 6 sesiones',650.00,6,180,13,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(7,'Pack Pedicura 5 sesiones','Pack Pedicura 5 sesiones',680.00,5,180,15,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(8,'Pack Capilar 4 sesiones','Pack Capilar 4 sesiones',860.00,4,150,16,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(9,'Pack Keratina 3 sesiones','Pack Keratina 3 sesiones',1200.00,3,180,17,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(10,'Pack Pestañas 3 sesiones','Pack Pestañas 3 sesiones',540.00,3,120,19,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(11,'Pack Corporales 6 sesiones','Pack Corporales 6 sesiones',2050.00,6,240,6,1,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(12,'Pack VIP completo (5 rituales)','Pack VIP completo (5 rituales)',3500.00,5,365,20,1,'2026-12-25 08:46:12','2026-12-25 08:46:12');
/*!40000 ALTER TABLE `bonos_plantillas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cabinas`
--

DROP TABLE IF EXISTS `cabinas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cabinas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#d4a5c0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cabinas`
--

LOCK TABLES `cabinas` WRITE;
/*!40000 ALTER TABLE `cabinas` DISABLE KEYS */;
INSERT INTO `cabinas` VALUES (1,'Cabina Rosa','Cabina principal de tratamientos faciales','#d4a5c0',1,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(2,'Cabina Lavanda','Cabina de masajes relajantes','#9b87a8',1,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(3,'Cabina Dorada','Cabina premium con todos los servicios','#c9a86a',1,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(4,'Cabina Jade','Cabina de tratamientos corporales','#7fb685',1,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(5,'Cabina Coral','Cabina de depilación','#e9a86a',1,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(6,'Cabina Perla','Cabina de manicura y pedicura','#c8b8c4',1,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(7,'Cabina Aqua','Cabina de hidroterapia','#7aa9c7',1,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(8,'Cabina Esmeralda','Cabina de aromaterapia','#5fa06b',1,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(9,'Cabina Marfil','Cabina de tratamiento capilar','#e8d9c4',1,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(10,'Cabina Rubí','Suite VIP parejas','#b04848',1,'2026-12-25 08:46:07','2026-12-25 08:46:07');
/*!40000 ALTER TABLE `cabinas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categorias_productos`
--

DROP TABLE IF EXISTS `categorias_productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categorias_productos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias_productos`
--

LOCK TABLES `categorias_productos` WRITE;
/*!40000 ALTER TABLE `categorias_productos` DISABLE KEYS */;
INSERT INTO `categorias_productos` VALUES (1,'Cremas',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(2,'Serums',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(3,'Mascarillas',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(4,'Aceites',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(5,'Shampoo',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(6,'Esmaltes',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(7,'Maquillaje',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(8,'Aromaterapia',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(9,'Accesorios',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(10,'Otros',1,'2026-12-25 08:46:11','2026-12-25 08:46:11');
/*!40000 ALTER TABLE `categorias_productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categorias_tratamientos`
--

DROP TABLE IF EXISTS `categorias_tratamientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categorias_tratamientos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#d4a5c0',
  `icono` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'flower2',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias_tratamientos`
--

LOCK TABLES `categorias_tratamientos` WRITE;
/*!40000 ALTER TABLE `categorias_tratamientos` DISABLE KEYS */;
INSERT INTO `categorias_tratamientos` VALUES (1,'Faciales',NULL,'#d4a5c0','flower2',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(2,'Corporales',NULL,'#c9a86a','gem',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(3,'Masajes',NULL,'#9b87a8','hand-thumbs-up',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(4,'Depilación',NULL,'#e9a86a','scissors',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(5,'Manicura',NULL,'#7fb685','hand-index-thumb',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(6,'Pedicura',NULL,'#7aa9c7','water',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(7,'Capilar',NULL,'#b89058','palette',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(8,'Maquillaje',NULL,'#b04848','palette2',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(9,'Pestañas y cejas',NULL,'#5d3f5e','eye',1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(10,'Spa premium',NULL,'#c9a86a','stars',1,'2026-12-25 08:46:11','2026-12-25 08:46:11');
/*!40000 ALTER TABLE `categorias_tratamientos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cita_servicios`
--

DROP TABLE IF EXISTS `cita_servicios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cita_servicios` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cita_id` bigint unsigned NOT NULL,
  `tratamiento_id` bigint unsigned DEFAULT NULL,
  `descripcion` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `duracion_min` int NOT NULL DEFAULT '30',
  `precio` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cita_servicios_cita_id_foreign` (`cita_id`),
  KEY `cita_servicios_tratamiento_id_foreign` (`tratamiento_id`),
  CONSTRAINT `cita_servicios_cita_id_foreign` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cita_servicios_tratamiento_id_foreign` FOREIGN KEY (`tratamiento_id`) REFERENCES `tratamientos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cita_servicios`
--

LOCK TABLES `cita_servicios` WRITE;
/*!40000 ALTER TABLE `cita_servicios` DISABLE KEYS */;
INSERT INTO `cita_servicios` VALUES (1,1,8,'Masaje relajante 60 min',60,240.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(2,2,10,'Masaje con piedras calientes',90,390.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(3,3,8,'Masaje relajante 60 min',60,240.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(4,4,3,'Antiedad con colágeno',90,420.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(5,5,3,'Antiedad con colágeno',90,420.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(6,6,10,'Masaje con piedras calientes',90,390.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(7,7,6,'Envoltura de algas marinas',90,380.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(8,8,9,'Masaje descontracturante',75,320.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(9,9,12,'Depilación zona bikini completa',40,150.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(10,10,11,'Depilación piernas completas',45,190.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(11,11,8,'Masaje relajante 60 min',60,240.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(12,12,3,'Antiedad con colágeno',90,420.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(13,13,16,'Tratamiento capilar nutritivo',60,240.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(14,14,13,'Manicura semipermanente',50,120.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(15,15,9,'Masaje descontracturante',75,320.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(16,16,13,'Manicura semipermanente',50,120.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(17,17,16,'Tratamiento capilar nutritivo',60,240.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(18,18,11,'Depilación piernas completas',45,190.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(19,19,3,'Antiedad con colágeno',90,420.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(20,20,3,'Antiedad con colágeno',90,420.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(21,21,6,'Envoltura de algas marinas',90,380.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(22,22,7,'Drenaje linfático corporal',60,300.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(23,23,19,'Lifting de pestañas',60,200.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(24,24,15,'Pedicura SPA',60,150.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(25,25,16,'Tratamiento capilar nutritivo',60,240.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(26,26,19,'Lifting de pestañas',60,200.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(27,27,9,'Masaje descontracturante',75,320.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(28,28,16,'Tratamiento capilar nutritivo',60,240.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(29,29,3,'Antiedad con colágeno',90,420.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(30,30,4,'Peeling facial revitalizante',60,310.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(31,31,9,'Masaje descontracturante',75,320.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(32,32,17,'Hidratación con keratina',90,450.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(33,33,5,'Exfoliación corporal completa',60,260.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(34,34,8,'Masaje relajante 60 min',60,240.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(35,35,3,'Antiedad con colágeno',90,420.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(36,36,2,'Hidratación facial premium',75,290.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(37,37,17,'Hidratación con keratina',90,450.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(38,38,17,'Hidratación con keratina',90,450.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(39,39,9,'Masaje descontracturante',75,320.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(40,40,13,'Manicura semipermanente',50,120.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(41,41,7,'Drenaje linfático corporal',60,300.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(42,42,12,'Depilación zona bikini completa',40,150.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(43,43,3,'Antiedad con colágeno',90,420.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(44,44,7,'Drenaje linfático corporal',60,300.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(45,45,8,'Masaje relajante 60 min',60,240.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(46,46,18,'Maquillaje social',45,250.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(47,47,15,'Pedicura SPA',60,150.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(48,48,15,'Pedicura SPA',60,150.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(49,49,13,'Manicura semipermanente',50,120.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(50,50,19,'Lifting de pestañas',60,200.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(51,51,4,'Peeling facial revitalizante',60,310.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(52,52,17,'Hidratación con keratina',90,450.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(53,53,10,'Masaje con piedras calientes',90,390.00,'2026-12-25 08:46:12','2026-12-25 08:46:12'),(54,54,8,'Masaje relajante 60 min',60,240.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(55,55,19,'Lifting de pestañas',60,200.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(56,56,10,'Masaje con piedras calientes',90,390.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(57,57,18,'Maquillaje social',45,250.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(58,58,17,'Hidratación con keratina',90,450.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(59,59,20,'Ritual de bienvenida (3 servicios)',150,780.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(60,60,19,'Lifting de pestañas',60,200.00,'2026-12-25 08:46:13','2026-12-25 08:46:13');
/*!40000 ALTER TABLE `cita_servicios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `citas`
--

DROP TABLE IF EXISTS `citas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `citas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `cliente_id` bigint unsigned NOT NULL,
  `profesional_id` bigint unsigned DEFAULT NULL,
  `cabina_id` bigint unsigned DEFAULT NULL,
  `bono_id` bigint unsigned DEFAULT NULL,
  `fecha` date NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `estado` enum('pendiente','confirmada','realizada','cancelada','no_show') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `notas` text COLLATE utf8mb4_unicode_ci,
  `creado_por` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `citas_cliente_id_foreign` (`cliente_id`),
  KEY `citas_creado_por_foreign` (`creado_por`),
  KEY `citas_fecha_hora_inicio_index` (`fecha`,`hora_inicio`),
  KEY `citas_profesional_id_fecha_index` (`profesional_id`,`fecha`),
  KEY `citas_cabina_id_fecha_index` (`cabina_id`,`fecha`),
  KEY `citas_bono_id_foreign` (`bono_id`),
  CONSTRAINT `citas_bono_id_foreign` FOREIGN KEY (`bono_id`) REFERENCES `bonos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `citas_cabina_id_foreign` FOREIGN KEY (`cabina_id`) REFERENCES `cabinas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `citas_cliente_id_foreign` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `citas_creado_por_foreign` FOREIGN KEY (`creado_por`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `citas_profesional_id_foreign` FOREIGN KEY (`profesional_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `citas`
--

LOCK TABLES `citas` WRITE;
/*!40000 ALTER TABLE `citas` DISABLE KEYS */;
INSERT INTO `citas` VALUES (1,23,3,1,NULL,'2026-11-20','09:00:00','10:00:00','realizada',240.00,NULL,1,'2026-11-20 14:30:00','2026-11-20 14:30:00'),(2,20,5,2,NULL,'2026-11-22','09:30:00','11:00:00','realizada',390.00,NULL,1,'2026-11-22 14:30:00','2026-11-22 14:30:00'),(3,9,6,3,NULL,'2026-11-24','10:00:00','11:00:00','realizada',240.00,NULL,1,'2026-11-24 14:30:00','2026-11-24 14:30:00'),(4,14,7,4,NULL,'2026-11-25','10:30:00','12:00:00','realizada',420.00,NULL,1,'2026-11-25 14:30:00','2026-11-25 14:30:00'),(5,20,8,5,NULL,'2026-11-27','11:00:00','12:30:00','realizada',420.00,NULL,1,'2026-11-27 14:30:00','2026-11-27 14:30:00'),(6,15,9,6,NULL,'2026-11-28','11:30:00','13:00:00','realizada',390.00,NULL,1,'2026-11-28 14:30:00','2026-11-28 14:30:00'),(7,6,10,7,NULL,'2026-11-30','14:00:00','15:30:00','realizada',380.00,NULL,1,'2026-11-30 14:30:00','2026-11-30 14:30:00'),(8,4,11,8,NULL,'2026-12-01','15:00:00','16:15:00','realizada',320.00,NULL,1,'2026-12-01 14:30:00','2026-12-01 14:30:00'),(9,2,3,9,NULL,'2026-12-03','16:00:00','16:40:00','realizada',150.00,NULL,1,'2026-12-03 14:30:00','2026-12-03 14:30:00'),(10,8,5,10,NULL,'2026-12-04','17:00:00','17:45:00','realizada',190.00,NULL,1,'2026-12-04 14:30:00','2026-12-04 14:30:00'),(11,12,6,1,NULL,'2026-12-05','18:00:00','19:00:00','realizada',240.00,NULL,1,'2026-12-05 14:30:00','2026-12-05 14:30:00'),(12,13,7,2,NULL,'2026-12-06','18:30:00','20:00:00','realizada',420.00,NULL,1,'2026-12-06 14:30:00','2026-12-06 14:30:00'),(13,12,8,3,NULL,'2026-12-07','09:00:00','10:00:00','realizada',240.00,NULL,1,'2026-12-07 14:30:00','2026-12-07 14:30:00'),(14,3,9,4,NULL,'2026-12-09','09:30:00','10:20:00','realizada',120.00,NULL,1,'2026-12-09 14:30:00','2026-12-09 14:30:00'),(15,17,10,5,NULL,'2026-12-10','10:00:00','11:15:00','realizada',320.00,NULL,1,'2026-12-10 14:30:00','2026-12-10 14:30:00'),(16,4,11,6,NULL,'2026-12-11','10:30:00','11:20:00','realizada',120.00,NULL,1,'2026-12-11 14:30:00','2026-12-11 14:30:00'),(17,24,3,7,NULL,'2026-12-12','11:00:00','12:00:00','realizada',240.00,NULL,1,'2026-12-12 14:30:00','2026-12-12 14:30:00'),(18,9,5,8,NULL,'2026-12-13','11:30:00','12:15:00','realizada',190.00,NULL,1,'2026-12-13 14:30:00','2026-12-13 14:30:00'),(19,21,6,9,NULL,'2026-12-14','14:00:00','15:30:00','realizada',420.00,NULL,1,'2026-12-14 14:30:00','2026-12-14 14:30:00'),(20,23,7,10,NULL,'2026-12-15','15:00:00','16:30:00','realizada',420.00,NULL,1,'2026-12-15 14:30:00','2026-12-15 14:30:00'),(21,16,8,1,NULL,'2026-12-16','16:00:00','17:30:00','realizada',380.00,NULL,1,'2026-12-16 14:30:00','2026-12-16 14:30:00'),(22,3,9,2,NULL,'2026-12-17','17:00:00','18:00:00','realizada',300.00,NULL,1,'2026-12-17 14:30:00','2026-12-17 14:30:00'),(23,15,10,3,NULL,'2026-12-18','18:00:00','19:00:00','realizada',200.00,NULL,1,'2026-12-18 14:30:00','2026-12-18 14:30:00'),(24,22,11,4,NULL,'2026-12-19','18:30:00','19:30:00','realizada',150.00,NULL,1,'2026-12-19 14:30:00','2026-12-19 14:30:00'),(25,9,3,5,1,'2026-12-20','09:00:00','10:00:00','realizada',240.00,'Sesión vinculada al bono BNO-U7V3WC',1,'2026-12-20 14:30:00','2026-12-20 14:30:00'),(26,15,5,6,2,'2026-12-21','09:30:00','10:30:00','realizada',200.00,'Sesión vinculada al bono BNO-DEPD2V',1,'2026-12-21 14:30:00','2026-12-21 14:30:00'),(27,17,6,7,NULL,'2026-12-22','10:00:00','11:15:00','realizada',320.00,NULL,1,'2026-12-22 14:30:00','2026-12-22 14:30:00'),(28,6,7,8,NULL,'2026-12-23','10:30:00','11:30:00','realizada',240.00,NULL,1,'2026-12-23 14:30:00','2026-12-23 14:30:00'),(29,19,8,9,5,'2026-12-24','11:00:00','12:30:00','realizada',420.00,'Sesión vinculada al bono BNO-87LJDA',1,'2026-12-24 14:30:00','2026-12-24 14:30:00'),(30,16,9,10,NULL,'2026-12-24','11:30:00','12:30:00','realizada',310.00,NULL,1,'2026-12-24 14:30:00','2026-12-24 14:30:00'),(31,3,10,1,NULL,'2026-12-11','14:00:00','15:15:00','cancelada',320.00,NULL,1,'2026-12-11 14:30:00','2026-12-11 14:30:00'),(32,18,11,2,NULL,'2026-12-16','15:00:00','16:30:00','cancelada',450.00,NULL,1,'2026-12-16 14:30:00','2026-12-16 14:30:00'),(33,8,3,3,NULL,'2026-12-21','16:00:00','17:00:00','cancelada',260.00,NULL,1,'2026-12-21 14:30:00','2026-12-21 14:30:00'),(34,2,5,4,NULL,'2026-12-23','17:00:00','18:00:00','cancelada',240.00,NULL,1,'2026-12-23 14:30:00','2026-12-23 14:30:00'),(35,15,6,5,NULL,'2026-12-13','18:00:00','19:30:00','no_show',420.00,NULL,1,'2026-12-13 14:30:00','2026-12-13 14:30:00'),(36,3,7,6,NULL,'2026-12-19','18:30:00','19:45:00','no_show',290.00,NULL,1,'2026-12-19 14:30:00','2026-12-19 14:30:00'),(37,13,8,7,NULL,'2026-12-24','09:00:00','10:30:00','no_show',450.00,NULL,1,'2026-12-24 14:30:00','2026-12-24 14:30:00'),(38,15,9,8,NULL,'2026-12-25','09:30:00','11:00:00','realizada',450.00,NULL,1,'2026-12-25 14:30:00','2026-12-25 14:30:00'),(39,12,10,9,3,'2026-12-25','10:00:00','11:15:00','confirmada',320.00,'Sesión vinculada al bono BNO-AFPCHU',1,'2026-12-25 14:30:00','2026-12-25 14:30:00'),(40,23,11,10,4,'2026-12-25','10:30:00','11:20:00','confirmada',120.00,'Sesión vinculada al bono BNO-CEOAPQ',1,'2026-12-25 14:30:00','2026-12-25 14:30:00'),(41,16,3,1,NULL,'2026-12-25','11:00:00','12:00:00','pendiente',300.00,NULL,1,'2026-12-25 14:30:00','2026-12-25 14:30:00'),(42,20,5,2,NULL,'2026-12-25','11:30:00','12:10:00','pendiente',150.00,NULL,1,'2026-12-25 14:30:00','2026-12-25 14:30:00'),(43,6,6,3,NULL,'2026-12-26','14:00:00','15:30:00','confirmada',420.00,NULL,1,'2026-12-26 14:30:00','2026-12-26 14:30:00'),(44,5,7,4,8,'2026-12-26','15:00:00','16:00:00','confirmada',300.00,'Sesión vinculada al bono BNO-ODTTEJ',1,'2026-12-26 14:30:00','2026-12-26 14:30:00'),(45,13,8,5,NULL,'2026-12-26','16:00:00','17:00:00','pendiente',240.00,NULL,1,'2026-12-26 14:30:00','2026-12-26 14:30:00'),(46,1,9,6,NULL,'2026-12-27','17:00:00','17:45:00','confirmada',250.00,NULL,1,'2026-12-27 14:30:00','2026-12-27 14:30:00'),(47,19,10,7,NULL,'2026-12-27','18:00:00','19:00:00','pendiente',150.00,NULL,1,'2026-12-27 14:30:00','2026-12-27 14:30:00'),(48,24,11,8,NULL,'2026-12-28','18:30:00','19:30:00','confirmada',150.00,NULL,1,'2026-12-28 14:30:00','2026-12-28 14:30:00'),(49,13,3,9,NULL,'2026-12-28','09:00:00','09:50:00','pendiente',120.00,NULL,1,'2026-12-28 14:30:00','2026-12-28 14:30:00'),(50,19,5,10,NULL,'2026-12-29','09:30:00','10:30:00','pendiente',200.00,NULL,1,'2026-12-29 14:30:00','2026-12-29 14:30:00'),(51,12,6,1,NULL,'2026-12-30','10:00:00','11:00:00','pendiente',310.00,NULL,1,'2026-12-30 14:30:00','2026-12-30 14:30:00'),(52,19,7,2,NULL,'2026-12-31','10:30:00','12:00:00','confirmada',450.00,NULL,1,'2026-12-31 14:30:00','2026-12-31 14:30:00'),(53,6,8,3,NULL,'2027-01-01','11:00:00','12:30:00','pendiente',390.00,NULL,1,'2027-01-01 14:30:00','2027-01-01 14:30:00'),(54,25,9,4,NULL,'2027-01-03','11:30:00','12:30:00','pendiente',240.00,NULL,1,'2027-01-03 14:30:00','2027-01-03 14:30:00'),(55,15,10,5,NULL,'2027-01-04','14:00:00','15:00:00','pendiente',200.00,NULL,1,'2027-01-04 14:30:00','2027-01-04 14:30:00'),(56,15,11,6,NULL,'2027-01-06','15:00:00','16:30:00','pendiente',390.00,NULL,1,'2027-01-06 14:30:00','2027-01-06 14:30:00'),(57,1,3,7,NULL,'2027-01-08','16:00:00','16:45:00','pendiente',250.00,NULL,1,'2027-01-08 14:30:00','2027-01-08 14:30:00'),(58,16,5,8,NULL,'2027-01-10','17:00:00','18:30:00','pendiente',450.00,NULL,1,'2027-01-10 14:30:00','2027-01-10 14:30:00'),(59,9,6,9,NULL,'2027-01-12','18:00:00','20:30:00','pendiente',780.00,NULL,1,'2027-01-12 14:30:00','2027-01-12 14:30:00'),(60,21,7,10,NULL,'2027-01-15','18:30:00','19:30:00','pendiente',200.00,NULL,1,'2027-01-15 14:30:00','2027-01-15 14:30:00');
/*!40000 ALTER TABLE `citas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clientes`
--

DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clientes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `genero` enum('F','M','O') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ciudad` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `documento` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alergias` text COLLATE utf8mb4_unicode_ci,
  `notas` text COLLATE utf8mb4_unicode_ci,
  `como_nos_conocio` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `acepta_marketing` tinyint(1) NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `clientes_nombre_apellido_index` (`nombre`,`apellido`),
  KEY `clientes_telefono_index` (`telefono`),
  KEY `clientes_email_index` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes`
--

LOCK TABLES `clientes` WRITE;
/*!40000 ALTER TABLE `clientes` DISABLE KEYS */;
INSERT INTO `clientes` VALUES (1,'Ana','Mamani Quispe','ana.mamani@gmail.com','+591 7711-2233','1990-04-15','F','Av. 6 de Agosto #2140, Sopocachi','La Paz','7845123 LP',NULL,NULL,NULL,0,1,'2026-12-22 00:43:00','2026-12-22 00:43:00'),(2,'Beatriz','Roca Justiniano','beatriz.roca@gmail.com','+591 7622-3344','1988-11-22','F','Calle 3 Este #45, Equipetrol','Santa Cruz de la Sierra','6234891 SC',NULL,NULL,NULL,1,1,'2026-12-22 23:02:00','2026-12-22 23:02:00'),(3,'Carmen','Flores Torrico','carmen.flores@gmail.com','+591 7533-4455','1995-07-08','F','Av. América #890, Queru Queru','Cochabamba','5432198 CB',NULL,NULL,NULL,1,1,'2026-12-22 23:17:00','2026-12-22 23:17:00'),(4,'Diana','Saucedo Aguilera','diana.saucedo@gmail.com','+591 7844-5566','1992-02-19','F','Barrio Las Palmas, Calle 5 #112','Santa Cruz de la Sierra','8123456 SC',NULL,NULL,NULL,1,1,'2026-12-24 19:18:00','2026-12-24 19:18:00'),(5,'Elena','Vargas Mendoza','elena.vargas@gmail.com','+591 7155-6677','1985-09-30','F','Calle 21 de Calacoto #780','La Paz','4987654 LP',NULL,NULL,NULL,0,1,'2026-12-22 18:47:00','2026-12-22 18:47:00'),(6,'Fátima','Choque Condori','fatima.choque@gmail.com','+591 7266-7788','1998-01-12','F','Av. Busch #1540, Miraflores','La Paz','9012345 LP',NULL,NULL,NULL,0,1,'2026-11-30 21:14:00','2026-11-30 21:14:00'),(7,'Gabriela','Añez Banegas','gabriela.anez@gmail.com','+591 7377-8899','1991-06-04','F','Av. Alemana 4to Anillo #310','Santa Cruz de la Sierra','6789123 SC',NULL,NULL,NULL,0,1,'2026-12-04 21:59:00','2026-12-04 21:59:00'),(8,'Helena','Paz Ribera','helena.paz@gmail.com','+591 7488-9900','1987-12-18','F','Condominio Las Brisas, Urubó','Santa Cruz de la Sierra','5891234 SC',NULL,NULL,NULL,1,1,'2026-12-17 23:31:00','2026-12-17 23:31:00'),(9,'Isabel','Zeballos Claros','isabel.zeballos@gmail.com','+591 6599-0011','1993-08-25','F','Calle Potosí #640, Recoleta','Cochabamba','5123789 CB',NULL,NULL,NULL,1,1,'2026-12-04 16:54:00','2026-12-04 16:54:00'),(10,'Carlos','Méndez Solano','carlos.mendez@gmail.com','+591 7600-1122','1989-05-17','M','Av. San Martín #560, Equipetrol','Santa Cruz de la Sierra','4567812 SC',NULL,NULL,NULL,0,1,'2026-12-04 00:05:00','2026-12-04 00:05:00'),(11,'Mariana','Guzmán Arteaga','mariana.guzman@gmail.com','+591 7712-4455','1994-03-11','F','Av. Melchor Pérez #315','Cochabamba','7234561 CB',NULL,NULL,NULL,1,1,'2026-12-05 19:46:00','2026-12-05 19:46:00'),(12,'Natalia','Salvatierra Pinto','natalia.salvatierra@gmail.com','+591 6823-5566','1996-10-02','F','Av. Banzer 3er Anillo Interno #205','Santa Cruz de la Sierra','8345672 SC',NULL,NULL,NULL,0,1,'2026-12-14 23:45:00','2026-12-14 23:45:00'),(13,'Paola','Quispe Huanca','paola.quispe@gmail.com','+591 7134-6677','1990-07-29','F','Av. Hernando Siles #1120, Obrajes','La Paz','6456783 LP',NULL,NULL,NULL,1,1,'2026-12-14 21:57:00','2026-12-14 21:57:00'),(14,'Raquel','Ardaya Cuéllar','raquel.ardaya@gmail.com','+591 7945-7788','1986-01-23','F','Calle Libertad #480, Centro','Santa Cruz de la Sierra','5567894 SC',NULL,NULL,NULL,0,1,'2026-11-12 22:57:00','2026-11-12 22:57:00'),(15,'Silvia','Orellana Veizaga','silvia.orellana@gmail.com','+591 6656-8899','1997-05-14','F','Av. Heroínas #720','Cochabamba','6678905 CB',NULL,NULL,NULL,1,1,'2026-11-15 20:12:00','2026-11-15 20:12:00'),(16,'Tatiana','Limachi Apaza','tatiana.limachi@gmail.com','+591 7267-9900','1992-11-08','F','Zona Sur, Los Pinos #54','La Paz','7789016 LP',NULL,NULL,NULL,1,1,'2026-11-21 15:28:00','2026-11-21 15:28:00'),(17,'Ursula','Vaca Diez','ursula.vaca@gmail.com','+591 7378-0011','1989-08-19','F','Av. Roca y Coronado #900','Santa Cruz de la Sierra','4890127 SC',NULL,NULL,NULL,0,1,'2026-11-04 21:48:00','2026-11-04 21:48:00'),(18,'Verónica','Montaño Camacho','veronica.montano@gmail.com','+591 7489-1122','1993-04-27','F','Av. Salamanca #410','Cochabamba','5901238 CB',NULL,NULL,NULL,1,1,'2026-11-24 20:04:00','2026-11-24 20:04:00'),(19,'Ximena','Peñaranda Ortiz','ximena.penaranda@gmail.com','+591 6990-2233','1991-09-05','F','Av. Ecuador #2280, Sopocachi','La Paz','7012349 LP',NULL,NULL,NULL,1,1,'2026-11-01 22:13:00','2026-11-01 22:13:00'),(20,'Yolanda','Terrazas Siles','yolanda.terrazas@gmail.com','+591 7501-3344','1984-12-31','F','Barrio Urbarí, Calle Paitití #77','Santa Cruz de la Sierra','4123450 SC',NULL,NULL,NULL,0,1,'2026-11-10 00:32:00','2026-11-10 00:32:00'),(21,'Alejandro','Rivero Landívar','alejandro.rivero@gmail.com','+591 7612-4455','1988-06-15','M','Equipetrol, Av. La Salle #340','Santa Cruz de la Sierra','6234569 SC',NULL,NULL,NULL,1,1,'2026-11-07 16:13:00','2026-11-07 16:13:00'),(22,'Diego','Callejas Paredes','diego.callejas@gmail.com','+591 7723-5566','1995-02-09','M','Av. Arce #2650, San Jorge','La Paz','7345670 LP',NULL,NULL,NULL,1,1,'2026-11-02 18:31:00','2026-11-02 18:31:00'),(23,'Fernanda','Lozada Velasco','fernanda.lozada@gmail.com','+591 6834-6677','1999-03-21','F','Calle Jordán #512','Cochabamba','8456781 CB',NULL,NULL,NULL,1,1,'2026-11-07 22:11:00','2026-11-07 22:11:00'),(24,'Jimena','Soria Galvarro','jimena.soria@gmail.com','+591 7145-7788','1990-10-16','F','Av. Santos Dumont #1040','Santa Cruz de la Sierra','5567892 SC',NULL,NULL,NULL,0,1,'2026-11-01 16:36:00','2026-11-01 16:36:00'),(25,'Rodrigo','Antezana Mercado','rodrigo.antezana@gmail.com','+591 7256-8899','1987-07-03','M','Av. Circunvalación #180','Cochabamba','4678903 CB',NULL,NULL,NULL,1,1,'2026-11-23 16:09:00','2026-11-23 16:09:00');
/*!40000 ALTER TABLE `clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `configuracion_empresa`
--

DROP TABLE IF EXISTS `configuracion_empresa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `configuracion_empresa` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre_empresa` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TPV Estética y SPA',
  `razon_social` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nit_rfc` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sitio_web` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ciudad` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pais` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Bolivia',
  `logo` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `simbolo_moneda` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Bs',
  `codigo_moneda` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BOB',
  `formato_moneda` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'symbol_amount',
  `impuesto_porcentaje` decimal(5,2) NOT NULL DEFAULT '13.00',
  `nombre_impuesto` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'IVA',
  `impuesto_incluido` tinyint(1) NOT NULL DEFAULT '1',
  `zona_horaria` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'America/La_Paz',
  `color_primario` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#d4a5c0',
  `color_secundario` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#8b6f8e',
  `hora_apertura` time NOT NULL DEFAULT '09:00:00',
  `hora_cierre` time NOT NULL DEFAULT '20:00:00',
  `dias_laborales` json DEFAULT NULL,
  `intervalo_citas_min` int NOT NULL DEFAULT '30',
  `mensaje_recibo` text COLLATE utf8mb4_unicode_ci,
  `terminos_condiciones` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `configuracion_empresa`
--

LOCK TABLES `configuracion_empresa` WRITE;
/*!40000 ALTER TABLE `configuracion_empresa` DISABLE KEYS */;
INSERT INTO `configuracion_empresa` VALUES (1,'Bella Estética & SPA','Bella Estética y SPA S.R.L.','4582913017','+591 3 345-6789','contacto@bellaspa.com.bo','https://bellaspa.com.bo','Av. San Martín #145, Equipetrol','Santa Cruz de la Sierra','Bolivia',NULL,'Bs','BOB','symbol_amount',13.00,'IVA',1,'America/La_Paz','#d4a5c0','#8b6f8e','09:00:00','20:00:00','[\"lun\", \"mar\", \"mie\", \"jue\", \"vie\", \"sab\"]',30,'¡Gracias por tu visita! Te esperamos pronto en Bella Estética & SPA.',NULL,'2026-12-25 08:46:06','2026-12-25 08:46:06');
/*!40000 ALTER TABLE `configuracion_empresa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2024_01_01_000001_create_users_table',1),(2,'2024_01_01_000002_create_cache_table',1),(3,'2024_01_01_000003_create_configuracion_empresa_table',1),(4,'2024_01_02_000001_create_cabinas_table',1),(5,'2024_01_02_000002_create_categorias_tratamientos_table',1),(6,'2024_01_02_000003_create_tratamientos_table',1),(7,'2024_01_02_000004_create_proveedores_table',1),(8,'2024_01_02_000005_create_categorias_productos_table',1),(9,'2024_01_02_000006_create_productos_table',1),(10,'2024_01_02_000007_create_clientes_table',1),(11,'2024_01_02_000008_create_citas_table',1),(12,'2024_01_02_000009_create_bonos_table',1),(13,'2024_01_02_000010_create_ventas_table',1),(14,'2026_12_24_000001_add_bono_id_to_citas_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimientos_stock`
--

DROP TABLE IF EXISTS `movimientos_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimientos_stock` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `producto_id` bigint unsigned NOT NULL,
  `tipo` enum('entrada','salida','ajuste') COLLATE utf8mb4_unicode_ci NOT NULL,
  `cantidad` int NOT NULL,
  `stock_anterior` int NOT NULL,
  `stock_nuevo` int NOT NULL,
  `motivo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referencia` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `movimientos_stock_producto_id_foreign` (`producto_id`),
  KEY `movimientos_stock_user_id_foreign` (`user_id`),
  CONSTRAINT `movimientos_stock_producto_id_foreign` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `movimientos_stock_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimientos_stock`
--

LOCK TABLES `movimientos_stock` WRITE;
/*!40000 ALTER TABLE `movimientos_stock` DISABLE KEYS */;
INSERT INTO `movimientos_stock` VALUES (1,1,'entrada',34,0,34,'Compra inicial a proveedor',NULL,1,'2026-11-09 06:00:00','2026-11-09 06:00:00'),(2,1,'salida',9,34,25,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-16 06:00:00','2026-12-16 06:00:00'),(3,2,'entrada',17,0,17,'Compra inicial a proveedor',NULL,1,'2026-11-02 06:00:00','2026-11-02 06:00:00'),(4,2,'salida',14,17,3,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-15 06:00:00','2026-12-15 06:00:00'),(5,3,'entrada',31,0,31,'Compra inicial a proveedor',NULL,1,'2026-11-07 06:00:00','2026-11-07 06:00:00'),(6,3,'salida',12,31,19,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-02 06:00:00','2026-12-02 06:00:00'),(7,4,'entrada',26,0,26,'Compra inicial a proveedor',NULL,1,'2026-11-01 06:00:00','2026-11-01 06:00:00'),(8,4,'salida',8,26,18,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-08 06:00:00','2026-12-08 06:00:00'),(9,5,'entrada',20,0,20,'Compra inicial a proveedor',NULL,1,'2026-10-31 06:00:00','2026-10-31 06:00:00'),(10,5,'salida',18,20,2,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-11 06:00:00','2026-12-11 06:00:00'),(11,6,'entrada',47,0,47,'Compra inicial a proveedor',NULL,1,'2026-11-01 06:00:00','2026-11-01 06:00:00'),(12,6,'salida',17,47,30,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-16 06:00:00','2026-12-16 06:00:00'),(13,7,'entrada',29,0,29,'Compra inicial a proveedor',NULL,1,'2026-11-02 06:00:00','2026-11-02 06:00:00'),(14,7,'salida',14,29,15,'Consumo en cabina y ventas mostrador',NULL,1,'2026-11-26 06:00:00','2026-11-26 06:00:00'),(15,8,'entrada',37,0,37,'Compra inicial a proveedor',NULL,1,'2026-11-07 06:00:00','2026-11-07 06:00:00'),(16,8,'salida',15,37,22,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-03 06:00:00','2026-12-03 06:00:00'),(17,9,'entrada',13,0,13,'Compra inicial a proveedor',NULL,1,'2026-10-27 06:00:00','2026-10-27 06:00:00'),(18,9,'salida',9,13,4,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-15 06:00:00','2026-12-15 06:00:00'),(19,10,'entrada',15,0,15,'Compra inicial a proveedor',NULL,1,'2026-10-28 06:00:00','2026-10-28 06:00:00'),(20,10,'salida',12,15,3,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-01 06:00:00','2026-12-01 06:00:00'),(21,11,'entrada',31,0,31,'Compra inicial a proveedor',NULL,1,'2026-11-02 06:00:00','2026-11-02 06:00:00'),(22,11,'salida',17,31,14,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-09 06:00:00','2026-12-09 06:00:00'),(23,12,'entrada',34,0,34,'Compra inicial a proveedor',NULL,1,'2026-10-28 06:00:00','2026-10-28 06:00:00'),(24,12,'salida',10,34,24,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-03 06:00:00','2026-12-03 06:00:00'),(25,13,'entrada',30,0,30,'Compra inicial a proveedor',NULL,1,'2026-11-05 06:00:00','2026-11-05 06:00:00'),(26,13,'salida',14,30,16,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-05 06:00:00','2026-12-05 06:00:00'),(27,14,'entrada',25,0,25,'Compra inicial a proveedor',NULL,1,'2026-11-08 06:00:00','2026-11-08 06:00:00'),(28,14,'salida',16,25,9,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-17 06:00:00','2026-12-17 06:00:00'),(29,15,'entrada',31,0,31,'Compra inicial a proveedor',NULL,1,'2026-10-30 06:00:00','2026-10-30 06:00:00'),(30,15,'salida',11,31,20,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-19 06:00:00','2026-12-19 06:00:00'),(31,16,'entrada',24,0,24,'Compra inicial a proveedor',NULL,1,'2026-11-01 06:00:00','2026-11-01 06:00:00'),(32,16,'salida',8,24,16,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-03 06:00:00','2026-12-03 06:00:00'),(33,17,'entrada',19,0,19,'Compra inicial a proveedor',NULL,1,'2026-10-29 06:00:00','2026-10-29 06:00:00'),(34,17,'salida',8,19,11,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-12 06:00:00','2026-12-12 06:00:00'),(35,18,'entrada',17,0,17,'Compra inicial a proveedor',NULL,1,'2026-10-26 06:00:00','2026-10-26 06:00:00'),(36,18,'salida',10,17,7,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-20 06:00:00','2026-12-20 06:00:00'),(37,19,'entrada',22,0,22,'Compra inicial a proveedor',NULL,1,'2026-11-08 06:00:00','2026-11-08 06:00:00'),(38,19,'salida',12,22,10,'Consumo en cabina y ventas mostrador',NULL,1,'2026-11-29 06:00:00','2026-11-29 06:00:00'),(39,20,'entrada',23,0,23,'Compra inicial a proveedor',NULL,1,'2026-11-06 06:00:00','2026-11-06 06:00:00'),(40,20,'salida',18,23,5,'Consumo en cabina y ventas mostrador',NULL,1,'2026-12-04 06:00:00','2026-12-04 06:00:00');
/*!40000 ALTER TABLE `movimientos_stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `productos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `categoria_id` bigint unsigned DEFAULT NULL,
  `proveedor_id` bigint unsigned DEFAULT NULL,
  `codigo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nombre` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `precio_compra` decimal(10,2) NOT NULL DEFAULT '0.00',
  `precio_venta` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock_actual` int NOT NULL DEFAULT '0',
  `stock_minimo` int NOT NULL DEFAULT '0',
  `unidad` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unidad',
  `para_venta` tinyint(1) NOT NULL DEFAULT '1',
  `para_uso_interno` tinyint(1) NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `productos_codigo_unique` (`codigo`),
  KEY `productos_categoria_id_foreign` (`categoria_id`),
  KEY `productos_proveedor_id_foreign` (`proveedor_id`),
  CONSTRAINT `productos_categoria_id_foreign` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_productos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `productos_proveedor_id_foreign` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,1,10,'PRD-001','Crema antiarrugas 50ml',NULL,120.00,220.00,25,6,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(2,1,1,'PRD-002','Crema corporal hidratante 250ml',NULL,70.00,135.00,3,6,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(3,1,1,'PRD-003','Protector solar facial SPF 50',NULL,95.00,180.00,19,5,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(4,2,3,'PRD-004','Serum vitamina C 30ml',NULL,150.00,280.00,18,5,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(5,2,10,'PRD-005','Serum ácido hialurónico 30ml',NULL,140.00,265.00,2,5,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(6,3,2,'PRD-006','Mascarilla de oro 24k',NULL,55.00,120.00,30,6,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(7,3,10,'PRD-007','Mascarilla arcilla purificante',NULL,45.00,95.00,15,5,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(8,4,1,'PRD-008','Aceite esencial lavanda',NULL,48.00,95.00,22,5,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(9,4,5,'PRD-009','Aceite de almendras dulces 250ml',NULL,52.00,110.00,4,6,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(10,5,2,'PRD-010','Shampoo nutritivo 500ml',NULL,85.00,165.00,3,5,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(11,5,6,'PRD-011','Acondicionador keratina 500ml',NULL,88.00,170.00,14,5,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(12,6,4,'PRD-012','Esmalte semipermanente rosa',NULL,32.00,70.00,24,8,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(13,6,4,'PRD-013','Base coat uñas gel 15ml',NULL,30.00,65.00,16,6,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(14,7,7,'PRD-014','Base líquida tono natural',NULL,110.00,210.00,9,4,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(15,7,7,'PRD-015','Labial hidratante mate',NULL,48.00,95.00,20,6,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(16,8,6,'PRD-016','Vela aromática rosa mosqueta',NULL,40.00,85.00,16,5,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(17,8,7,'PRD-017','Difusor de varillas vainilla',NULL,65.00,130.00,11,4,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(18,9,4,'PRD-018','Brocha facial profesional',NULL,60.00,120.00,7,3,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(19,9,8,'PRD-019','Rodillo de jade facial',NULL,75.00,145.00,10,4,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(20,10,3,'PRD-020','Kit de viaje hidratación spa',NULL,180.00,340.00,5,3,'unidad',1,0,1,'2026-12-25 08:46:11','2026-12-25 08:46:11');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proveedores`
--

DROP TABLE IF EXISTS `proveedores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `proveedores` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contacto` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notas` text COLLATE utf8mb4_unicode_ci,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proveedores`
--

LOCK TABLES `proveedores` WRITE;
/*!40000 ALTER TABLE `proveedores` DISABLE KEYS */;
INSERT INTO `proveedores` VALUES (1,'Distribuidora Bella Bolivia','Carla Méndez','+591 3 342-1122','ventas@bellabolivia.com.bo','Av. Beni #450, Santa Cruz',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(2,'Cosméticos del Oriente','Luis Peña','+591 3 355-4466','info@cosmeticosoriente.com.bo','Av. Cristo Redentor Km 3, Santa Cruz',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(3,'Insumos Spa Bolivia','Ana Castro','+591 2 241-6677','ventas@insumospa.com.bo','Calle Sagárnaga #210, La Paz',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(4,'Productos Naturales Andinos','Mario Soliz','+591 2 278-7788','contacto@andinosnatural.com.bo','Av. Montenegro #980, Calacoto, La Paz',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(5,'Beauty World SCZ','Paola Núñez','+591 3 336-8899','pnunez@beautyworld.com.bo','Calle René Moreno #320, Santa Cruz',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(6,'Imex Aroma','Roberto Díaz','+591 4 425-9900','imex@aroma.com.bo','Av. América #615, Cochabamba',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(7,'Dermavida Bolivia','Lorena Ortiz','+591 2 214-0011','lortiz@dermavida.com.bo','Av. Arce #2145, Sopocachi, La Paz',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(8,'Esthetic Pro Cochabamba','Diego Morales','+591 4 448-1122','dmorales@estheticpro.com.bo','Av. Pando #1200, Cochabamba',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(9,'Nail World Bolivia','Sara Linares','+591 3 311-2233','slinares@nailworld.com.bo','Equipetrol Norte #88, Santa Cruz',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(10,'Aromaterapias del Valle','Pedro Vega','+591 4 452-3344','pvega@aromasdelvalle.com.bo','Calle España #410, Cochabamba',NULL,1,'2026-12-25 08:46:11','2026-12-25 08:46:11');
/*!40000 ALTER TABLE `proveedores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tratamientos`
--

DROP TABLE IF EXISTS `tratamientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tratamientos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `categoria_id` bigint unsigned DEFAULT NULL,
  `nombre` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `duracion_min` int NOT NULL DEFAULT '30',
  `precio` decimal(10,2) NOT NULL DEFAULT '0.00',
  `comision_porcentaje` decimal(5,2) NOT NULL DEFAULT '0.00',
  `requiere_cabina` tinyint(1) NOT NULL DEFAULT '1',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tratamientos_categoria_id_foreign` (`categoria_id`),
  CONSTRAINT `tratamientos_categoria_id_foreign` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_tratamientos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tratamientos`
--

LOCK TABLES `tratamientos` WRITE;
/*!40000 ALTER TABLE `tratamientos` DISABLE KEYS */;
INSERT INTO `tratamientos` VALUES (1,1,'Limpieza facial profunda','Limpieza facial profunda',60,220.00,15.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(2,1,'Hidratación facial premium','Hidratación facial premium',75,290.00,15.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(3,1,'Antiedad con colágeno','Antiedad con colágeno',90,420.00,18.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(4,1,'Peeling facial revitalizante','Peeling facial revitalizante',60,310.00,16.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(5,2,'Exfoliación corporal completa','Exfoliación corporal completa',60,260.00,15.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(6,2,'Envoltura de algas marinas','Envoltura de algas marinas',90,380.00,18.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(7,2,'Drenaje linfático corporal','Drenaje linfático corporal',60,300.00,18.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(8,3,'Masaje relajante 60 min','Masaje relajante 60 min',60,240.00,20.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(9,3,'Masaje descontracturante','Masaje descontracturante',75,320.00,20.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(10,3,'Masaje con piedras calientes','Masaje con piedras calientes',90,390.00,20.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(11,4,'Depilación piernas completas','Depilación piernas completas',45,190.00,12.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(12,4,'Depilación zona bikini completa','Depilación zona bikini completa',40,150.00,12.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(13,5,'Manicura semipermanente','Manicura semipermanente',50,120.00,15.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(14,5,'Uñas acrílicas esculpidas','Uñas acrílicas esculpidas',90,220.00,16.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(15,6,'Pedicura SPA','Pedicura SPA',60,150.00,15.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(16,7,'Tratamiento capilar nutritivo','Tratamiento capilar nutritivo',60,240.00,15.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(17,7,'Hidratación con keratina','Hidratación con keratina',90,450.00,18.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(18,8,'Maquillaje social','Maquillaje social',45,250.00,18.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(19,9,'Lifting de pestañas','Lifting de pestañas',60,200.00,18.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(20,10,'Ritual de bienvenida (3 servicios)','Ritual de bienvenida (3 servicios)',150,780.00,22.00,1,1,'2026-12-25 08:46:11','2026-12-25 08:46:11');
/*!40000 ALTER TABLE `tratamientos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol` enum('admin','recepcionista','profesional','cajero') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'recepcionista',
  `telefono` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Administrador','admin@estetica.local',NULL,'$2y$12$dHFpyaGyyvp2Z/Gi9kVWFu0QNOv30NvVsz9S1L8/SPrO5vloydCw.','admin','+591 7700-1000',NULL,1,NULL,'2026-12-25 08:46:06','2026-12-25 08:46:06'),(2,'Recepción','recepcion@estetica.local',NULL,'$2y$12$U7TJeeLg7MgaRK.3FVOeIunSU4zQLKnZNZpsflyZ9XAK7Z1u57NWa','recepcionista','+591 7700-2000',NULL,1,NULL,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(3,'María Fernanda López','maria@estetica.local',NULL,'$2y$12$qTlXmdK/FyDNXG8x3mhbD.l1LtACz8FEiz.5BmcjNL3rO35.t56b6','profesional','+591 7700-3000',NULL,1,NULL,'2026-12-25 08:46:07','2026-12-25 08:46:08'),(4,'Caja Principal','cajero@estetica.local',NULL,'$2y$12$ra2LcobPRgfg8CTamb5ayOOUq.2nafEoG2vqD/mxdSNaU2nOHurNK','cajero','+591 7700-4000',NULL,1,NULL,'2026-12-25 08:46:07','2026-12-25 08:46:07'),(5,'Sofía Justiniano','sofia@estetica.local',NULL,'$2y$12$5zg05hslwkFi3fTMgiRPZeu0Q4d8iwSaPpu1tIJk2BDm2dkPmlv6m','profesional','+591 7612-3451',NULL,1,NULL,'2026-12-25 08:46:08','2026-12-25 08:46:08'),(6,'Lucía Mamani Quispe','lucia@estetica.local',NULL,'$2y$12$ZwqVkwGm5Ir7xBGF55Jxce3AwdqJX4b5YDTANkYFzJeNivrLOpEsi','profesional','+591 7234-5612',NULL,1,NULL,'2026-12-25 08:46:08','2026-12-25 08:46:08'),(7,'Andrea Roca Flores','andrea@estetica.local',NULL,'$2y$12$ksuJ9alMLe8eNR0duxwffeYX7ndu6oZ6NYF3kSUdu5l7QvD.Vfhu6','profesional','+591 7845-1290',NULL,1,NULL,'2026-12-25 08:46:09','2026-12-25 08:46:09'),(8,'Valeria Torrico','valeria@estetica.local',NULL,'$2y$12$bM3/csHaLHL66Fjk2ugPiOdovXo7JAmKNb9yQWBcR4cPMmBQ8aeV2','profesional','+591 6912-3344',NULL,1,NULL,'2026-12-25 08:46:09','2026-12-25 08:46:09'),(9,'Camila Saucedo','camila@estetica.local',NULL,'$2y$12$Rs2X9eaFs8aTCgn9sxhZfOD9IatuwOr6wQ2DW5yrbydbnNC8Owptm','profesional','+591 7567-8910',NULL,1,NULL,'2026-12-25 08:46:09','2026-12-25 08:46:09'),(10,'Isabella Rojas','isabella@estetica.local',NULL,'$2y$12$vhC5s6JHU9OMJB/kDcp3Vu/t7RlIRmZNaXkv4pQa0BcZlDNFUFoni','profesional','+591 6789-4321',NULL,1,NULL,'2026-12-25 08:46:10','2026-12-25 08:46:10'),(11,'Daniela Vargas Méndez','daniela@estetica.local',NULL,'$2y$12$kDzv8OZrgZqxuj7y4crP3eWgvAHFAhgV7r.rP9LmJzO08jzYMzz4.','profesional','+591 7390-2211',NULL,1,NULL,'2026-12-25 08:46:10','2026-12-25 08:46:10'),(12,'Carolina Aguilera','carolina@estetica.local',NULL,'$2y$12$OF39mBHQT8yAkmbwrSm5FOtM4keprwpeVnKGVRhv0Bck6e4MSRIvi','recepcionista','+591 7102-8844',NULL,1,NULL,'2026-12-25 08:46:11','2026-12-25 08:46:11'),(13,'Patricia Mendoza','patricia@estetica.local',NULL,'$2y$12$1tq9srMBLr8z.YctvIFzW.4gletY.m7BObg.hR7rG2j8dcSZwXiFK','cajero','+591 6501-7722',NULL,1,NULL,'2026-12-25 08:46:11','2026-12-25 08:46:11');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `venta_items`
--

DROP TABLE IF EXISTS `venta_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `venta_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `venta_id` bigint unsigned NOT NULL,
  `tipo` enum('servicio','producto','bono','otro') COLLATE utf8mb4_unicode_ci NOT NULL,
  `referencia_id` bigint unsigned DEFAULT NULL,
  `profesional_id` bigint unsigned DEFAULT NULL,
  `descripcion` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cantidad` decimal(10,2) NOT NULL DEFAULT '1.00',
  `precio_unitario` decimal(10,2) NOT NULL DEFAULT '0.00',
  `descuento` decimal(10,2) NOT NULL DEFAULT '0.00',
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `venta_items_venta_id_foreign` (`venta_id`),
  KEY `venta_items_profesional_id_foreign` (`profesional_id`),
  CONSTRAINT `venta_items_profesional_id_foreign` FOREIGN KEY (`profesional_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `venta_items_venta_id_foreign` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=138 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `venta_items`
--

LOCK TABLES `venta_items` WRITE;
/*!40000 ALTER TABLE `venta_items` DISABLE KEYS */;
INSERT INTO `venta_items` VALUES (1,1,'producto',12,NULL,'Esmalte semipermanente rosa',2.00,70.00,0.00,140.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(2,1,'servicio',15,6,'Pedicura SPA',1.00,150.00,0.00,150.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(3,1,'producto',19,NULL,'Rodillo de jade facial',1.00,145.00,0.00,145.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(4,2,'servicio',10,7,'Masaje con piedras calientes',1.00,390.00,0.00,390.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(5,2,'servicio',2,7,'Hidratación facial premium',1.00,290.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(6,3,'servicio',16,11,'Tratamiento capilar nutritivo',1.00,240.00,0.00,240.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(7,3,'producto',5,NULL,'Serum ácido hialurónico 30ml',1.00,265.00,0.00,265.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(8,3,'servicio',11,7,'Depilación piernas completas',1.00,190.00,0.00,190.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(9,4,'servicio',1,6,'Limpieza facial profunda',1.00,220.00,0.00,220.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(10,4,'servicio',10,6,'Masaje con piedras calientes',1.00,390.00,0.00,390.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(11,4,'servicio',11,11,'Depilación piernas completas',1.00,190.00,0.00,190.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(12,5,'servicio',15,5,'Pedicura SPA',1.00,150.00,0.00,150.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(13,5,'producto',1,NULL,'Crema antiarrugas 50ml',1.00,220.00,0.00,220.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(14,5,'producto',20,NULL,'Kit de viaje hidratación spa',2.00,340.00,0.00,680.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(15,6,'producto',3,NULL,'Protector solar facial SPF 50',2.00,180.00,0.00,360.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(16,7,'servicio',5,8,'Exfoliación corporal completa',1.00,260.00,0.00,260.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(17,7,'servicio',2,10,'Hidratación facial premium',1.00,290.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(18,7,'servicio',2,5,'Hidratación facial premium',1.00,290.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(19,8,'servicio',13,6,'Manicura semipermanente',1.00,120.00,0.00,120.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(20,8,'producto',20,NULL,'Kit de viaje hidratación spa',1.00,340.00,0.00,340.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(21,9,'servicio',7,7,'Drenaje linfático corporal',1.00,300.00,0.00,300.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(22,9,'producto',20,NULL,'Kit de viaje hidratación spa',1.00,340.00,0.00,340.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(23,9,'servicio',7,5,'Drenaje linfático corporal',1.00,300.00,0.00,300.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(24,10,'producto',9,NULL,'Aceite de almendras dulces 250ml',1.00,110.00,0.00,110.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(25,10,'servicio',2,8,'Hidratación facial premium',1.00,290.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(26,10,'producto',6,NULL,'Mascarilla de oro 24k',1.00,120.00,0.00,120.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(27,11,'servicio',10,11,'Masaje con piedras calientes',1.00,390.00,0.00,390.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(28,11,'producto',5,NULL,'Serum ácido hialurónico 30ml',1.00,265.00,0.00,265.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(29,11,'servicio',16,11,'Tratamiento capilar nutritivo',1.00,240.00,0.00,240.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(30,12,'producto',11,NULL,'Acondicionador keratina 500ml',2.00,170.00,0.00,340.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(31,13,'producto',19,NULL,'Rodillo de jade facial',2.00,145.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(32,14,'servicio',11,10,'Depilación piernas completas',1.00,190.00,0.00,190.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(33,14,'producto',18,NULL,'Brocha facial profesional',2.00,120.00,0.00,240.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(34,15,'producto',7,NULL,'Mascarilla arcilla purificante',2.00,95.00,0.00,190.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(35,15,'servicio',3,7,'Antiedad con colágeno',1.00,420.00,0.00,420.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(36,16,'servicio',7,5,'Drenaje linfático corporal',1.00,300.00,0.00,300.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(37,16,'servicio',15,8,'Pedicura SPA',1.00,150.00,0.00,150.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(38,16,'servicio',2,3,'Hidratación facial premium',1.00,290.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(39,17,'servicio',11,10,'Depilación piernas completas',1.00,190.00,0.00,190.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(40,17,'producto',6,NULL,'Mascarilla de oro 24k',1.00,120.00,0.00,120.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(41,17,'servicio',3,9,'Antiedad con colágeno',1.00,420.00,0.00,420.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(42,18,'producto',4,NULL,'Serum vitamina C 30ml',2.00,280.00,0.00,560.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(43,18,'servicio',6,10,'Envoltura de algas marinas',1.00,380.00,0.00,380.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(44,18,'servicio',2,7,'Hidratación facial premium',1.00,290.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(45,19,'servicio',2,9,'Hidratación facial premium',1.00,290.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(46,20,'producto',2,NULL,'Crema corporal hidratante 250ml',1.00,135.00,0.00,135.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(47,20,'producto',12,NULL,'Esmalte semipermanente rosa',2.00,70.00,0.00,140.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(48,20,'producto',1,NULL,'Crema antiarrugas 50ml',2.00,220.00,0.00,440.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(49,21,'servicio',1,7,'Limpieza facial profunda',1.00,220.00,0.00,220.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(50,22,'servicio',13,8,'Manicura semipermanente',1.00,120.00,0.00,120.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(51,22,'producto',11,NULL,'Acondicionador keratina 500ml',2.00,170.00,0.00,340.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(52,23,'servicio',19,5,'Lifting de pestañas',1.00,200.00,0.00,200.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(53,24,'servicio',19,10,'Lifting de pestañas',1.00,200.00,0.00,200.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(54,24,'producto',9,NULL,'Aceite de almendras dulces 250ml',1.00,110.00,0.00,110.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(55,24,'servicio',11,10,'Depilación piernas completas',1.00,190.00,0.00,190.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(56,25,'producto',7,NULL,'Mascarilla arcilla purificante',1.00,95.00,0.00,95.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(57,25,'servicio',13,7,'Manicura semipermanente',1.00,120.00,0.00,120.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(58,26,'producto',15,NULL,'Labial hidratante mate',2.00,95.00,0.00,190.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(59,26,'servicio',3,8,'Antiedad con colágeno',1.00,420.00,0.00,420.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(60,26,'servicio',4,7,'Peeling facial revitalizante',1.00,310.00,0.00,310.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(61,27,'producto',15,NULL,'Labial hidratante mate',2.00,95.00,0.00,190.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(62,28,'servicio',10,8,'Masaje con piedras calientes',1.00,390.00,0.00,390.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(63,28,'servicio',1,8,'Limpieza facial profunda',1.00,220.00,0.00,220.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(64,29,'producto',13,NULL,'Base coat uñas gel 15ml',1.00,65.00,0.00,65.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(65,29,'servicio',11,9,'Depilación piernas completas',1.00,190.00,0.00,190.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(66,30,'producto',4,NULL,'Serum vitamina C 30ml',1.00,280.00,0.00,280.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(67,30,'servicio',3,7,'Antiedad con colágeno',1.00,420.00,0.00,420.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(68,31,'servicio',9,3,'Masaje descontracturante',1.00,320.00,0.00,320.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(69,32,'servicio',16,11,'Tratamiento capilar nutritivo',1.00,240.00,0.00,240.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(70,32,'servicio',2,7,'Hidratación facial premium',1.00,290.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(71,33,'servicio',17,11,'Hidratación con keratina',1.00,450.00,0.00,450.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(72,34,'servicio',12,5,'Depilación zona bikini completa',1.00,150.00,0.00,150.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(73,34,'producto',3,NULL,'Protector solar facial SPF 50',1.00,180.00,0.00,180.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(74,35,'servicio',20,10,'Ritual de bienvenida (3 servicios)',1.00,780.00,0.00,780.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(75,36,'servicio',9,5,'Masaje descontracturante',1.00,320.00,0.00,320.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(76,36,'servicio',13,10,'Manicura semipermanente',1.00,120.00,0.00,120.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(77,37,'servicio',15,5,'Pedicura SPA',1.00,150.00,0.00,150.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(78,37,'servicio',13,8,'Manicura semipermanente',1.00,120.00,0.00,120.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(79,38,'producto',18,NULL,'Brocha facial profesional',1.00,120.00,0.00,120.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(80,38,'producto',19,NULL,'Rodillo de jade facial',2.00,145.00,0.00,290.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(81,39,'producto',10,NULL,'Shampoo nutritivo 500ml',2.00,165.00,0.00,330.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(82,39,'servicio',1,6,'Limpieza facial profunda',1.00,220.00,0.00,220.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(83,39,'servicio',1,5,'Limpieza facial profunda',1.00,220.00,0.00,220.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(84,40,'producto',20,NULL,'Kit de viaje hidratación spa',2.00,340.00,0.00,680.00,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(85,41,'producto',12,NULL,'Esmalte semipermanente rosa',1.00,70.00,0.00,70.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(86,41,'servicio',3,11,'Antiedad con colágeno',1.00,420.00,0.00,420.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(87,41,'servicio',6,9,'Envoltura de algas marinas',1.00,380.00,0.00,380.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(88,42,'producto',16,NULL,'Vela aromática rosa mosqueta',1.00,85.00,0.00,85.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(89,42,'producto',18,NULL,'Brocha facial profesional',2.00,120.00,0.00,240.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(90,42,'servicio',4,5,'Peeling facial revitalizante',1.00,310.00,0.00,310.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(91,43,'producto',10,NULL,'Shampoo nutritivo 500ml',2.00,165.00,0.00,330.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(92,44,'producto',7,NULL,'Mascarilla arcilla purificante',1.00,95.00,0.00,95.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(93,45,'producto',9,NULL,'Aceite de almendras dulces 250ml',2.00,110.00,0.00,220.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(94,45,'producto',6,NULL,'Mascarilla de oro 24k',2.00,120.00,0.00,240.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(95,46,'servicio',9,3,'Masaje descontracturante',1.00,320.00,0.00,320.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(96,46,'servicio',3,11,'Antiedad con colágeno',1.00,420.00,0.00,420.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(97,47,'servicio',20,7,'Ritual de bienvenida (3 servicios)',1.00,780.00,0.00,780.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(98,48,'servicio',20,11,'Ritual de bienvenida (3 servicios)',1.00,780.00,0.00,780.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(99,48,'servicio',16,9,'Tratamiento capilar nutritivo',1.00,240.00,0.00,240.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(100,48,'producto',19,NULL,'Rodillo de jade facial',1.00,145.00,0.00,145.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(101,49,'servicio',7,10,'Drenaje linfático corporal',1.00,300.00,0.00,300.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(102,49,'servicio',17,11,'Hidratación con keratina',1.00,450.00,0.00,450.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(103,50,'servicio',14,3,'Uñas acrílicas esculpidas',1.00,220.00,0.00,220.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(104,50,'producto',8,NULL,'Aceite esencial lavanda',1.00,95.00,0.00,95.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(105,50,'servicio',1,11,'Limpieza facial profunda',1.00,220.00,0.00,220.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(106,51,'servicio',8,5,'Masaje relajante 60 min',1.00,240.00,0.00,240.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(107,51,'producto',14,NULL,'Base líquida tono natural',2.00,210.00,0.00,420.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(108,51,'servicio',16,8,'Tratamiento capilar nutritivo',1.00,240.00,0.00,240.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(109,52,'servicio',13,10,'Manicura semipermanente',1.00,120.00,0.00,120.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(110,52,'producto',15,NULL,'Labial hidratante mate',2.00,95.00,0.00,190.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(111,53,'servicio',7,7,'Drenaje linfático corporal',1.00,300.00,0.00,300.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(112,53,'producto',10,NULL,'Shampoo nutritivo 500ml',1.00,165.00,0.00,165.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(113,53,'producto',10,NULL,'Shampoo nutritivo 500ml',2.00,165.00,0.00,330.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(114,54,'producto',10,NULL,'Shampoo nutritivo 500ml',1.00,165.00,0.00,165.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(115,54,'producto',12,NULL,'Esmalte semipermanente rosa',2.00,70.00,0.00,140.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(116,54,'servicio',19,11,'Lifting de pestañas',1.00,200.00,0.00,200.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(117,55,'servicio',15,9,'Pedicura SPA',1.00,150.00,0.00,150.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(118,56,'producto',15,NULL,'Labial hidratante mate',1.00,95.00,0.00,95.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(119,56,'servicio',7,5,'Drenaje linfático corporal',1.00,300.00,0.00,300.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(120,57,'servicio',20,10,'Ritual de bienvenida (3 servicios)',1.00,780.00,0.00,780.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(121,57,'producto',6,NULL,'Mascarilla de oro 24k',1.00,120.00,0.00,120.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(122,58,'servicio',3,11,'Antiedad con colágeno',1.00,420.00,0.00,420.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(123,58,'producto',4,NULL,'Serum vitamina C 30ml',1.00,280.00,0.00,280.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(124,59,'servicio',2,7,'Hidratación facial premium',1.00,290.00,0.00,290.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(125,60,'servicio',9,3,'Masaje descontracturante',1.00,320.00,0.00,320.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(126,61,'servicio',5,11,'Exfoliación corporal completa',1.00,260.00,0.00,260.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(127,61,'servicio',9,9,'Masaje descontracturante',1.00,320.00,0.00,320.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(128,62,'servicio',11,5,'Depilación piernas completas',1.00,190.00,0.00,190.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(129,62,'servicio',12,5,'Depilación zona bikini completa',1.00,150.00,0.00,150.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(130,62,'producto',4,NULL,'Serum vitamina C 30ml',2.00,280.00,0.00,560.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(131,63,'servicio',15,8,'Pedicura SPA',1.00,150.00,0.00,150.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(132,64,'servicio',1,5,'Limpieza facial profunda',1.00,220.00,0.00,220.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(133,64,'servicio',4,10,'Peeling facial revitalizante',1.00,310.00,0.00,310.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(134,64,'servicio',3,9,'Antiedad con colágeno',1.00,420.00,0.00,420.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(135,65,'producto',20,NULL,'Kit de viaje hidratación spa',1.00,340.00,0.00,340.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(136,65,'servicio',4,8,'Peeling facial revitalizante',1.00,310.00,0.00,310.00,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(137,65,'producto',19,NULL,'Rodillo de jade facial',2.00,145.00,0.00,290.00,'2026-12-25 08:46:14','2026-12-25 08:46:14');
/*!40000 ALTER TABLE `venta_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `venta_pagos`
--

DROP TABLE IF EXISTS `venta_pagos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `venta_pagos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `venta_id` bigint unsigned NOT NULL,
  `metodo` enum('efectivo','tarjeta','transferencia','otro') COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `referencia` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `venta_pagos_venta_id_foreign` (`venta_id`),
  CONSTRAINT `venta_pagos_venta_id_foreign` FOREIGN KEY (`venta_id`) REFERENCES `ventas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=75 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `venta_pagos`
--

LOCK TABLES `venta_pagos` WRITE;
/*!40000 ALTER TABLE `venta_pagos` DISABLE KEYS */;
INSERT INTO `venta_pagos` VALUES (1,1,'efectivo',415.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(2,2,'tarjeta',680.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(3,3,'transferencia',695.00,'QR-BCP-501478','2026-12-25 08:46:13','2026-12-25 08:46:13'),(4,4,'efectivo',800.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(5,5,'tarjeta',1050.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(6,6,'transferencia',360.00,'QR-BCP-943638','2026-12-25 08:46:13','2026-12-25 08:46:13'),(7,7,'efectivo',420.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(8,7,'transferencia',420.00,'QR-BNB-605692','2026-12-25 08:46:13','2026-12-25 08:46:13'),(9,8,'efectivo',440.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(10,9,'tarjeta',940.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(11,10,'transferencia',520.00,'QR-BCP-335884','2026-12-25 08:46:13','2026-12-25 08:46:13'),(12,11,'efectivo',895.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(13,12,'tarjeta',340.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(14,13,'transferencia',290.00,'QR-BCP-220458','2026-12-25 08:46:13','2026-12-25 08:46:13'),(15,14,'efectivo',215.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(16,14,'transferencia',215.00,'QR-BNB-592302','2026-12-25 08:46:13','2026-12-25 08:46:13'),(17,15,'efectivo',590.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(18,16,'tarjeta',740.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(19,17,'transferencia',730.00,'QR-BCP-813635','2026-12-25 08:46:13','2026-12-25 08:46:13'),(20,18,'efectivo',1230.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(21,19,'tarjeta',290.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(22,20,'transferencia',715.00,'QR-BCP-913824','2026-12-25 08:46:13','2026-12-25 08:46:13'),(23,21,'efectivo',110.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(24,21,'transferencia',110.00,'QR-BNB-373318','2026-12-25 08:46:13','2026-12-25 08:46:13'),(25,22,'efectivo',440.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(26,23,'tarjeta',200.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(27,24,'transferencia',500.00,'QR-BCP-691786','2026-12-25 08:46:13','2026-12-25 08:46:13'),(28,25,'efectivo',215.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(29,26,'tarjeta',920.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(30,27,'transferencia',190.00,'QR-BCP-111690','2026-12-25 08:46:13','2026-12-25 08:46:13'),(31,28,'efectivo',305.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(32,28,'transferencia',305.00,'QR-BNB-646039','2026-12-25 08:46:13','2026-12-25 08:46:13'),(33,29,'efectivo',235.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(34,30,'tarjeta',700.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(35,31,'transferencia',320.00,'QR-BCP-904648','2026-12-25 08:46:13','2026-12-25 08:46:13'),(36,32,'efectivo',530.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(37,33,'tarjeta',450.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(38,34,'transferencia',330.00,'QR-BCP-552638','2026-12-25 08:46:13','2026-12-25 08:46:13'),(39,35,'efectivo',390.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(40,35,'transferencia',390.00,'QR-BNB-647965','2026-12-25 08:46:13','2026-12-25 08:46:13'),(41,36,'efectivo',420.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(42,37,'tarjeta',270.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(43,38,'transferencia',410.00,'QR-BCP-457827','2026-12-25 08:46:13','2026-12-25 08:46:13'),(44,39,'efectivo',770.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(45,40,'tarjeta',680.00,NULL,'2026-12-25 08:46:13','2026-12-25 08:46:13'),(46,41,'transferencia',870.00,'QR-BCP-252045','2026-12-25 08:46:14','2026-12-25 08:46:14'),(47,42,'efectivo',317.50,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(48,42,'transferencia',317.50,'QR-BNB-116453','2026-12-25 08:46:14','2026-12-25 08:46:14'),(49,43,'efectivo',310.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(50,44,'tarjeta',95.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(51,45,'transferencia',460.00,'QR-BCP-857860','2026-12-25 08:46:14','2026-12-25 08:46:14'),(52,46,'efectivo',740.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(53,47,'tarjeta',780.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(54,48,'transferencia',1165.00,'QR-BCP-646211','2026-12-25 08:46:14','2026-12-25 08:46:14'),(55,49,'efectivo',375.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(56,49,'transferencia',375.00,'QR-BNB-149918','2026-12-25 08:46:14','2026-12-25 08:46:14'),(57,50,'efectivo',515.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(58,51,'tarjeta',900.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(59,52,'transferencia',310.00,'QR-BCP-350606','2026-12-25 08:46:14','2026-12-25 08:46:14'),(60,53,'efectivo',795.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(61,54,'tarjeta',505.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(62,55,'transferencia',150.00,'QR-BCP-572694','2026-12-25 08:46:14','2026-12-25 08:46:14'),(63,56,'efectivo',197.50,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(64,56,'transferencia',197.50,'QR-BNB-370517','2026-12-25 08:46:14','2026-12-25 08:46:14'),(65,57,'efectivo',880.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(66,58,'tarjeta',700.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(67,59,'transferencia',290.00,'QR-BCP-613539','2026-12-25 08:46:14','2026-12-25 08:46:14'),(68,60,'efectivo',320.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(69,61,'tarjeta',580.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(70,62,'transferencia',900.00,'QR-BCP-927531','2026-12-25 08:46:14','2026-12-25 08:46:14'),(71,63,'efectivo',75.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(72,63,'transferencia',75.00,'QR-BNB-249146','2026-12-25 08:46:14','2026-12-25 08:46:14'),(73,64,'efectivo',930.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14'),(74,65,'tarjeta',940.00,NULL,'2026-12-25 08:46:14','2026-12-25 08:46:14');
/*!40000 ALTER TABLE `venta_pagos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ventas`
--

DROP TABLE IF EXISTS `ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ventas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `numero` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cliente_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `cita_id` bigint unsigned DEFAULT NULL,
  `fecha` datetime NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `descuento` decimal(10,2) NOT NULL DEFAULT '0.00',
  `impuesto` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total` decimal(10,2) NOT NULL DEFAULT '0.00',
  `metodo_pago` enum('efectivo','tarjeta','transferencia','mixto','otro') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'efectivo',
  `estado` enum('pagada','pendiente','anulada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pagada',
  `notas` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ventas_numero_unique` (`numero`),
  KEY `ventas_user_id_foreign` (`user_id`),
  KEY `ventas_cita_id_foreign` (`cita_id`),
  KEY `ventas_fecha_index` (`fecha`),
  KEY `ventas_cliente_id_index` (`cliente_id`),
  CONSTRAINT `ventas_cita_id_foreign` FOREIGN KEY (`cita_id`) REFERENCES `citas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ventas_cliente_id_foreign` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ventas_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ventas`
--

LOCK TABLES `ventas` WRITE;
/*!40000 ALTER TABLE `ventas` DISABLE KEYS */;
INSERT INTO `ventas` VALUES (1,'V-202612-0001',18,2,NULL,'2026-12-25 15:47:00',435.00,20.00,0.00,415.00,'efectivo','pagada',NULL,'2026-12-25 21:47:00','2026-12-25 21:47:00'),(2,'V-202612-0002',8,11,NULL,'2026-12-25 12:54:00',680.00,0.00,0.00,680.00,'tarjeta','pagada',NULL,'2026-12-25 18:54:00','2026-12-25 18:54:00'),(3,'V-202612-0003',24,10,NULL,'2026-12-25 09:38:00',695.00,0.00,0.00,695.00,'transferencia','pagada',NULL,'2026-12-25 15:38:00','2026-12-25 15:38:00'),(4,'V-202612-0004',22,7,NULL,'2026-12-25 19:35:00',800.00,0.00,0.00,800.00,'efectivo','pagada',NULL,'2026-12-26 01:35:00','2026-12-26 01:35:00'),(5,'V-202612-0005',16,10,NULL,'2026-12-25 14:15:00',1050.00,0.00,0.00,1050.00,'tarjeta','pagada',NULL,'2026-12-25 20:15:00','2026-12-25 20:15:00'),(6,'V-202612-0006',24,13,NULL,'2026-12-24 14:29:00',360.00,0.00,0.00,360.00,'transferencia','pagada',NULL,'2026-12-24 20:29:00','2026-12-24 20:29:00'),(7,'V-202612-0007',23,5,NULL,'2026-12-24 13:26:00',840.00,0.00,0.00,840.00,'mixto','pagada',NULL,'2026-12-24 19:26:00','2026-12-24 19:26:00'),(8,'V-202612-0008',15,6,NULL,'2026-12-24 16:29:00',460.00,20.00,0.00,440.00,'efectivo','pagada',NULL,'2026-12-24 22:29:00','2026-12-24 22:29:00'),(9,'V-202612-0009',25,10,NULL,'2026-12-23 14:57:00',940.00,0.00,0.00,940.00,'tarjeta','pagada',NULL,'2026-12-23 20:57:00','2026-12-23 20:57:00'),(10,'V-202612-0010',25,13,NULL,'2026-12-23 14:03:00',520.00,0.00,0.00,520.00,'transferencia','pagada',NULL,'2026-12-23 20:03:00','2026-12-23 20:03:00'),(11,'V-202612-0011',4,6,NULL,'2026-12-23 18:35:00',895.00,0.00,0.00,895.00,'efectivo','pagada',NULL,'2026-12-24 00:35:00','2026-12-24 00:35:00'),(12,'V-202612-0012',18,5,NULL,'2026-12-22 12:08:00',340.00,0.00,0.00,340.00,'tarjeta','pagada',NULL,'2026-12-22 18:08:00','2026-12-22 18:08:00'),(13,'V-202612-0013',9,4,NULL,'2026-12-22 13:50:00',290.00,0.00,0.00,290.00,'transferencia','pagada',NULL,'2026-12-22 19:50:00','2026-12-22 19:50:00'),(14,'V-202612-0014',7,1,NULL,'2026-12-21 15:44:00',430.00,0.00,0.00,430.00,'mixto','pagada',NULL,'2026-12-21 21:44:00','2026-12-21 21:44:00'),(15,'V-202612-0015',6,7,NULL,'2026-12-21 09:58:00',610.00,20.00,0.00,590.00,'efectivo','pagada',NULL,'2026-12-21 15:58:00','2026-12-21 15:58:00'),(16,'V-202612-0016',11,7,NULL,'2026-12-20 15:00:00',740.00,0.00,0.00,740.00,'tarjeta','pagada',NULL,'2026-12-20 21:00:00','2026-12-20 21:00:00'),(17,'V-202612-0017',5,11,NULL,'2026-12-20 09:12:00',730.00,0.00,0.00,730.00,'transferencia','pagada',NULL,'2026-12-20 15:12:00','2026-12-20 15:12:00'),(18,'V-202612-0018',24,7,NULL,'2026-12-19 13:44:00',1230.00,0.00,0.00,1230.00,'efectivo','pagada',NULL,'2026-12-19 19:44:00','2026-12-19 19:44:00'),(19,'V-202612-0019',4,4,NULL,'2026-12-19 19:38:00',290.00,0.00,0.00,290.00,'tarjeta','anulada','Anulada por error de digitación (prueba)','2026-12-20 01:38:00','2026-12-20 01:38:00'),(20,'V-202612-0020',5,1,NULL,'2026-12-18 09:57:00',715.00,0.00,0.00,715.00,'transferencia','pagada',NULL,'2026-12-18 15:57:00','2026-12-18 15:57:00'),(21,'V-202612-0021',18,5,NULL,'2026-12-18 17:36:00',220.00,0.00,0.00,220.00,'mixto','pagada',NULL,'2026-12-18 23:36:00','2026-12-18 23:36:00'),(22,'V-202612-0022',10,5,NULL,'2026-12-17 14:41:00',460.00,20.00,0.00,440.00,'efectivo','pagada',NULL,'2026-12-17 20:41:00','2026-12-17 20:41:00'),(23,'V-202612-0023',25,8,NULL,'2026-12-16 18:47:00',200.00,0.00,0.00,200.00,'tarjeta','pagada',NULL,'2026-12-17 00:47:00','2026-12-17 00:47:00'),(24,'V-202612-0024',16,13,NULL,'2026-12-16 13:49:00',500.00,0.00,0.00,500.00,'transferencia','pagada',NULL,'2026-12-16 19:49:00','2026-12-16 19:49:00'),(25,'V-202612-0025',17,2,NULL,'2026-12-15 10:23:00',215.00,0.00,0.00,215.00,'efectivo','pagada',NULL,'2026-12-15 16:23:00','2026-12-15 16:23:00'),(26,'V-202612-0026',3,3,NULL,'2026-12-14 09:03:00',920.00,0.00,0.00,920.00,'tarjeta','pagada',NULL,'2026-12-14 15:03:00','2026-12-14 15:03:00'),(27,'V-202612-0027',12,3,NULL,'2026-12-14 13:28:00',190.00,0.00,0.00,190.00,'transferencia','pagada',NULL,'2026-12-14 19:28:00','2026-12-14 19:28:00'),(28,'V-202612-0028',22,13,NULL,'2026-12-13 13:16:00',610.00,0.00,0.00,610.00,'mixto','pagada',NULL,'2026-12-13 19:16:00','2026-12-13 19:16:00'),(29,'V-202612-0029',18,7,NULL,'2026-12-12 17:28:00',255.00,20.00,0.00,235.00,'efectivo','pagada',NULL,'2026-12-12 23:28:00','2026-12-12 23:28:00'),(30,'V-202612-0030',16,2,NULL,'2026-12-12 15:07:00',700.00,0.00,0.00,700.00,'tarjeta','pagada',NULL,'2026-12-12 21:07:00','2026-12-12 21:07:00'),(31,'V-202612-0031',23,2,NULL,'2026-12-11 13:51:00',320.00,0.00,0.00,320.00,'transferencia','pagada',NULL,'2026-12-11 19:51:00','2026-12-11 19:51:00'),(32,'V-202612-0032',8,12,NULL,'2026-12-10 13:13:00',530.00,0.00,0.00,530.00,'efectivo','pagada',NULL,'2026-12-10 19:13:00','2026-12-10 19:13:00'),(33,'V-202612-0033',23,8,NULL,'2026-12-09 11:40:00',450.00,0.00,0.00,450.00,'tarjeta','pagada',NULL,'2026-12-09 17:40:00','2026-12-09 17:40:00'),(34,'V-202612-0034',15,8,NULL,'2026-12-08 15:06:00',330.00,0.00,0.00,330.00,'transferencia','pagada',NULL,'2026-12-08 21:06:00','2026-12-08 21:06:00'),(35,'V-202612-0035',24,10,NULL,'2026-12-07 15:52:00',780.00,0.00,0.00,780.00,'mixto','pagada',NULL,'2026-12-07 21:52:00','2026-12-07 21:52:00'),(36,'V-202612-0036',18,13,NULL,'2026-12-06 17:09:00',440.00,20.00,0.00,420.00,'efectivo','pagada',NULL,'2026-12-06 23:09:00','2026-12-06 23:09:00'),(37,'V-202612-0037',25,13,NULL,'2026-12-05 16:43:00',270.00,0.00,0.00,270.00,'tarjeta','pagada',NULL,'2026-12-05 22:43:00','2026-12-05 22:43:00'),(38,'V-202612-0038',24,6,NULL,'2026-12-04 18:03:00',410.00,0.00,0.00,410.00,'transferencia','pagada',NULL,'2026-12-05 00:03:00','2026-12-05 00:03:00'),(39,'V-202612-0039',4,2,NULL,'2026-12-03 13:47:00',770.00,0.00,0.00,770.00,'efectivo','pagada',NULL,'2026-12-03 19:47:00','2026-12-03 19:47:00'),(40,'V-202612-0040',17,3,NULL,'2026-12-02 12:50:00',680.00,0.00,0.00,680.00,'tarjeta','pagada',NULL,'2026-12-02 18:50:00','2026-12-02 18:50:00'),(41,'V-202612-0041',5,7,NULL,'2026-12-01 12:14:00',870.00,0.00,0.00,870.00,'transferencia','pagada',NULL,'2026-12-01 18:14:00','2026-12-01 18:14:00'),(42,'V-202611-0042',17,9,NULL,'2026-11-30 11:50:00',635.00,0.00,0.00,635.00,'mixto','pagada',NULL,'2026-11-30 17:50:00','2026-11-30 17:50:00'),(43,'V-202611-0043',15,13,NULL,'2026-11-29 14:50:00',330.00,20.00,0.00,310.00,'efectivo','anulada','Anulada por error de digitación (prueba)','2026-11-29 20:50:00','2026-11-29 20:50:00'),(44,'V-202611-0044',21,2,NULL,'2026-11-28 16:35:00',95.00,0.00,0.00,95.00,'tarjeta','pagada',NULL,'2026-11-28 22:35:00','2026-11-28 22:35:00'),(45,'V-202611-0045',19,13,NULL,'2026-11-27 11:19:00',460.00,0.00,0.00,460.00,'transferencia','pagada',NULL,'2026-11-27 17:19:00','2026-11-27 17:19:00'),(46,'V-202611-0046',6,12,NULL,'2026-11-25 11:34:00',740.00,0.00,0.00,740.00,'efectivo','pagada',NULL,'2026-11-25 17:34:00','2026-11-25 17:34:00'),(47,'V-202611-0047',3,3,NULL,'2026-11-23 18:15:00',780.00,0.00,0.00,780.00,'tarjeta','pagada',NULL,'2026-11-24 00:15:00','2026-11-24 00:15:00'),(48,'V-202611-0048',15,12,NULL,'2026-11-21 11:58:00',1165.00,0.00,0.00,1165.00,'transferencia','pagada',NULL,'2026-11-21 17:58:00','2026-11-21 17:58:00'),(49,'V-202611-0049',21,7,NULL,'2026-11-19 09:27:00',750.00,0.00,0.00,750.00,'mixto','pagada',NULL,'2026-11-19 15:27:00','2026-11-19 15:27:00'),(50,'V-202611-0050',13,8,NULL,'2026-11-17 09:59:00',535.00,20.00,0.00,515.00,'efectivo','pagada',NULL,'2026-11-17 15:59:00','2026-11-17 15:59:00'),(51,'V-202611-0051',19,3,NULL,'2026-11-15 16:37:00',900.00,0.00,0.00,900.00,'tarjeta','pagada',NULL,'2026-11-15 22:37:00','2026-11-15 22:37:00'),(52,'V-202611-0052',18,11,NULL,'2026-11-13 11:36:00',310.00,0.00,0.00,310.00,'transferencia','pagada',NULL,'2026-11-13 17:36:00','2026-11-13 17:36:00'),(53,'V-202611-0053',12,5,NULL,'2026-11-11 14:08:00',795.00,0.00,0.00,795.00,'efectivo','pagada',NULL,'2026-11-11 20:08:00','2026-11-11 20:08:00'),(54,'V-202611-0054',22,4,NULL,'2026-11-09 09:52:00',505.00,0.00,0.00,505.00,'tarjeta','pagada',NULL,'2026-11-09 15:52:00','2026-11-09 15:52:00'),(55,'V-202611-0055',10,8,NULL,'2026-11-07 16:10:00',150.00,0.00,0.00,150.00,'transferencia','pagada',NULL,'2026-11-07 22:10:00','2026-11-07 22:10:00'),(56,'V-202611-0056',15,7,NULL,'2026-11-05 14:34:00',395.00,0.00,0.00,395.00,'mixto','pagada',NULL,'2026-11-05 20:34:00','2026-11-05 20:34:00'),(57,'V-202611-0057',22,8,NULL,'2026-11-03 12:32:00',900.00,20.00,0.00,880.00,'efectivo','pagada',NULL,'2026-11-03 18:32:00','2026-11-03 18:32:00'),(58,'V-202611-0058',23,13,NULL,'2026-11-01 16:45:00',700.00,0.00,0.00,700.00,'tarjeta','pagada',NULL,'2026-11-01 22:45:00','2026-11-01 22:45:00'),(59,'V-202610-0059',18,1,NULL,'2026-10-31 12:53:00',290.00,0.00,0.00,290.00,'transferencia','pagada',NULL,'2026-10-31 18:53:00','2026-10-31 18:53:00'),(60,'V-202610-0060',12,12,NULL,'2026-10-30 13:58:00',320.00,0.00,0.00,320.00,'efectivo','pagada',NULL,'2026-10-30 19:58:00','2026-10-30 19:58:00'),(61,'V-202610-0061',17,7,NULL,'2026-10-29 17:26:00',580.00,0.00,0.00,580.00,'tarjeta','pagada',NULL,'2026-10-29 23:26:00','2026-10-29 23:26:00'),(62,'V-202610-0062',8,6,NULL,'2026-10-28 09:32:00',900.00,0.00,0.00,900.00,'transferencia','pagada',NULL,'2026-10-28 15:32:00','2026-10-28 15:32:00'),(63,'V-202610-0063',24,6,NULL,'2026-10-27 15:42:00',150.00,0.00,0.00,150.00,'mixto','pagada',NULL,'2026-10-27 21:42:00','2026-10-27 21:42:00'),(64,'V-202610-0064',16,7,NULL,'2026-10-26 18:09:00',950.00,20.00,0.00,930.00,'efectivo','pagada',NULL,'2026-10-27 00:09:00','2026-10-27 00:09:00'),(65,'V-202610-0065',19,6,NULL,'2026-10-26 09:53:00',940.00,0.00,0.00,940.00,'tarjeta','pagada',NULL,'2026-10-26 15:53:00','2026-10-26 15:53:00');
/*!40000 ALTER TABLE `ventas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'tvp_estetica_spa'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-25  2:47:40
