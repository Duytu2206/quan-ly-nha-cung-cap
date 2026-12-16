-- MySQL dump 10.13  Distrib 8.0.45, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: supplier_db
-- ------------------------------------------------------
-- Server version	8.0.45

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
-- Current Database: `supplier_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `supplier_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `supplier_db`;

--
-- Table structure for table `supplier_categories`
--

DROP TABLE IF EXISTS `supplier_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_categories`
--

LOCK TABLES `supplier_categories` WRITE;
/*!40000 ALTER TABLE `supplier_categories` DISABLE KEYS */;
INSERT INTO `supplier_categories` VALUES (1,'Nguyên vật liệu','Cung cấp nguyên liệu thô cho sản xuất','2026-11-05 13:39:38'),(2,'Thiết bị điện tử','Máy tính, linh kiện, thiết bị văn phòng','2026-11-05 13:39:38'),(3,'Văn phòng phẩm','Giấy, bút, dụng cụ văn phòng','2026-11-05 13:39:38'),(4,'Vận chuyển - Logistics','Dịch vụ vận tải, kho bãi','2026-11-05 13:39:38'),(5,'Thực phẩm','Thực phẩm, đồ uống cho căng tin','2026-11-05 13:39:38');
/*!40000 ALTER TABLE `supplier_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_contacts`
--

DROP TABLE IF EXISTS `supplier_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_contacts` (
  `contact_id` int NOT NULL AUTO_INCREMENT,
  `supplier_id` int NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`contact_id`),
  KEY `fk_contacts_supplier` (`supplier_id`),
  CONSTRAINT `fk_contacts_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_contacts`
--

LOCK TABLES `supplier_contacts` WRITE;
/*!40000 ALTER TABLE `supplier_contacts` DISABLE KEYS */;
INSERT INTO `supplier_contacts` VALUES (1,1,'Lê Văn Cường','Trưởng phòng kinh doanh','cuong.lv@thephp.vn','0912345678',1),(2,1,'Phạm Thị Dung','Kế toán','dung.pt@thephp.vn','0912345679',0),(3,2,'Hoàng Minh Đức','Account Manager','duc.hm@thegioiso.vn','0987654321',1),(4,3,'Vũ Thị Hà','Nhân viên kinh doanh','ha.vt@vpphongha.vn','0903111222',1),(5,4,'Đỗ Quang Huy','Điều phối viên','huy.dq@nhanhviet.vn','0935666777',1),(6,5,'Ngô Thị Lan','Quản lý đơn hàng','lan.nt@sachxanh.vn','0977888999',1),(7,6,'Bùi Văn Long','Giám đốc','long.bv@phuongnam.vn','0918222333',1);
/*!40000 ALTER TABLE `supplier_contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_evaluations`
--

DROP TABLE IF EXISTS `supplier_evaluations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_evaluations` (
  `evaluation_id` int NOT NULL AUTO_INCREMENT,
  `supplier_id` int NOT NULL,
  `evaluation_date` date NOT NULL,
  `quality_score` tinyint NOT NULL,
  `delivery_score` tinyint NOT NULL,
  `service_score` tinyint NOT NULL,
  `overall_score` decimal(3,2) GENERATED ALWAYS AS (round((((`quality_score` + `delivery_score`) + `service_score`) / 3),2)) STORED,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `evaluated_by` int NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`evaluation_id`),
  UNIQUE KEY `uq_eval_once_per_day` (`supplier_id`,`evaluated_by`,`evaluation_date`),
  KEY `fk_eval_user` (`evaluated_by`),
  CONSTRAINT `fk_eval_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_eval_user` FOREIGN KEY (`evaluated_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_scores` CHECK (((`quality_score` between 1 and 5) and (`delivery_score` between 1 and 5) and (`service_score` between 1 and 5)))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_evaluations`
--

LOCK TABLES `supplier_evaluations` WRITE;
/*!40000 ALTER TABLE `supplier_evaluations` DISABLE KEYS */;
INSERT INTO `supplier_evaluations` (`evaluation_id`, `supplier_id`, `evaluation_date`, `quality_score`, `delivery_score`, `service_score`, `comment`, `evaluated_by`, `created_at`) VALUES (1,1,'2026-08-10',5,4,5,'Chất lượng thép tốt, giao đúng hẹn.',2,'2026-11-05 13:39:38'),(2,1,'2026-09-15',4,4,4,'Ổn định.',3,'2026-11-05 13:39:38'),(3,2,'2026-09-01',4,3,5,'Hàng tốt nhưng giao trễ 2 ngày.',2,'2026-11-05 13:39:38'),(4,3,'2026-09-05',4,5,4,NULL,3,'2026-11-05 13:39:38'),(5,4,'2026-09-20',3,4,3,'Thái độ tài xế cần cải thiện.',2,'2026-11-05 13:39:38'),(6,6,'2026-10-10',5,5,4,'Rất hài lòng.',1,'2026-11-05 13:39:38'),(7,7,'2026-06-01',1,2,1,'Hàng lỗi nhiều, đã đưa vào danh sách đen.',1,'2026-11-05 13:39:38');
/*!40000 ALTER TABLE `supplier_evaluations` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_eval_after_insert` AFTER INSERT ON `supplier_evaluations` FOR EACH ROW BEGIN
    UPDATE suppliers
       SET avg_rating = (SELECT COALESCE(ROUND(AVG(overall_score), 2), 0)
                           FROM supplier_evaluations WHERE supplier_id = NEW.supplier_id)
     WHERE supplier_id = NEW.supplier_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_eval_after_update` AFTER UPDATE ON `supplier_evaluations` FOR EACH ROW BEGIN
    UPDATE suppliers
       SET avg_rating = (SELECT COALESCE(ROUND(AVG(overall_score), 2), 0)
                           FROM supplier_evaluations WHERE supplier_id = NEW.supplier_id)
     WHERE supplier_id = NEW.supplier_id;
    
    IF OLD.supplier_id <> NEW.supplier_id THEN
        UPDATE suppliers
           SET avg_rating = (SELECT COALESCE(ROUND(AVG(overall_score), 2), 0)
                               FROM supplier_evaluations WHERE supplier_id = OLD.supplier_id)
         WHERE supplier_id = OLD.supplier_id;
    END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER `trg_eval_after_delete` AFTER DELETE ON `supplier_evaluations` FOR EACH ROW BEGIN
    UPDATE suppliers
       SET avg_rating = (SELECT COALESCE(ROUND(AVG(overall_score), 2), 0)
                           FROM supplier_evaluations WHERE supplier_id = OLD.supplier_id)
     WHERE supplier_id = OLD.supplier_id;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `supplier_id` int NOT NULL AUTO_INCREMENT,
  `supplier_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` int NOT NULL,
  `supplier_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tax_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `credit_limit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `avg_rating` decimal(3,2) NOT NULL DEFAULT '0.00',
  `status` enum('active','inactive','blacklisted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`supplier_id`),
  UNIQUE KEY `supplier_code` (`supplier_code`),
  UNIQUE KEY `tax_code` (`tax_code`),
  KEY `fk_suppliers_category` (`category_id`),
  KEY `idx_suppliers_name` (`supplier_name`),
  CONSTRAINT `fk_suppliers_category` FOREIGN KEY (`category_id`) REFERENCES `supplier_categories` (`category_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_credit_limit` CHECK ((`credit_limit` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'NCC001',1,'Công ty TNHH Thép Hòa Phát','0100100001','sales@thephp.vn','02438123456','KCN Phố Nối A, Hưng Yên',NULL,500000000.00,4.34,'active','2026-11-05 13:39:38','2026-11-05 13:39:38'),(2,'NCC002',2,'Công ty CP Thế Giới Số','0100100002','b2b@thegioiso.vn','02838111222','120 Lê Lợi, Q.1, TP.HCM',NULL,300000000.00,4.00,'active','2026-11-05 13:39:38','2026-11-05 13:39:38'),(3,'NCC003',3,'Văn phòng phẩm Hồng Hà','0100100003','kd@vpphongha.vn','02438999888','25 Lý Thường Kiệt, Hà Nội',NULL,50000000.00,4.33,'active','2026-11-05 13:39:38','2026-11-05 13:39:38'),(4,'NCC004',4,'Công ty Giao vận Nhanh Việt','0100100004','cs@nhanhviet.vn','19001234','88 Nguyễn Văn Linh, Đà Nẵng',NULL,150000000.00,3.33,'active','2026-11-05 13:39:38','2026-11-05 13:39:38'),(5,'NCC005',5,'Công ty Thực phẩm Sạch Xanh','0100100005','order@sachxanh.vn','02873001122','15 Phạm Văn Đồng, Thủ Đức',NULL,80000000.00,0.00,'inactive','2026-11-05 13:39:38','2026-11-05 13:39:38'),(6,'NCC006',2,'Công ty TNHH Linh kiện Phương Nam','0100100006','info@phuongnam.vn','02923777666','47 Hòa Bình, Cần Thơ',NULL,200000000.00,4.67,'active','2026-11-05 13:39:38','2026-11-05 13:39:38'),(7,'NCC007',1,'Công ty Nhựa Tiền Phong','0100100007','sale@nhuatp.vn','02253555444','Số 2 An Đà, Hải Phòng',NULL,250000000.00,1.33,'blacklisted','2026-11-05 13:39:38','2026-11-05 13:39:38');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supply_transactions`
--

DROP TABLE IF EXISTS `supply_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `supply_transactions` (
  `transaction_id` int NOT NULL AUTO_INCREMENT,
  `supplier_id` int NOT NULL,
  `invoice_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `transaction_date` date NOT NULL,
  `due_date` date NOT NULL,
  `total_amount` decimal(15,2) NOT NULL,
  `paid_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `remaining_amount` decimal(15,2) GENERATED ALWAYS AS ((`total_amount` - `paid_amount`)) STORED,
  `payment_status` varchar(10) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS ((case when (`paid_amount` = 0) then _utf8mb4'unpaid' when (`paid_amount` >= `total_amount`) then _utf8mb4'paid' else _utf8mb4'partial' end)) STORED,
  `invoice_file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `fk_trans_supplier` (`supplier_id`),
  KEY `fk_trans_user` (`created_by`),
  KEY `idx_trans_status` (`payment_status`),
  KEY `idx_trans_due` (`due_date`),
  CONSTRAINT `fk_trans_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trans_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_amounts` CHECK (((`total_amount` > 0) and (`paid_amount` >= 0) and (`paid_amount` <= `total_amount`))),
  CONSTRAINT `chk_dates` CHECK ((`due_date` >= `transaction_date`))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supply_transactions`
--

LOCK TABLES `supply_transactions` WRITE;
/*!40000 ALTER TABLE `supply_transactions` DISABLE KEYS */;
INSERT INTO `supply_transactions` (`transaction_id`, `supplier_id`, `invoice_number`, `transaction_date`, `due_date`, `total_amount`, `paid_amount`, `invoice_file_path`, `note`, `created_by`, `created_at`) VALUES (1,1,'HD2026-0001','2026-07-05','2026-08-05',120000000.00,120000000.00,NULL,'Thép cuộn đợt 1',1,'2026-11-05 13:39:38'),(2,1,'HD2026-0002','2026-08-12','2026-09-12',95000000.00,40000000.00,NULL,'Thép tấm',2,'2026-11-05 13:39:38'),(3,2,'HD2026-0003','2026-08-20','2026-09-20',65500000.00,0.00,NULL,'20 laptop văn phòng',2,'2026-11-05 13:39:38'),(4,3,'HD2026-0004','2026-09-01','2026-10-01',8750000.00,8750000.00,NULL,'Văn phòng phẩm quý 3',3,'2026-11-05 13:39:38'),(5,4,'HD2026-0005','2026-09-10','2026-11-10',32000000.00,10000000.00,NULL,'Vận chuyển hàng miền Trung',2,'2026-11-05 13:39:38'),(6,6,'HD2026-0006','2026-10-02','2026-11-30',47800000.00,0.00,NULL,'Linh kiện máy chủ',3,'2026-11-05 13:39:38'),(7,2,'HD2026-0007','2026-10-15','2026-11-15',12300000.00,12300000.00,NULL,'Màn hình 24 inch',1,'2026-11-05 13:39:38');
/*!40000 ALTER TABLE `supply_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` enum('admin','staff') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'admin','$2y$12$s0l.xRRI82LmBnmUOcHfke68Z2Uz2fZUfZ92ft3jHybLYMGSTmDFC','Quản trị viên','admin@ncc.vn','admin',1,'2026-11-05 13:39:38'),(2,'nhanvien1','$2y$12$mpfHJwJd5GB.5OcBlnHl.eFJqAU/CnJcFQHat3CmuVsTHa9v3jrGO','Nguyễn Văn An','an.nv@ncc.vn','staff',1,'2026-11-05 13:39:38'),(3,'nhanvien2','plain:123456','Trần Thị Bình','binh.tt@ncc.vn','staff',1,'2026-11-05 13:39:38');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `v_supplier_debt`
--

DROP TABLE IF EXISTS `v_supplier_debt`;
/*!50001 DROP VIEW IF EXISTS `v_supplier_debt`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_supplier_debt` AS SELECT 
 1 AS `supplier_id`,
 1 AS `supplier_code`,
 1 AS `supplier_name`,
 1 AS `credit_limit`,
 1 AS `total_transactions`,
 1 AS `total_amount`,
 1 AS `paid_amount`,
 1 AS `debt_amount`*/;
SET character_set_client = @saved_cs_client;

--
-- Dumping routines for database 'supplier_db'
--

--
-- Current Database: `supplier_db`
--

USE `supplier_db`;

--
-- Final view structure for view `v_supplier_debt`
--

/*!50001 DROP VIEW IF EXISTS `v_supplier_debt`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_supplier_debt` AS select `s`.`supplier_id` AS `supplier_id`,`s`.`supplier_code` AS `supplier_code`,`s`.`supplier_name` AS `supplier_name`,`s`.`credit_limit` AS `credit_limit`,count(`t`.`transaction_id`) AS `total_transactions`,coalesce(sum(`t`.`total_amount`),0) AS `total_amount`,coalesce(sum(`t`.`paid_amount`),0) AS `paid_amount`,coalesce(sum(`t`.`remaining_amount`),0) AS `debt_amount` from (`suppliers` `s` left join `supply_transactions` `t` on((`t`.`supplier_id` = `s`.`supplier_id`))) group by `s`.`supplier_id`,`s`.`supplier_code`,`s`.`supplier_name`,`s`.`credit_limit` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-05 14:04:38
