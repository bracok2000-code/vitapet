-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: vitapet_db
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Table structure for table `banos`
--

DROP TABLE IF EXISTS `banos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `banos` (
  `id_bano` int(11) NOT NULL AUTO_INCREMENT,
  `id_mascota` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `producto` varchar(100) NOT NULL,
  `observaciones` text NOT NULL,
  PRIMARY KEY (`id_bano`),
  KEY `banos_fk1` (`id_mascota`),
  CONSTRAINT `banos_fk1` FOREIGN KEY (`id_mascota`) REFERENCES `mascotas` (`id_mascota`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `banos`
--

LOCK TABLES `banos` WRITE;
/*!40000 ALTER TABLE `banos` DISABLE KEYS */;
INSERT INTO `banos` VALUES (1,1,'2025-04-01','Shampoo antipulgas','Baño completo sin complicaciones'),(2,2,'2025-04-05','Shampoo hidratante','Piel seca, se recomienda repetir'),(3,1,'2025-04-20','Shampoo antipulgas','Mantenimiento mensual'),(4,4,'2025-04-10','Shampoo para gatos','Se mostró inquieto durante el baño'),(5,5,'2025-04-12','Limpieza en seco','Solo limpieza superficial'),(6,6,'2025-04-18','Shampoo medicado','Tratamiento por dermatitis');
/*!40000 ALTER TABLE `banos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cuidadores`
--

DROP TABLE IF EXISTS `cuidadores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cuidadores` (
  `id_cuidador` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `id_mascota` int(11) NOT NULL,
  `permisos` varchar(100) NOT NULL,
  PRIMARY KEY (`id_cuidador`),
  KEY `cuidadores_fk1` (`id_usuario`),
  KEY `cuidadores_fk2` (`id_mascota`),
  CONSTRAINT `cuidadores_fk1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `cuidadores_fk2` FOREIGN KEY (`id_mascota`) REFERENCES `mascotas` (`id_mascota`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cuidadores`
--

LOCK TABLES `cuidadores` WRITE;
/*!40000 ALTER TABLE `cuidadores` DISABLE KEYS */;
INSERT INTO `cuidadores` VALUES (1,2,1,'ver, editar'),(2,2,3,'ver'),(3,1,4,'ver, editar, eliminar'),(4,3,2,'ver'),(5,1,5,'ver, editar');
/*!40000 ALTER TABLE `cuidadores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historial_medico`
--

DROP TABLE IF EXISTS `historial_medico`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historial_medico` (
  `id_historial` int(11) NOT NULL AUTO_INCREMENT,
  `id_mascota` int(11) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `tipo` varchar(50) NOT NULL,
  `descripcion` text NOT NULL,
  `diagnostico` text NOT NULL,
  `tratamiento` text NOT NULL,
  `veterinario` varchar(100) NOT NULL,
  `archivo` varchar(255) NOT NULL,
  `peso` decimal(5,2) NOT NULL,
  PRIMARY KEY (`id_historial`),
  KEY `Historial_medico_fk1` (`id_mascota`),
  CONSTRAINT `Historial_medico_fk1` FOREIGN KEY (`id_mascota`) REFERENCES `mascotas` (`id_mascota`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historial_medico`
--

LOCK TABLES `historial_medico` WRITE;
/*!40000 ALTER TABLE `historial_medico` DISABLE KEYS */;
INSERT INTO `historial_medico` VALUES (1,1,'2025-01-10 15:30:00','CONSULTA','REVISIÓN GENERAL','SALUD ESTABLE','NINGUNO','DR. LOPEZ','/docs/mono_1.pdf',30.00),(2,2,'2025-02-15 14:00:00','CONTROL','CONTROL DE CRECIMIENTO','ESTADO SALUDABLE','NINGUNO','DRA. MARTINEZ','/docs/nena_1.pdf',25.40),(3,1,'2025-03-05 21:20:00','CONSULTA','FALTA DE APETITO','PARASITOS INTESTINALES','DESPARASITACION','DR. TORRES','/docs/mono_2.pdf',29.80),(4,4,'2025-03-20 19:00:00','CONSULTA','CAIDE DE PELO','DERMATITIS LEVE','SHAMPOO MEDICADO','DRA. GOMEZ','/docs/nene_1.pdf',7.20),(5,5,'2025-04-01 16:15:00','EMERGENCIA','BAJO ESTADO DE ANIMO','INFECCION DIGESTIVA','ANTIBIOTICOS','DR. LOPEZ','/docs/peluche_1.pdf',5.30);
/*!40000 ALTER TABLE `historial_medico` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mascotas`
--

DROP TABLE IF EXISTS `mascotas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mascotas` (
  `id_mascota` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `especie` enum('perro','gato','ave') NOT NULL,
  `id_raza` int(11) NOT NULL,
  `sexo` enum('macho','hembra') NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `peso` decimal(5,2) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_mascota`),
  KEY `Mascotas_fk1` (`id_usuario`),
  KEY `Mascotas_fk4` (`id_raza`),
  CONSTRAINT `Mascotas_fk1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  CONSTRAINT `Mascotas_fk4` FOREIGN KEY (`id_raza`) REFERENCES `razas` (`id_raza`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mascotas`
--

LOCK TABLES `mascotas` WRITE;
/*!40000 ALTER TABLE `mascotas` DISABLE KEYS */;
INSERT INTO `mascotas` VALUES (1,1,'MONO','perro',9,'macho','2019-06-13',30.00,'/file/1234.png'),(2,1,'NENA','perro',9,'hembra','2024-01-25',25.40,'/file/76543.png'),(3,3,'JEYCOB','perro',9,'macho','0000-00-00',0.00,'/file/83749.jpg'),(4,2,'ÑEÑE','gato',3,'macho','0000-00-00',7.00,'/file/325162.png'),(5,2,'PELUCHE','ave',8,'macho','0000-00-00',5.00,'/file/83749.png'),(6,1,'MIA','perro',1,'hembra','2018-01-07',0.00,'/file/982347.png'),(7,2,'ALAIA','perro',1,'hembra','0000-00-00',0.00,NULL),(8,2,'EROS','gato',4,'macho','0000-00-00',0.00,NULL);
/*!40000 ALTER TABLE `mascotas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notificaciones`
--

DROP TABLE IF EXISTS `notificaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notificaciones` (
  `id_notificacion` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `titulo` varchar(100) NOT NULL,
  `mensaje` text NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `leido` tinyint(1) NOT NULL,
  `fecha` datetime NOT NULL,
  PRIMARY KEY (`id_notificacion`),
  KEY `Notificaciones_fk1` (`id_usuario`),
  CONSTRAINT `Notificaciones_fk1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notificaciones`
--

LOCK TABLES `notificaciones` WRITE;
/*!40000 ALTER TABLE `notificaciones` DISABLE KEYS */;
INSERT INTO `notificaciones` VALUES (1,1,'Vacuna próxima','La vacuna de Mono está programada para mañana','recordatorio',0,'2025-05-09 18:00:00'),(2,2,'Baño programado','Nena tiene un baño programado hoy','recordatorio',1,'2025-05-01 09:00:00'),(3,2,'Nuevo tip disponible','Se ha agregado un nuevo tip sobre cuidado de gatos','sistema',0,'2025-04-28 12:30:00'),(4,3,'Cuenta desactivada','Tu cuenta ha sido desactivada temporalmente','sistema',0,'2025-04-20 15:45:00');
/*!40000 ALTER TABLE `notificaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `razas`
--

DROP TABLE IF EXISTS `razas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `razas` (
  `id_raza` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `especie` varchar(50) NOT NULL,
  PRIMARY KEY (`id_raza`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `razas`
--

LOCK TABLES `razas` WRITE;
/*!40000 ALTER TABLE `razas` DISABLE KEYS */;
INSERT INTO `razas` VALUES (1,'Labrador Retriever','perro'),(2,'Pastor Alemán','perro'),(3,'Poodle','perro'),(4,'Siamés','gato'),(5,'Persa','gato'),(6,'Bengalí','gato'),(7,'Periquito','ave'),(8,'Canario','ave'),(9,'Criollo','perro');
/*!40000 ALTER TABLE `razas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recordatorios`
--

DROP TABLE IF EXISTS `recordatorios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recordatorios` (
  `id_recordatorio` int(11) NOT NULL AUTO_INCREMENT,
  `id_mascota` int(11) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `fecha` datetime NOT NULL,
  `repeticion` varchar(50) NOT NULL,
  `notificar_email` tinyint(1) NOT NULL,
  `notificar_push` tinyint(1) NOT NULL,
  `estado` tinyint(1) NOT NULL,
  PRIMARY KEY (`id_recordatorio`),
  KEY `Recordatorios_fk1` (`id_mascota`),
  CONSTRAINT `Recordatorios_fk1` FOREIGN KEY (`id_mascota`) REFERENCES `mascotas` (`id_mascota`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recordatorios`
--

LOCK TABLES `recordatorios` WRITE;
/*!40000 ALTER TABLE `recordatorios` DISABLE KEYS */;
INSERT INTO `recordatorios` VALUES (1,1,'VACUNA','2025-05-10 09:00:00','ANUAL',1,1,1),(2,2,'BAÑO','2025-05-01 10:30:00','CADA 15 DIAS',0,1,1),(3,4,'MEDICAMENTO','2025-04-25 08:00:00','DIARIO',1,1,1),(4,1,'PESO','2025-05-15 07:00:00','MENSUAL',0,1,1);
/*!40000 ALTER TABLE `recordatorios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tips_enfermedades`
--

DROP TABLE IF EXISTS `tips_enfermedades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tips_enfermedades` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(100) NOT NULL,
  `descripcion` text NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `fecha_publicacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tips_enfermedades`
--

LOCK TABLES `tips_enfermedades` WRITE;
/*!40000 ALTER TABLE `tips_enfermedades` DISABLE KEYS */;
INSERT INTO `tips_enfermedades` VALUES (1,'Importancia de la hidratación','Asegúrate de que tu mascota siempre tenga acceso a agua limpia y fresca.','tip','2025-04-10 14:00:00'),(2,'Baño adecuado en perros','No bañes a tu perro con demasiada frecuencia, puede afectar su piel.','tip','2025-04-12 16:30:00'),(3,'Parvovirus canino','Enfermedad viral grave que afecta principalmente a cachorros.','enfermedad','2025-04-15 19:00:00'),(4,'Infección respiratoria en gatos','Puede causar estornudos, secreción nasal y dificultad para respirar.','enfermedad','2025-04-18 21:45:00');
/*!40000 ALTER TABLE `tips_enfermedades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_completo` varchar(100) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `rol` enum('admin','propietario') NOT NULL,
  `estado` tinyint(1) NOT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `correo` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'BRAYHAN RAFAEL CARCAMO OSUNA','bryancar133@gmail.com','Bqwert1*','admin',1,'2026-05-21 02:43:48'),(2,'CAROLINA OSUNA RODRIGUEZ','carolayosuna@outlook.com','Osuna2000#','propietario',1,'2026-05-21 02:43:48'),(3,'RAFAEL CARCAMO','rafacar2000@hotmal.com','rafaCarca1979.','propietario',0,'2026-05-21 02:43:48'),(4,'Prueba VitaPet','prueba.vitapet@test.com','$2y$10$3JTF0/yxYaYClo8DoqyUGOzZ11TIgUwY56Lr5/ko208icm5Bst2VK','propietario',1,'2026-11-22 02:03:28');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vacunas`
--

DROP TABLE IF EXISTS `vacunas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vacunas` (
  `id_vacuna` int(11) NOT NULL AUTO_INCREMENT,
  `id_mascota` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `fecha_aplicacion` date NOT NULL,
  `proxima_dosis` date NOT NULL,
  `observaciones` text NOT NULL,
  PRIMARY KEY (`id_vacuna`),
  KEY `Vacunas_fk1` (`id_mascota`),
  CONSTRAINT `Vacunas_fk1` FOREIGN KEY (`id_mascota`) REFERENCES `mascotas` (`id_mascota`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vacunas`
--

LOCK TABLES `vacunas` WRITE;
/*!40000 ALTER TABLE `vacunas` DISABLE KEYS */;
INSERT INTO `vacunas` VALUES (1,1,'Rabia','2025-01-10','2026-01-10','Aplicada sin complicaciones'),(2,2,'Moquillo','2025-02-15','2025-08-15','Primera dosis, requiere refuerzo'),(3,4,'Triple felina','2025-03-20','2026-03-20','Vacuna anual, mascota estable'),(4,1,'Rabia','2025-01-10','2026-01-10','Aplicada sin complicaciones'),(5,2,'Moquillo','2025-02-15','2025-08-15','Primera dosis, requiere refuerzo'),(6,4,'Triple felina','2025-03-20','2026-03-20','Vacuna anual, mascota estable');
/*!40000 ALTER TABLE `vacunas` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-06 20:06:40
