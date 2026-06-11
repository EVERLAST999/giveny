-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 05, 2026 at 11:51 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hospital_management_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `ai_resolutions`
--

CREATE TABLE `ai_resolutions` (
  `id` int(11) NOT NULL,
  `error_id` int(11) DEFAULT NULL,
  `suggested_fix` text DEFAULT NULL,
  `status` enum('Pending','Applied') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `appointment_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `status` enum('Scheduled','Checked-In','In-Consultation','Completed','Cancelled') DEFAULT 'Scheduled',
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `billing`
--

CREATE TABLE `billing` (
  `bill_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `total_amount_tzs` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_tzs` decimal(12,2) DEFAULT 0.00,
  `tax_tzs` decimal(12,2) DEFAULT 0.00,
  `payment_status` enum('Unpaid','Paid') DEFAULT 'Unpaid',
  `payment_method` enum('Cash','Mobile Money','Insurance','Bank Transfer') DEFAULT 'Cash',
  `control_number` varchar(12) DEFAULT NULL,
  `bill_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `diagnosis_fee` decimal(12,2) DEFAULT 0.00,
  `medicine_fee` decimal(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `billing`
--

INSERT INTO `billing` (`bill_id`, `patient_id`, `total_amount_tzs`, `discount_tzs`, `tax_tzs`, `payment_status`, `payment_method`, `control_number`, `bill_date`, `diagnosis_fee`, `medicine_fee`) VALUES
(1, 8, 25000.00, 0.00, 0.00, 'Paid', 'Cash', NULL, '2026-06-04 18:03:23', 15000.00, 10000.00),
(2, 8, 25000.00, 0.00, 0.00, 'Paid', 'Cash', NULL, '2026-06-04 18:03:26', 15000.00, 10000.00),
(3, 8, 25000.00, 0.00, 0.00, 'Paid', 'Cash', NULL, '2026-06-04 18:03:27', 15000.00, 10000.00),
(4, 8, 25000.00, 0.00, 0.00, 'Paid', 'Cash', NULL, '2026-06-04 18:03:28', 15000.00, 10000.00),
(5, 8, 25000.00, 0.00, 0.00, 'Paid', 'Cash', NULL, '2026-06-04 18:03:28', 15000.00, 10000.00),
(6, 8, 25000.00, 0.00, 0.00, 'Paid', 'Cash', NULL, '2026-06-04 18:03:29', 15000.00, 10000.00),
(7, 8, 25000.00, 0.00, 0.00, 'Paid', 'Cash', NULL, '2026-06-04 18:03:30', 15000.00, 10000.00),
(9, 8, 27500.00, 0.00, 0.00, 'Paid', 'Cash', '076947284002', '2026-06-05 00:44:22', 15000.00, 12500.00),
(10, 8, 27500.00, 0.00, 0.00, 'Paid', 'Cash', '734313504522', '2026-06-05 00:44:33', 15000.00, 12500.00);

-- --------------------------------------------------------

--
-- Table structure for table `bill_details`
--

CREATE TABLE `bill_details` (
  `bill_detail_id` int(11) NOT NULL,
  `bill_id` int(11) NOT NULL,
  `item_description` varchar(255) NOT NULL,
  `unit_price_tzs` decimal(12,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `clinical_encounters`
--

CREATE TABLE `clinical_encounters` (
  `encounter_id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `blood_pressure` varchar(20) DEFAULT NULL,
  `temperature_celsius` decimal(4,1) DEFAULT NULL,
  `pulse_rate` int(11) DEFAULT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `symptoms` text NOT NULL,
  `diagnosis_icd10` varchar(20) DEFAULT NULL,
  `doctor_notes` text NOT NULL,
  `encounter_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `department_id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL,
  `location` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`department_id`, `department_name`, `location`, `description`) VALUES
(1, 'General Outpatient Desk', 'Block A, Ground Floor', 'Primary intake evaluation and triage stream'),
(2, 'Pathology Laboratory', 'Block A, Basement Level', 'Diagnostic sample evaluation services'),
(3, 'Pharmaceutical Dispensary', 'Block B, Ground Floor', 'Medication stocking and prescription fulfillment'),
(4, 'Nursing', 'Ward Block A', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `doctor_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `specialization` varchar(100) NOT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `room_number` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`doctor_id`, `user_id`, `department_id`, `specialization`, `qualification`, `room_number`) VALUES
(1, 1, 1, 'General Medicine', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `email_queue`
--

CREATE TABLE `email_queue` (
  `email_id` int(11) NOT NULL,
  `recipient_email` varchar(100) NOT NULL,
  `recipient_name` varchar(100) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `body_html` text NOT NULL,
  `status` enum('Pending','Sent','Failed') DEFAULT 'Pending',
  `attempts` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  `error_message` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lab_requests`
--

CREATE TABLE `lab_requests` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) DEFAULT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `diagnosis` text DEFAULT NULL,
  `lab_test_required` text DEFAULT NULL,
  `results` text DEFAULT NULL,
  `status` enum('pending','completed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lab_requests`
--

INSERT INTO `lab_requests` (`id`, `patient_id`, `doctor_id`, `diagnosis`, `lab_test_required`, `results`, `status`, `created_at`) VALUES
(1, 8, 1, 'stomach diseases', 'urinalysis', 'UTI found\r\n', '', '2026-06-04 09:56:38'),
(2, 8, 1, 'found with uti', 'urinalysis', 'done', '', '2026-06-04 10:07:42'),
(3, 8, NULL, 'found with uti', 'urinalysis', 'done', '', '2026-06-04 10:08:42'),
(4, 8, NULL, 'found with uti', 'urinalysis', 'done', '', '2026-06-04 10:08:49'),
(5, 8, 1, 'drink many water', 'urinalysis', 'done', '', '2026-06-04 10:22:16'),
(6, 11, 1, 'stomach diseases', 'urinalysis', 'treated\r\n', 'completed', '2026-06-04 17:31:43'),
(7, 8, 1, 'uti found', NULL, 'treat', '', '2026-06-04 17:40:36'),
(8, 15, 1, 'stomach and vomiting', 'typhoid', 'typhoid present', '', '2026-06-05 00:25:19');

-- --------------------------------------------------------

--
-- Table structure for table `lab_tests`
--

CREATE TABLE `lab_tests` (
  `test_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `test_name` varchar(100) NOT NULL,
  `test_parameters` text DEFAULT NULL,
  `results` text DEFAULT NULL,
  `status` enum('Requested','In-Progress','Completed') DEFAULT 'Requested',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mail_logs`
--

CREATE TABLE `mail_logs` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) DEFAULT NULL,
  `recipient` varchar(255) NOT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mail_logs`
--

INSERT INTO `mail_logs` (`id`, `patient_id`, `recipient`, `subject`, `status`, `created_at`) VALUES
(1, 8, 'mohamedmkabox@gmail.com', 'HMS Notification: Prescription and Billing Ready', 'sent', '2026-06-04 20:58:14'),
(2, 8, 'mohamedmkabox@gmail.com', 'HMS Notification: Prescription and Billing Ready', 'failed', '2026-06-05 02:34:34'),
(3, 8, 'mohamedmkabox@gmail.com', 'HMS Notification: Prescription and Billing Ready', 'failed', '2026-06-05 02:37:12'),
(4, 12, 'shomaryshekesheke@gmail.com', 'Medical Account Initialized', 'failed', '2026-06-05 02:41:45'),
(5, 13, 'shomaryshekesheke@gmail.com', 'Medical Account Initialized', 'failed', '2026-06-05 02:43:54'),
(6, 14, 'shomaryshekesheke@gmail.com', 'HMS Account Initialized', 'failed', '2026-06-05 02:58:55'),
(7, 15, 'shomaryshekesheke@gmail.com', 'HMS Account Initialized', 'sent', '2026-06-05 03:17:45'),
(8, 15, 'shomaryshekesheke@gmail.com', 'HMS Notification: Prescription and Billing Ready', 'sent', '2026-06-05 03:27:05'),
(9, 15, 'shomaryshekesheke@gmail.com', 'HMS Portal: Access Credentials Recovered', 'sent', '2026-06-05 03:46:21');

-- --------------------------------------------------------

--
-- Table structure for table `medical_records`
--

CREATE TABLE `medical_records` (
  `record_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `diagnosis_notes` text DEFAULT NULL,
  `lab_results` text DEFAULT NULL,
  `prescription` text DEFAULT NULL,
  `status` varchar(20) DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medical_records`
--

INSERT INTO `medical_records` (`record_id`, `patient_id`, `diagnosis_notes`, `lab_results`, `prescription`, `status`, `created_at`) VALUES
(1, 9, 'malaria', NULL, NULL, 'pending_lab', '2026-06-02 19:18:28'),
(2, 8, 'HIV', NULL, NULL, 'pending_lab', '2026-06-02 19:18:34');

-- --------------------------------------------------------

--
-- Table structure for table `medicines`
--

CREATE TABLE `medicines` (
  `medicine_id` int(11) NOT NULL,
  `medicine_name` varchar(100) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `unit_price_tzs` decimal(12,2) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `expiry_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medicines`
--

INSERT INTO `medicines` (`medicine_id`, `medicine_name`, `category`, `unit_price_tzs`, `stock_quantity`, `expiry_date`) VALUES
(1, 'Paracetamol 500mg (Tablets)', 'Analgesic', 500.00, 10000, '2028-06-01'),
(2, 'Amoxicillin 500mg (Capsules)', 'Antibiotic', 2500.00, 5000, '2027-12-15'),
(3, 'Artemether/Lumefantrine (Alu)', 'Antimalarial', 4500.00, 3000, '2027-10-22'),
(4, 'Metformin 500mg (Tablets)', 'Antidiabetic', 3500.00, 4000, '2028-03-10'),
(5, 'Amlodipine 5mg (Tablets)', 'Antihypertensive', 6000.00, 2500, '2027-11-05'),
(6, 'Paracetamol 500mg', 'Analgesic', 200.00, 1000, '0000-00-00'),
(7, 'Ibuprofen 400mg', 'Anti-inflammatory', 500.00, 800, '0000-00-00'),
(8, 'Diclofenac 50mg', 'Analgesic', 700.00, 600, '0000-00-00'),
(9, 'Cetirizine 10mg', 'Antihistamine', 300.00, 500, '0000-00-00'),
(10, 'Azithromycin 500mg', 'Antibiotic', 2500.00, 200, '0000-00-00'),
(11, 'Ciprofloxacin 500mg', 'Antibiotic', 1200.00, 300, '0000-00-00'),
(12, 'Augmentin 625mg', 'Antibiotic', 4500.00, 150, '0000-00-00'),
(13, 'Metformin 500mg', 'Antidiabetic', 400.00, 1200, '0000-00-00'),
(14, 'Glibenclamide 5mg', 'Antidiabetic', 300.00, 900, '0000-00-00'),
(15, 'Salbutamol Inhaler', 'Respiratory', 8500.00, 100, '0000-00-00'),
(16, 'Omeprazole 20mg', 'Gastrointestinal', 500.00, 1000, '0000-00-00'),
(17, 'Artemether/Lumefantrine (AL)', 'Antimalarial', 3500.00, 400, '0000-00-00'),
(18, 'Enalapril 5mg', 'Antihypertensive', 1000.00, 500, '0000-00-00'),
(19, 'Atorvastatin 20mg', 'Lipid-lowering', 3000.00, 400, '0000-00-00'),
(20, 'Diazepam 5mg', 'Sedative', 1500.00, 200, '0000-00-00');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`) VALUES
(1, 6, 1, 'hi there', 1, '2026-06-04 15:14:49'),
(2, 6, 1, 'hi again', 1, '2026-06-04 15:18:09'),
(3, 1, 6, 'niambie', 1, '2026-06-04 15:20:23'),
(4, 6, 1, 'mzm wewe?', 1, '2026-06-04 15:23:50'),
(5, 1, 6, 'mzma tuh', 1, '2026-06-04 15:26:08'),
(6, 1, 16, 'dogooo', 1, '2026-06-04 15:26:28'),
(7, 1, 15, 'dogoo', 0, '2026-06-04 15:26:35'),
(8, 1, 9, 'dogoo', 1, '2026-06-04 23:28:51'),
(9, 1, 8, 'dogooo', 0, '2026-06-04 23:29:00');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `patient_id` int(11) NOT NULL,
  `gender` enum('Male','Female','Other') NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_phone` varchar(20) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Active','Archived') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`patient_id`, `gender`, `email`, `address`, `password`, `emergency_contact_name`, `emergency_contact_phone`, `full_name`, `dob`, `contact_number`, `created_at`, `status`) VALUES
(8, 'Male', 'mohamedmkabox@gmail.com', 'DARAJANI nzuguni\r\n', NULL, NULL, NULL, 'MOHAMED ALLY MKABOGA', '2007-03-11', '0674028793', '2026-06-02 19:13:04', 'Archived'),
(9, 'Male', 'mohamedmkabox@gmail.com', 'iyunga', NULL, NULL, NULL, 'caleb austin', '2007-03-11', '0987654321', '2026-06-02 19:17:50', 'Archived');

-- --------------------------------------------------------

--
-- Table structure for table `prescriptions`
--

CREATE TABLE `prescriptions` (
  `prescription_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `pharmacist_id` int(11) DEFAULT NULL,
  `patient_id` int(11) NOT NULL,
  `encounter_id` int(11) DEFAULT NULL,
  `date_issued` date NOT NULL,
  `date_dispensed` datetime DEFAULT NULL,
  `status` enum('Pending','Dispensed') DEFAULT 'Pending',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `prescriptions`
--

INSERT INTO `prescriptions` (`prescription_id`, `doctor_id`, `pharmacist_id`, `patient_id`, `encounter_id`, `date_issued`, `date_dispensed`, `status`, `notes`) VALUES
(2, 1, NULL, 8, NULL, '2026-06-04', NULL, 'Dispensed', 'drink many water'),
(3, 1, NULL, 8, NULL, '2026-06-04', NULL, 'Dispensed', 'uti found'),
(4, 1, NULL, 8, NULL, '2026-06-04', NULL, 'Dispensed', 'uti found'),
(5, 1, NULL, 8, NULL, '2026-06-04', NULL, 'Dispensed', 'uti found'),
(6, 1, NULL, 8, NULL, '2026-06-04', NULL, 'Dispensed', 'uti found'),
(7, 1, NULL, 8, NULL, '2026-06-04', NULL, 'Dispensed', 'uti found'),
(8, 1, NULL, 8, NULL, '2026-06-04', NULL, 'Dispensed', 'uti found'),
(9, 1, NULL, 8, NULL, '2026-06-04', NULL, 'Dispensed', 'uti found'),
(10, 1, NULL, 8, NULL, '2026-06-05', NULL, 'Dispensed', 'uti found'),
(11, 1, NULL, 8, NULL, '2026-06-05', NULL, 'Dispensed', 'uti found');

-- --------------------------------------------------------

--
-- Table structure for table `prescription_items`
--

CREATE TABLE `prescription_items` (
  `item_id` int(11) NOT NULL,
  `prescription_id` int(11) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `dosage` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `prescription_items`
--

INSERT INTO `prescription_items` (`item_id`, `prescription_id`, `medicine_id`, `quantity`, `dosage`) VALUES
(1, 2, 4, 3, '1x3 for 5 days'),
(2, 3, 2, 4, '1x3 for 5 days'),
(3, 4, 2, 4, '1x3 for 5 days'),
(4, 5, 2, 4, '1x3 for 5 days'),
(5, 6, 2, 4, '1x3 for 5 days'),
(6, 7, 2, 4, '1x3 for 5 days'),
(7, 8, 2, 4, '1x3 for 5 days'),
(8, 9, 2, 4, '1x3 for 5 days'),
(9, 10, 2, 5, '1x3 for 5 days'),
(10, 11, 2, 5, '1x3 for 5 days');

-- --------------------------------------------------------

--
-- Table structure for table `system_errors`
--

CREATE TABLE `system_errors` (
  `id` int(11) NOT NULL,
  `error_msg` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `line_num` int(11) DEFAULT NULL,
  `status` enum('Pending','Fixed') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_errors`
--

INSERT INTO `system_errors` (`id`, `error_msg`, `file_path`, `line_num`, `status`, `created_at`) VALUES
(1, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.staff_chat\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\get_messages.php', 3, 'Pending', '2026-06-02 22:15:00'),
(2, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.staff_chat\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\get_messages.php', 3, 'Pending', '2026-06-02 22:15:59'),
(3, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.staff_chat\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\get_messages.php', 3, 'Pending', '2026-06-02 22:17:00'),
(4, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.staff_chat\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\get_messages.php', 3, 'Pending', '2026-06-02 22:17:59'),
(5, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.staff_chat\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\get_messages.php', 3, 'Pending', '2026-06-02 22:19:00'),
(6, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.staff_chat\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\get_messages.php', 3, 'Pending', '2026-06-02 22:19:54'),
(7, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.staff_chat\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\get_messages.php', 3, 'Pending', '2026-06-02 22:19:55'),
(8, 'SQLSTATE[42S22]: Column not found: 1054 Unknown column \'id\' in \'where clause\'', 'C:\\xampp\\htdocs\\hospital_management_system\\patient_chart.php', 13, 'Pending', '2026-06-02 22:35:32'),
(9, 'SQLSTATE[42S22]: Column not found: 1054 Unknown column \'id\' in \'where clause\'', 'C:\\xampp\\htdocs\\hospital_management_system\\patient_chart.php', 13, 'Pending', '2026-06-03 07:15:13'),
(10, 'SQLSTATE[42S22]: Column not found: 1054 Unknown column \'id\' in \'field list\'', 'C:\\xampp\\htdocs\\hospital_management_system\\admin.php', 127, 'Pending', '2026-06-03 10:54:11'),
(11, 'SQLSTATE[42S22]: Column not found: 1054 Unknown column \'id\' in \'field list\'', 'C:\\xampp\\htdocs\\hospital_management_system\\admin.php', 127, 'Pending', '2026-06-03 10:55:15'),
(12, 'SQLSTATE[23000]: Integrity constraint violation: 1451 Cannot delete or update a parent row: a foreign key constraint fails (`hospital_management_system`.`medical_records`, CONSTRAINT `medical_records_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`))', 'C:\\xampp\\htdocs\\hospital_management_system\\receptionist_dashboard.php', 22, 'Pending', '2026-06-04 10:27:35'),
(13, 'Call to a member function query() on null', 'C:\\xampp\\htdocs\\hospital_management_system\\doctor_dashboard.php', 8, 'Pending', '2026-06-04 13:40:29'),
(14, 'Call to a member function query() on null', 'C:\\xampp\\htdocs\\hospital_management_system\\doctor_dashboard.php', 8, 'Pending', '2026-06-04 13:40:43'),
(15, 'Call to a member function query() on null', 'C:\\xampp\\htdocs\\hospital_management_system\\doctor_dashboard.php', 8, 'Pending', '2026-06-04 13:40:54'),
(16, 'Call to a member function query() on null', 'C:\\xampp\\htdocs\\hospital_management_system\\doctor_dashboard.php', 8, 'Pending', '2026-06-04 13:42:01'),
(17, 'Call to a member function query() on null', 'C:\\xampp\\htdocs\\hospital_management_system\\lab_dashboard.php', 8, 'Pending', '2026-06-04 13:43:16'),
(18, 'Call to a member function query() on null', 'C:\\xampp\\htdocs\\hospital_management_system\\doctor_dashboard.php', 8, 'Pending', '2026-06-04 14:55:58'),
(19, 'SQLSTATE[42S22]: Column not found: 1054 Unknown column \'password\' in \'field list\'', 'C:\\xampp\\htdocs\\hospital_management_system\\receptionist_dashboard.php', 33, 'Pending', '2026-06-04 16:13:13'),
(20, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.mail_logs\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\config\\mail_handler.php', 58, 'Pending', '2026-06-04 17:40:42'),
(21, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.mail_logs\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\config\\mail_handler.php', 58, 'Pending', '2026-06-04 17:46:28'),
(22, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.mail_logs\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\config\\mail_handler.php', 58, 'Pending', '2026-06-04 17:49:12'),
(23, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.mail_logs\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\config\\mail_handler.php', 58, 'Pending', '2026-06-04 17:52:59'),
(24, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.mail_logs\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\config\\mail_handler.php', 58, 'Pending', '2026-06-04 17:57:15'),
(25, 'SQLSTATE[42S02]: Base table or view not found: 1146 Table \'hospital_management_system.mail_logs\' doesn\'t exist', 'C:\\xampp\\htdocs\\hospital_management_system\\config\\mail_handler.php', 58, 'Pending', '2026-06-04 17:57:30'),
(26, 'Call to a member function prepare() on null', 'C:\\xampp\\htdocs\\hospital_management_system\\complete_test.php', 9, 'Pending', '2026-06-04 23:31:32'),
(27, 'Undefined constant \"SMTP_HOST\"', 'C:\\xampp\\htdocs\\hospital_management_system\\config\\mail_handler.php', 28, 'Pending', '2026-06-04 23:34:34'),
(28, 'SQLSTATE[42S22]: Column not found: 1054 Unknown column \'password\' in \'field list\'', 'C:\\xampp\\htdocs\\hospital_management_system\\patient_register.php', 32, 'Pending', '2026-06-04 23:39:29');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','receptionist','doctor','nurse','lab_tech','pharmacist','cashier') NOT NULL,
  `status` enum('Active','Suspended') DEFAULT 'Active',
  `profile_pic` varchar(255) DEFAULT 'default_avatar.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `full_name`, `email`, `role`, `status`, `profile_pic`, `created_at`) VALUES
(1, 'mkabox', '$2y$10$OEW92IRHtADWV3t4HsTzKeqEzIuKKoSimvHuFvDpj8iqC5sRMnsv.', 'MOHAMED ALLY MKABOGA', 'givenpaschal99@gmail.com', 'doctor', 'Active', 'mkabox_1780599148.jpg', '2026-06-02 14:54:51'),
(6, 'admin', '$2y$10$BFXVg1xBMVL5qv0Yrgbx7OyN/xwLKjQer00iRssdK8PZhqHCUuB2W', 'Xavier Autumn', 'bivenpaschal99@gmail.com', 'admin', 'Active', 'admin_1780609816.jpg', '2026-06-02 15:16:53'),
(8, 'recep01', '$2y$10$5I59qY6NtHyNjVrkmlqcCeLlPFHy1/TcfpJbQBtJGinEHJojYSPl2', 'Autumn', 'killy@gmail.com', 'receptionist', 'Active', 'recep01_1780609953.jpg', '2026-06-02 16:40:48'),
(9, 'lab01', '$2y$10$3TLOUHZtGMgMbL3/EHZtreDOUGuQlAkTB83ZGhNT3SVOmrgUt/wSy', 'Nicholaus Aloyce', 'lilhectler@gmail.com', 'lab_tech', 'Active', 'lab01_1780611440.jpg', '2026-06-02 19:40:48'),
(15, 'pharma01', '$2y$10$zBQnf9hBHSXCjlu1PQk29esE1olDmI1DZCXrGgsXlVNfcApKisVjG', 'Simon Mollel', 'arjee@gmail.com', 'pharmacist', 'Active', 'pharma01_1780611407.jpg', '2026-06-02 20:54:52'),
(16, 'cashier01', '$2y$10$9VPfSOf1hvhld5rJe.t9MOUMDixaU83nMvvCcTCTJuG5dOYnqFK5K', 'Aktwabi Hamisi', 'cathy@gmail.com', 'cashier', 'Active', 'cashier01_1780611383.jpg', '2026-06-02 21:13:51'),
(17, 'nurse01', '$2y$10$ZdKa5HrH0nnUin4IymlpNeahaKQK0HokkNn.GavB90w3yk6FddzbW', 'Lady Bug', 'ladybug@gmail.com', 'nurse', 'Active', 'nurse01_1780628430.jpg', '2026-06-05 02:37:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_resolutions`
--
ALTER TABLE `ai_resolutions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`appointment_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Indexes for table `billing`
--
ALTER TABLE `billing`
  ADD PRIMARY KEY (`bill_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `bill_details`
--
ALTER TABLE `bill_details`
  ADD PRIMARY KEY (`bill_detail_id`),
  ADD KEY `bill_id` (`bill_id`);

--
-- Indexes for table `clinical_encounters`
--
ALTER TABLE `clinical_encounters`
  ADD PRIMARY KEY (`encounter_id`),
  ADD UNIQUE KEY `appointment_id` (`appointment_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`department_id`),
  ADD UNIQUE KEY `department_name` (`department_name`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`doctor_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `email_queue`
--
ALTER TABLE `email_queue`
  ADD PRIMARY KEY (`email_id`);

--
-- Indexes for table `lab_requests`
--
ALTER TABLE `lab_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lab_tests`
--
ALTER TABLE `lab_tests`
  ADD PRIMARY KEY (`test_id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Indexes for table `mail_logs`
--
ALTER TABLE `mail_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `medical_records`
--
ALTER TABLE `medical_records`
  ADD PRIMARY KEY (`record_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `medicines`
--
ALTER TABLE `medicines`
  ADD PRIMARY KEY (`medicine_id`),
  ADD UNIQUE KEY `medicine_name` (`medicine_name`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`patient_id`);

--
-- Indexes for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD PRIMARY KEY (`prescription_id`),
  ADD UNIQUE KEY `encounter_id` (`encounter_id`),
  ADD KEY `doctor_id` (`doctor_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `prescription_items`
--
ALTER TABLE `prescription_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `prescription_id` (`prescription_id`),
  ADD KEY `medicine_id` (`medicine_id`);

--
-- Indexes for table `system_errors`
--
ALTER TABLE `system_errors`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_resolutions`
--
ALTER TABLE `ai_resolutions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `appointment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `billing`
--
ALTER TABLE `billing`
  MODIFY `bill_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `bill_details`
--
ALTER TABLE `bill_details`
  MODIFY `bill_detail_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clinical_encounters`
--
ALTER TABLE `clinical_encounters`
  MODIFY `encounter_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `department_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `doctor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `email_queue`
--
ALTER TABLE `email_queue`
  MODIFY `email_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lab_requests`
--
ALTER TABLE `lab_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `lab_tests`
--
ALTER TABLE `lab_tests`
  MODIFY `test_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mail_logs`
--
ALTER TABLE `mail_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `medical_records`
--
ALTER TABLE `medical_records`
  MODIFY `record_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `medicines`
--
ALTER TABLE `medicines`
  MODIFY `medicine_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `patient_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `prescriptions`
--
ALTER TABLE `prescriptions`
  MODIFY `prescription_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `prescription_items`
--
ALTER TABLE `prescription_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `system_errors`
--
ALTER TABLE `system_errors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`doctor_id`);

--
-- Constraints for table `billing`
--
ALTER TABLE `billing`
  ADD CONSTRAINT `billing_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE;

--
-- Constraints for table `bill_details`
--
ALTER TABLE `bill_details`
  ADD CONSTRAINT `bill_details_ibfk_1` FOREIGN KEY (`bill_id`) REFERENCES `billing` (`bill_id`) ON DELETE CASCADE;

--
-- Constraints for table `clinical_encounters`
--
ALTER TABLE `clinical_encounters`
  ADD CONSTRAINT `clinical_encounters_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clinical_encounters_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `clinical_encounters_ibfk_3` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`doctor_id`);

--
-- Constraints for table `doctors`
--
ALTER TABLE `doctors`
  ADD CONSTRAINT `doctors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `doctors_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`);

--
-- Constraints for table `lab_tests`
--
ALTER TABLE `lab_tests`
  ADD CONSTRAINT `lab_tests_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `lab_tests_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`doctor_id`);

--
-- Constraints for table `medical_records`
--
ALTER TABLE `medical_records`
  ADD CONSTRAINT `medical_records_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`);

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD CONSTRAINT `prescriptions_ibfk_1` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`doctor_id`),
  ADD CONSTRAINT `prescriptions_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `prescriptions_ibfk_3` FOREIGN KEY (`encounter_id`) REFERENCES `clinical_encounters` (`encounter_id`) ON DELETE SET NULL;

--
-- Constraints for table `prescription_items`
--
ALTER TABLE `prescription_items`
  ADD CONSTRAINT `prescription_items_ibfk_1` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`prescription_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `prescription_items_ibfk_2` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`medicine_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
