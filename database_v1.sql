-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for score_system
DROP DATABASE IF EXISTS `score_system`;
CREATE DATABASE IF NOT EXISTS `score_system` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `score_system`;

-- Dumping structure for table score_system.alert_rules
DROP TABLE IF EXISTS `alert_rules`;
CREATE TABLE IF NOT EXISTS `alert_rules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `trigger_type` enum('score_drop','risk_threshold','milestone_overdue','dependency_overdue') COLLATE utf8mb4_unicode_ci NOT NULL,
  `threshold_value` decimal(10,2) DEFAULT NULL,
  `condition_type` enum('gt','lt','eq','gte','lte') COLLATE utf8mb4_unicode_ci DEFAULT 'lt',
  `notification_to` json DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `organization_id` (`organization_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `alert_rules_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `alert_rules_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.alert_rules: ~0 rows (approximately)

-- Dumping structure for table score_system.attendance
DROP TABLE IF EXISTS `attendance`;
CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int NOT NULL,
  `class_id` int NOT NULL,
  `date` date NOT NULL,
  `status` enum('present','absent','late','excused') COLLATE utf8mb4_unicode_ci DEFAULT 'present',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `recorded_by` int DEFAULT NULL,
  `recorded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_attendance` (`student_id`,`class_id`,`date`),
  KEY `class_id` (`class_id`),
  KEY `recorded_by` (`recorded_by`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.attendance: ~0 rows (approximately)

-- Dumping structure for table score_system.classes
DROP TABLE IF EXISTS `classes`;
CREATE TABLE IF NOT EXISTS `classes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `teacher_id` int DEFAULT NULL,
  `room` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `schedule` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `academic_year` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `semester` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `teacher_id` (`teacher_id`),
  KEY `idx_classes_org` (`organization_id`),
  CONSTRAINT `classes_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  CONSTRAINT `classes_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.classes: ~2 rows (approximately)
REPLACE INTO `classes` (`id`, `organization_id`, `name`, `code`, `description`, `teacher_id`, `room`, `schedule`, `academic_year`, `semester`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Class A', 'CLS001', NULL, 1, NULL, NULL, NULL, NULL, 1, '2026-04-01 15:41:23', '2026-04-01 15:41:23'),
	(2, 1, 'NIN VANNSAN', '001', 'dfsd', 1, '101', '', '', '1', 1, '2026-04-01 15:51:45', '2026-04-01 15:51:45'),
	(3, 1, 'socheata', '111', 'dsfds', 1, 'sfd', 'sdf', '', '', 1, '2026-04-01 15:58:48', '2026-04-01 15:58:48');

-- Dumping structure for table score_system.class_students
DROP TABLE IF EXISTS `class_students`;
CREATE TABLE IF NOT EXISTS `class_students` (
  `id` int NOT NULL AUTO_INCREMENT,
  `class_id` int NOT NULL,
  `student_id` int NOT NULL,
  `enrolled_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('active','completed','dropped') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_class_student` (`class_id`,`student_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `class_students_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_students_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.class_students: ~0 rows (approximately)
REPLACE INTO `class_students` (`id`, `class_id`, `student_id`, `enrolled_at`, `status`) VALUES
	(1, 1, 1, '2026-04-01 15:41:24', 'active'),
	(2, 1, 2, '2026-04-01 16:54:28', 'active');

-- Dumping structure for table score_system.class_timetable
DROP TABLE IF EXISTS `class_timetable`;
CREATE TABLE IF NOT EXISTS `class_timetable` (
  `id` int NOT NULL AUTO_INCREMENT,
  `class_id` int NOT NULL,
  `subject` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `teacher_id` int DEFAULT NULL,
  `room` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `academic_year` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `semester` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_schedule` (`class_id`,`day_of_week`,`start_time`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `class_timetable_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_timetable_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.class_timetable: ~0 rows (approximately)
REPLACE INTO `class_timetable` (`id`, `class_id`, `subject`, `day_of_week`, `start_time`, `end_time`, `teacher_id`, `room`, `academic_year`, `semester`, `is_active`, `created_at`) VALUES
	(1, 1, 'Mathematics', 'monday', '01:01:00', '16:01:00', NULL, '101', '2025-2026', '2', 1, '2026-04-01 17:02:15');

-- Dumping structure for table score_system.dependencies
DROP TABLE IF EXISTS `dependencies`;
CREATE TABLE IF NOT EXISTS `dependencies` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `depends_on_project_id` int NOT NULL,
  `dependency_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'blocks',
  `status` enum('active','resolved') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `depends_on_project_id` (`depends_on_project_id`),
  CONSTRAINT `dependencies_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `dependencies_ibfk_2` FOREIGN KEY (`depends_on_project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.dependencies: ~0 rows (approximately)

-- Dumping structure for table score_system.grades
DROP TABLE IF EXISTS `grades`;
CREATE TABLE IF NOT EXISTS `grades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `student_id` int DEFAULT NULL,
  `class_id` int DEFAULT NULL,
  `academic_year` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `semester` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `score_type` enum('homework','quiz','midterm','final','project','participation') COLLATE utf8mb4_unicode_ci DEFAULT 'homework',
  `score` decimal(5,2) DEFAULT NULL,
  `max_score` decimal(5,2) DEFAULT '100.00',
  `weight` decimal(5,2) DEFAULT '1.00',
  `graded_by` int DEFAULT NULL,
  `graded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `is_deleted` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  KEY `idx_grades_student` (`student_id`),
  CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  CONSTRAINT `grades_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.grades: ~1 rows (approximately)
REPLACE INTO `grades` (`id`, `student_id`, `class_id`, `academic_year`, `semester`, `subject`, `score_type`, `score`, `max_score`, `weight`, `graded_by`, `graded_at`, `notes`, `is_deleted`) VALUES
	(1, 1, 1, NULL, NULL, 'Math', 'homework', 90.00, 100.00, 1.00, NULL, '2026-04-01 15:41:23', NULL, 0),
	(2, 1, 1, '2025-2026', '1', 'Mathematics', 'quiz', 87.00, 100.00, 1.00, 1, '2026-04-01 16:49:07', 'score_page_test_1775062145', 1),
	(3, 2, 1, '2025-2026', '1', 'Mathematics', 'quiz', 10.00, 100.00, 1.00, 3, '2026-04-01 16:56:32', '', 0),
	(4, 1, 1, '2025-2026', '1', 'Mathematics', 'quiz', 91.00, 100.00, 1.00, 1, '2026-04-01 16:58:20', 'score_remove_fields_1775062697', 1),
	(5, 1, 1, '2025-2026', '1', 'Mathematics', 'quiz', 95.00, 100.00, 1.00, 1, '2026-04-01 17:06:41', 'edit_score_updated', 1);

-- Dumping structure for table score_system.grade_categories
DROP TABLE IF EXISTS `grade_categories`;
CREATE TABLE IF NOT EXISTS `grade_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `class_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `weight` decimal(5,2) DEFAULT '1.00',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `class_id` (`class_id`),
  CONSTRAINT `grade_categories_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.grade_categories: ~0 rows (approximately)

-- Dumping structure for table score_system.metric_checkins
DROP TABLE IF EXISTS `metric_checkins`;
CREATE TABLE IF NOT EXISTS `metric_checkins` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `metric_id` int NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `value` decimal(10,2) DEFAULT '0.00',
  `max_value` decimal(10,2) DEFAULT '100.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_metric_checkin` (`project_id`,`metric_id`,`period_start`),
  KEY `metric_id` (`metric_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `metric_checkins_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `metric_checkins_ibfk_2` FOREIGN KEY (`metric_id`) REFERENCES `scorecard_metrics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `metric_checkins_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.metric_checkins: ~0 rows (approximately)

-- Dumping structure for table score_system.milestones
DROP TABLE IF EXISTS `milestones`;
CREATE TABLE IF NOT EXISTS `milestones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `due_date` date DEFAULT NULL,
  `status` enum('pending','in_progress','completed','overdue') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `milestones_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.milestones: ~0 rows (approximately)

-- Dumping structure for table score_system.notifications
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `type` enum('info','warning','error','success') COLLATE utf8mb4_unicode_ci DEFAULT 'info',
  `link` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `read_by` int DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.notifications: ~0 rows (approximately)

-- Dumping structure for table score_system.organizations
DROP TABLE IF EXISTS `organizations`;
CREATE TABLE IF NOT EXISTS `organizations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.organizations: ~0 rows (approximately)
REPLACE INTO `organizations` (`id`, `name`, `code`, `description`, `logo`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'Default Org', 'ORG1', NULL, NULL, 1, '2026-04-01 15:21:28', '2026-04-01 15:21:28');

-- Dumping structure for table score_system.projects
DROP TABLE IF EXISTS `projects`;
CREATE TABLE IF NOT EXISTS `projects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_id` int NOT NULL,
  `name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `owner_id` int NOT NULL,
  `status` enum('planning','active','completed','on_hold','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'planning',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `budget` decimal(12,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_archived` tinyint(1) DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `priority` enum('low','medium','high','critical') COLLATE utf8mb4_unicode_ci DEFAULT 'medium',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `organization_id` (`organization_id`),
  KEY `owner_id` (`owner_id`),
  CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`),
  CONSTRAINT `projects_ibfk_2` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.projects: ~0 rows (approximately)

-- Dumping structure for table score_system.project_scorecards
DROP TABLE IF EXISTS `project_scorecards`;
CREATE TABLE IF NOT EXISTS `project_scorecards` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `template_id` int NOT NULL,
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `template_id` (`template_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `project_scorecards_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_scorecards_ibfk_2` FOREIGN KEY (`template_id`) REFERENCES `scorecard_templates` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_scorecards_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.project_scorecards: ~0 rows (approximately)

-- Dumping structure for table score_system.project_scores
DROP TABLE IF EXISTS `project_scores`;
CREATE TABLE IF NOT EXISTS `project_scores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `period_start` date DEFAULT NULL,
  `overall_score` decimal(5,2) DEFAULT NULL,
  `score_details` json DEFAULT NULL,
  `calculated_by` int DEFAULT NULL,
  `rag_status` enum('green','amber','red') COLLATE utf8mb4_unicode_ci DEFAULT 'green',
  `period_end` date DEFAULT NULL,
  `schedule_score` decimal(5,2) DEFAULT NULL,
  `quality_score` decimal(5,2) DEFAULT NULL,
  `risk_score` decimal(5,2) DEFAULT NULL,
  `scope_score` decimal(5,2) DEFAULT NULL,
  `stakeholder_score` decimal(5,2) DEFAULT NULL,
  `score_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_project_scores_project` (`project_id`),
  CONSTRAINT `project_scores_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.project_scores: ~0 rows (approximately)

-- Dumping structure for table score_system.project_team
DROP TABLE IF EXISTS `project_team`;
CREATE TABLE IF NOT EXISTS `project_team` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `user_id` int NOT NULL,
  `role` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'Member',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_project_user` (`project_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `project_team_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_team_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.project_team: ~0 rows (approximately)

-- Dumping structure for table score_system.risks
DROP TABLE IF EXISTS `risks`;
CREATE TABLE IF NOT EXISTS `risks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `severity` enum('low','medium','high','critical') COLLATE utf8mb4_unicode_ci DEFAULT 'medium',
  `probability` enum('low','medium','high') COLLATE utf8mb4_unicode_ci DEFAULT 'medium',
  `impact` enum('low','medium','high') COLLATE utf8mb4_unicode_ci DEFAULT 'medium',
  `mitigation_strategy` text COLLATE utf8mb4_unicode_ci,
  `owner_id` int DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `status` enum('identified','mitigating','resolved','closed') COLLATE utf8mb4_unicode_ci DEFAULT 'identified',
  `check` enum('open','mitigated','closed') COLLATE utf8mb4_unicode_ci DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  KEY `owner_id` (`owner_id`),
  CONSTRAINT `risks_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `risks_ibfk_2` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.risks: ~0 rows (approximately)

-- Dumping structure for table score_system.risk_rules
DROP TABLE IF EXISTS `risk_rules`;
CREATE TABLE IF NOT EXISTS `risk_rules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_id` int NOT NULL,
  `rule_type` enum('low_score','low_attendance') COLLATE utf8mb4_unicode_ci NOT NULL,
  `threshold_value` decimal(10,2) NOT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `organization_id` (`organization_id`),
  CONSTRAINT `risk_rules_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.risk_rules: ~0 rows (approximately)

-- Dumping structure for table score_system.scorecards
DROP TABLE IF EXISTS `scorecards`;
CREATE TABLE IF NOT EXISTS `scorecards` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `overall_score` decimal(5,2) DEFAULT NULL,
  `rag_status` enum('green','amber','red') COLLATE utf8mb4_unicode_ci DEFAULT 'green',
  `last_updated` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `scorecards_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.scorecards: ~0 rows (approximately)

-- Dumping structure for table score_system.scorecard_metrics
DROP TABLE IF EXISTS `scorecard_metrics`;
CREATE TABLE IF NOT EXISTS `scorecard_metrics` (
  `id` int NOT NULL AUTO_INCREMENT,
  `template_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'general',
  `metric_type` enum('numeric','percentage','boolean','text') COLLATE utf8mb4_unicode_ci DEFAULT 'numeric',
  `target_value` decimal(10,2) DEFAULT NULL,
  `min_value` decimal(10,2) DEFAULT '0.00',
  `max_value` decimal(10,2) DEFAULT '100.00',
  `display_order` int DEFAULT '0',
  `weight` decimal(5,2) DEFAULT '1.00',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `template_id` (`template_id`),
  CONSTRAINT `scorecard_metrics_ibfk_1` FOREIGN KEY (`template_id`) REFERENCES `scorecard_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.scorecard_metrics: ~5 rows (approximately)
REPLACE INTO `scorecard_metrics` (`id`, `template_id`, `name`, `description`, `category`, `metric_type`, `target_value`, `min_value`, `max_value`, `display_order`, `weight`, `is_active`, `created_at`) VALUES
	(1, 1, 'Schedule Health', NULL, 'schedule', 'percentage', 100.00, 0.00, 100.00, 1, 1.00, 1, '2026-04-01 15:41:24'),
	(2, 1, 'Quality Health', NULL, 'quality', 'percentage', 100.00, 0.00, 100.00, 2, 1.00, 1, '2026-04-01 15:41:24'),
	(3, 1, 'Risk Health', NULL, 'risk', 'percentage', 100.00, 0.00, 100.00, 3, 1.00, 1, '2026-04-01 15:41:24'),
	(4, 1, 'Scope Health', NULL, 'scope', 'percentage', 100.00, 0.00, 100.00, 4, 1.00, 1, '2026-04-01 15:41:24'),
	(5, 1, 'Stakeholder Health', NULL, 'stakeholder', 'percentage', 100.00, 0.00, 100.00, 5, 1.00, 1, '2026-04-01 15:41:24'),
	(6, 2, 'Schedule Health', NULL, 'schedule', 'percentage', 100.00, 0.00, 100.00, 1, 1.00, 1, '2026-04-01 16:07:57'),
	(7, 2, 'Quality Health', NULL, 'quality', 'percentage', 100.00, 0.00, 100.00, 2, 1.00, 1, '2026-04-01 16:07:57'),
	(8, 2, 'Risk Health', NULL, 'risk', 'percentage', 100.00, 0.00, 100.00, 3, 1.00, 1, '2026-04-01 16:07:57'),
	(9, 2, 'Scope Health', NULL, 'scope', 'percentage', 100.00, 0.00, 100.00, 4, 1.00, 1, '2026-04-01 16:07:57'),
	(10, 2, 'Stakeholder Health', NULL, 'stakeholder', 'percentage', 100.00, 0.00, 100.00, 5, 1.00, 1, '2026-04-01 16:07:57'),
	(11, 3, 'Schedule Health', NULL, 'schedule', 'percentage', 100.00, 0.00, 100.00, 1, 1.00, 1, '2026-04-01 16:08:01'),
	(12, 3, 'Quality Health', NULL, 'quality', 'percentage', 100.00, 0.00, 100.00, 2, 1.00, 1, '2026-04-01 16:08:02'),
	(13, 3, 'Risk Health', NULL, 'risk', 'percentage', 100.00, 0.00, 100.00, 3, 1.00, 1, '2026-04-01 16:08:02'),
	(14, 3, 'Scope Health', NULL, 'scope', 'percentage', 100.00, 0.00, 100.00, 4, 1.00, 1, '2026-04-01 16:08:02'),
	(15, 3, 'Stakeholder Health', NULL, 'stakeholder', 'percentage', 100.00, 0.00, 100.00, 5, 1.00, 1, '2026-04-01 16:08:02');

-- Dumping structure for table score_system.scorecard_templates
DROP TABLE IF EXISTS `scorecard_templates`;
CREATE TABLE IF NOT EXISTS `scorecard_templates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `template_data` json DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `organization_id` (`organization_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `scorecard_templates_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `scorecard_templates_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.scorecard_templates: ~0 rows (approximately)
REPLACE INTO `scorecard_templates` (`id`, `organization_id`, `name`, `description`, `template_data`, `is_default`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Default Template', 'Default scoring template', NULL, 0, 1, 1, '2026-04-01 15:39:53', '2026-04-01 16:07:28'),
	(2, 1, 'NIN VANNSAN', 'gdfgfd', NULL, 0, 1, 1, '2026-04-01 16:07:28', '2026-04-01 16:07:57'),
	(3, 1, 'NIN VANNSAN', 'gdfgfd', NULL, 1, 1, 1, '2026-04-01 16:07:57', '2026-04-01 16:07:57');

-- Dumping structure for table score_system.settings
DROP TABLE IF EXISTS `settings`;
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_id` int NOT NULL,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci,
  `updated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_org_setting` (`organization_id`,`setting_key`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `settings_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `settings_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.settings: ~0 rows (approximately)

-- Dumping structure for table score_system.students
DROP TABLE IF EXISTS `students`;
CREATE TABLE IF NOT EXISTS `students` (
  `id` int NOT NULL AUTO_INCREMENT,
  `organization_id` int NOT NULL,
  `student_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') COLLATE utf8mb4_unicode_ci DEFAULT 'male',
  `address` text COLLATE utf8mb4_unicode_ci,
  `guardian_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guardian_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_code` (`student_code`),
  KEY `organization_id` (`organization_id`),
  CONSTRAINT `students_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.students: ~0 rows (approximately)
REPLACE INTO `students` (`id`, `organization_id`, `student_code`, `first_name`, `last_name`, `email`, `phone`, `date_of_birth`, `gender`, `address`, `guardian_name`, `guardian_phone`, `password_hash`, `avatar`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 1, 'ST001', 'John', 'Doe', NULL, NULL, NULL, 'male', NULL, 'Jane Doe', NULL, '$2y$10$ODMOFssLhMSKqVxaKdkU9.pWbK8doyi5x1PUHt7AE2GI26Bg2wlum', NULL, 1, '2026-04-01 15:21:28', '2026-04-01 17:13:31'),
	(2, 1, '002', 'socheata11', 'socheata', 'ta@gmail.com', '', '2026-03-29', 'female', '', '', '', '$2y$10$iKeJ6MnqPC9WPXqT0PhVDObOpnxkiQ4J3iaG6T6luNYSmG1uyZxOS', NULL, 1, '2026-04-01 16:04:43', '2026-04-01 16:05:03');

-- Dumping structure for table score_system.timetable
DROP TABLE IF EXISTS `timetable`;
CREATE TABLE IF NOT EXISTS `timetable` (
  `id` int NOT NULL AUTO_INCREMENT,
  `class_id` int NOT NULL,
  `subject` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `teacher_id` int DEFAULT NULL,
  `room` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_timetable` (`class_id`,`day_of_week`,`start_time`),
  KEY `teacher_id` (`teacher_id`),
  CONSTRAINT `timetable_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `timetable_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.timetable: ~0 rows (approximately)

-- Dumping structure for table score_system.users
DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','pm_owner','team_member','leadership','auditor','teacher','student','parent') COLLATE utf8mb4_unicode_ci DEFAULT 'team_member',
  `organization_id` int DEFAULT NULL,
  `department` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `organization_id` (`organization_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`organization_id`) REFERENCES `organizations` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table score_system.users: ~0 rows (approximately)
REPLACE INTO `users` (`id`, `username`, `email`, `password_hash`, `full_name`, `role`, `organization_id`, `department`, `avatar`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'admin', 'admin@example.com', '$2y$10$B/PIkG.Udq0Ojj07kufl4O3p79NC22YxJk2vGSvnFjacEbn5uLezu', 'Administrator', 'admin', 1, NULL, NULL, 1, '2026-04-01 15:21:28', '2026-04-01 17:13:31'),
	(2, 'teacherqa233531', 'teacherqa233531@example.com', '$2y$10$RNwpGs8b37LkQ2WnhzmXEuuiECV56JhEubPKVvFxXq0Zrs1me4wJK', 'QA Teacher', 'teacher', 1, 'Quality Assurance', NULL, 0, '2026-04-01 16:35:33', '2026-04-01 16:35:48'),
	(3, 'lin', 'lin@gmail.com', '$2y$10$waFum7qoTpXW2iShMQmq2e4ereEG8/JZ2ZKQmiI.KAnmBuLkQV06S', 'lin', 'teacher', 1, '', NULL, 1, '2026-04-01 16:37:34', '2026-04-01 16:37:34');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
