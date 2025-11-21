-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 20, 2025 at 03:03 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `acme-new`
--

-- --------------------------------------------------------

--
-- Table structure for table `https_acme_accounts`
--

CREATE TABLE `https_acme_accounts` (
  `ID` int(11) NOT NULL,
  `customer_id` varchar(30) NOT NULL,
  `order_id` varchar(30) NOT NULL,
  `https_cert_id` varchar(20) NOT NULL,
  `product_code` varchar(30) NOT NULL,
  `product_validity` int(11) NOT NULL,
  `certvalidation` varchar(30) NOT NULL,
  `ca_id` varchar(20) NOT NULL,
  `acme_type` enum('new','reissue','duplicate') NOT NULL DEFAULT 'new',
  `prevalidation_id` varchar(30) NOT NULL,
  `ca_cert_id` varchar(50) NOT NULL,
  `web_server` int(11) NOT NULL,
  `brand` enum('digicert','sectigo') NOT NULL DEFAULT 'digicert',
  `san_support` enum('yes','no') NOT NULL DEFAULT 'no',
  `san_count` int(11) NOT NULL DEFAULT 0,
  `wildcard_support` enum('yes','no') NOT NULL DEFAULT 'no',
  `notification_email` varchar(100) NOT NULL,
  `acme_directory_url` varchar(200) NOT NULL,
  `acme_eab_key` varchar(200) NOT NULL,
  `acme_hmac_key` varchar(200) NOT NULL,
  `tc_agreed` tinyint(4) NOT NULL DEFAULT 1,
  `create_date` datetime NOT NULL,
  `current_status` enum('active','inactive','delete') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `https_acme_accounts`
--

INSERT INTO `https_acme_accounts` (`ID`, `customer_id`, `order_id`, `https_cert_id`, `product_code`, `product_validity`, `certvalidation`, `ca_id`, `acme_type`, `prevalidation_id`, `ca_cert_id`, `web_server`, `brand`, `san_support`, `san_count`, `wildcard_support`, `notification_email`, `acme_directory_url`, `acme_eab_key`, `acme_hmac_key`, `tc_agreed`, `create_date`, `current_status`) VALUES
(1, 'CUST000001', 'ORD00001', 'CERT0001', '7', 24, 'OV', '12345', 'reissue', '12345678', '', -1, 'sectigo', 'no', 3, 'no', 'sandipan@adwebtech.com', 'http://localhost/acme/directory/633239d3bb352061', 'd5a5ac044190a0388e633d492429e788', '227ef7971a22bff5ae2e1225812ce7cb29ccf2804dae423ae352185661043a0f', 1, '2025-11-18 07:55:30', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `https_acme_prevalidation_contact`
--

CREATE TABLE `https_acme_prevalidation_contact` (
  `ID` int(11) NOT NULL,
  `prevalidation_id` varchar(30) NOT NULL,
  `brand` enum('digicert','sectigo') NOT NULL DEFAULT 'digicert',
  `organization_name` varchar(255) NOT NULL,
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `country` varchar(20) NOT NULL,
  `zip` varchar(30) NOT NULL,
  `organization_phone` varchar(30) NOT NULL,
  `organization_unit` varchar(200) NOT NULL,
  `org_contact_fname` varchar(100) NOT NULL,
  `org_contact_lname` varchar(100) NOT NULL,
  `org_contact_title` varchar(100) NOT NULL,
  `org_contact_email` varchar(100) NOT NULL,
  `org_contact_phone` varchar(30) NOT NULL,
  `org_contact_ext` varchar(10) NOT NULL,
  `organization_status` enum('active','inactive') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `https_acme_prevalidation_contact`
--

INSERT INTO `https_acme_prevalidation_contact` (`ID`, `prevalidation_id`, `brand`, `organization_name`, `address_line1`, `address_line2`, `city`, `state`, `country`, `zip`, `organization_phone`, `organization_unit`, `org_contact_fname`, `org_contact_lname`, `org_contact_title`, `org_contact_email`, `org_contact_phone`, `org_contact_ext`, `organization_status`) VALUES
(1, '12345678', 'digicert', 'Adweb Technologies Pvt Ltd', '1011 Parenee i', 'Adheri West', 'Mumbai', 'Maharashtra', 'IN', '400092', '022-12345432', 'Technologies', 'Sandipan', 'Chakraborty', 'Developer', 'sandipan@adwebtech.com', '9819608086', '91', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `https_acme_prevalidation_status`
--

CREATE TABLE `https_acme_prevalidation_status` (
  `ID` int(11) NOT NULL,
  `prevalidation_id` varchar(30) NOT NULL,
  `validation_type` enum('ov','ev') NOT NULL DEFAULT 'ov',
  `date_created` datetime NOT NULL,
  `valid_till` datetime NOT NULL,
  `validation_status` enum('pending','active','rejected','expired','awaiting validation') NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `https_acme_prevalidation_status`
--

INSERT INTO `https_acme_prevalidation_status` (`ID`, `prevalidation_id`, `validation_type`, `date_created`, `valid_till`, `validation_status`) VALUES
(1, '12345678', 'ov', '2025-11-19 12:39:57', '2025-11-22 17:09:57', 'active'),
(2, '12345678', 'ev', '2025-11-19 12:40:51', '2025-11-29 17:10:51', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `https_api_admin_contact`
--

CREATE TABLE `https_api_admin_contact` (
  `ID` int(11) NOT NULL,
  `certificate_id` varchar(30) NOT NULL,
  `fname` varchar(50) NOT NULL,
  `lname` varchar(50) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `org_name` varchar(155) NOT NULL,
  `address1` varchar(255) NOT NULL,
  `address2` varchar(255) NOT NULL,
  `city` varchar(50) NOT NULL,
  `region` varchar(50) NOT NULL,
  `postcode` varchar(20) NOT NULL,
  `country` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_api_cert_auth`
--

CREATE TABLE `https_api_cert_auth` (
  `ID` int(11) NOT NULL,
  `certificate_id` varchar(30) NOT NULL,
  `auth_step` varchar(100) NOT NULL,
  `auth_info` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_api_cert_comodo_md`
--

CREATE TABLE `https_api_cert_comodo_md` (
  `ID` int(11) NOT NULL,
  `certificate_id` varchar(50) NOT NULL,
  `domain_name` varchar(100) NOT NULL,
  `approver_email` varchar(100) NOT NULL,
  `status` varchar(255) NOT NULL,
  `status_info` varchar(255) NOT NULL,
  `dated` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_api_cert_details`
--

CREATE TABLE `https_api_cert_details` (
  `ID` int(11) NOT NULL,
  `certificate_id` varchar(30) NOT NULL,
  `geotrust_order_id` varchar(20) NOT NULL,
  `domain_name` varchar(100) NOT NULL,
  `order_date` datetime NOT NULL,
  `method` varchar(20) NOT NULL,
  `order_status_mejor` varchar(30) NOT NULL,
  `validity` int(11) NOT NULL,
  `servercount` int(11) NOT NULL,
  `renewal` char(2) NOT NULL,
  `product_code` varchar(30) NOT NULL,
  `order_state` varchar(50) NOT NULL,
  `order_status_minor` varchar(100) NOT NULL,
  `order_complete` varchar(40) NOT NULL,
  `site_seal_pref` varchar(30) NOT NULL,
  `seal_status` varchar(30) NOT NULL,
  `malware_scan` varchar(20) NOT NULL,
  `vulnerable_scan` varchar(20) NOT NULL,
  `ondemand_scan` varchar(20) NOT NULL,
  `vulnerable_email_notification` varchar(20) NOT NULL,
  `vulnerable_scan_status` varchar(20) NOT NULL,
  `vulnerable_scan_date` varchar(30) NOT NULL,
  `vulnerable_scan_details` varchar(255) NOT NULL,
  `on_demand_scan_status` varchar(50) NOT NULL,
  `app_email` varchar(100) NOT NULL,
  `app_ini_date` varchar(100) NOT NULL,
  `app_comp_date` varchar(100) NOT NULL,
  `trial_product` enum('Y','N') NOT NULL DEFAULT 'N',
  `trial_expdate` varchar(100) NOT NULL,
  `trial_state` varchar(40) NOT NULL,
  `comodo_webserver` varchar(10) NOT NULL,
  `namescope` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_api_cert_info`
--

CREATE TABLE `https_api_cert_info` (
  `ID` int(11) NOT NULL,
  `certificate_id` varchar(30) NOT NULL,
  `CertificateStatus` varchar(100) NOT NULL,
  `StartDate` varchar(40) NOT NULL,
  `EndDate` varchar(40) NOT NULL,
  `CommonName` varchar(255) NOT NULL,
  `Locality` varchar(100) NOT NULL,
  `State` varchar(50) NOT NULL,
  `Organization` varchar(155) NOT NULL,
  `Country` varchar(30) NOT NULL,
  `OrganizationalUnit` varchar(50) NOT NULL,
  `SerialNumber` varchar(100) NOT NULL,
  `WebServerType` varchar(40) NOT NULL,
  `DNSNames` text NOT NULL,
  `SignatureHashAlgorithm` varchar(50) NOT NULL,
  `SignatureEncryptionAlgorithm` varchar(50) NOT NULL,
  `hardware_init_code` varchar(50) NOT NULL,
  `install_check` tinyint(4) NOT NULL DEFAULT 0,
  `thanks_mail` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_api_modification_events`
--

CREATE TABLE `https_api_modification_events` (
  `ID` int(11) NOT NULL,
  `certificate_id` varchar(30) NOT NULL,
  `eventId` bigint(20) NOT NULL,
  `eventname` varchar(200) NOT NULL,
  `eventDate` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_api_organization`
--

CREATE TABLE `https_api_organization` (
  `ID` int(11) NOT NULL,
  `certificate_id` varchar(30) NOT NULL,
  `org_name` varchar(150) NOT NULL,
  `division` varchar(30) NOT NULL,
  `address1` varchar(255) NOT NULL,
  `address2` varchar(255) NOT NULL,
  `city` varchar(50) NOT NULL,
  `region` varchar(50) NOT NULL,
  `country` varchar(10) NOT NULL,
  `postcode` varchar(20) NOT NULL,
  `phone` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_api_shipping`
--

CREATE TABLE `https_api_shipping` (
  `ID` int(11) NOT NULL,
  `certificate_id` varchar(30) NOT NULL,
  `org_name` varchar(150) NOT NULL,
  `division` varchar(30) NOT NULL,
  `address1` varchar(255) NOT NULL,
  `address2` varchar(255) NOT NULL,
  `city` varchar(50) NOT NULL,
  `region` varchar(50) NOT NULL,
  `country` varchar(10) NOT NULL,
  `postcode` varchar(20) NOT NULL,
  `phone` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_api_tech_contact`
--

CREATE TABLE `https_api_tech_contact` (
  `ID` int(11) NOT NULL,
  `certificate_id` varchar(30) NOT NULL,
  `fname` varchar(50) NOT NULL,
  `lname` varchar(50) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `org_name` varchar(155) NOT NULL,
  `address1` varchar(255) NOT NULL,
  `address2` varchar(255) NOT NULL,
  `city` varchar(50) NOT NULL,
  `region` varchar(50) NOT NULL,
  `postcode` varchar(20) NOT NULL,
  `country` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_brands`
--

CREATE TABLE `https_brands` (
  `ID` int(11) NOT NULL,
  `brand_name` varchar(50) NOT NULL,
  `brand_oneliner` varchar(350) NOT NULL,
  `title` varchar(100) NOT NULL,
  `ptitle` varchar(255) NOT NULL,
  `subtitle` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `content` longtext NOT NULL,
  `promotional_area` longtext NOT NULL,
  `banner` varchar(100) NOT NULL,
  `banner_content` text NOT NULL,
  `logo` varchar(100) NOT NULL,
  `siteseal` varchar(100) NOT NULL,
  `siteseal_content` longtext NOT NULL,
  `bannerType` enum('I','C') NOT NULL,
  `page_banner` longtext NOT NULL,
  `display_order` int(11) NOT NULL,
  `seo_title` varchar(255) NOT NULL,
  `seo_oneliner` varchar(255) NOT NULL,
  `seo_description` varchar(255) NOT NULL,
  `seo_keyword` varchar(255) NOT NULL,
  `dated` datetime NOT NULL,
  `updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `open_enable` tinyint(4) NOT NULL DEFAULT 1,
  `banner_content_global` text NOT NULL,
  `g_seo_title` varchar(255) NOT NULL,
  `g_seo_oneliner` varchar(255) NOT NULL,
  `g_seo_description` varchar(255) NOT NULL,
  `g_seo_keyword` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_certificates_data`
--

CREATE TABLE `https_certificates_data` (
  `ID` int(11) NOT NULL,
  `cert_id` varchar(20) NOT NULL,
  `serverCert` text NOT NULL,
  `IntermediateCert` text NOT NULL,
  `rootCert` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_certificate_mgmt`
--

CREATE TABLE `https_certificate_mgmt` (
  `ID` int(11) NOT NULL,
  `order_item_id` varchar(100) NOT NULL,
  `oreder_type` char(2) NOT NULL DEFAULT 'N',
  `certificate_id` varchar(100) NOT NULL,
  `API_id` varchar(100) NOT NULL,
  `domain_name` varchar(100) NOT NULL,
  `order_status` int(11) NOT NULL,
  `process_status` int(11) NOT NULL,
  `api_callback` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_var_id` int(11) NOT NULL,
  `issue_date` date NOT NULL,
  `exp_date` date NOT NULL,
  `order_valid_start` varchar(30) NOT NULL,
  `order_valid_till` varchar(30) NOT NULL,
  `cancel_date` date NOT NULL,
  `certificate_parent` varchar(100) NOT NULL,
  `re_enroll_stat` tinyint(4) NOT NULL DEFAULT 0,
  `is_trial` enum('Y','N') NOT NULL DEFAULT 'N',
  `process_link` varchar(255) NOT NULL,
  `mFileName` varchar(255) NOT NULL,
  `mFileContents` text NOT NULL,
  `mUniqueVal` varchar(30) NOT NULL,
  `mail_sent` tinyint(4) NOT NULL DEFAULT 0,
  `transfertoadweb` tinyint(4) NOT NULL DEFAULT 0,
  `trytopushadweb` tinyint(4) NOT NULL DEFAULT 0,
  `renew_domain` varchar(100) NOT NULL,
  `send_notification` tinyint(4) NOT NULL DEFAULT 1,
  `comd5checkSum` varchar(100) NOT NULL,
  `cosha256checkSum` varchar(255) NOT NULL,
  `counqcheckSum` varchar(20) NOT NULL,
  `cs_prov` varchar(30) NOT NULL,
  `cert_update` datetime NOT NULL,
  `is_migrated` tinyint(4) NOT NULL DEFAULT 0,
  `mig_id` varchar(10) NOT NULL,
  `is_mg_success` tinyint(4) NOT NULL DEFAULT 0,
  `force_canceled` tinyint(4) NOT NULL DEFAULT 0,
  `source` varchar(20) NOT NULL DEFAULT 'in',
  `is_premium` tinyint(4) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_customers`
--

CREATE TABLE `https_customers` (
  `id` int(11) NOT NULL,
  `cus_id` varchar(24) NOT NULL,
  `cus_type` char(2) NOT NULL DEFAULT 'C',
  `cus_reseller_parent` int(11) NOT NULL DEFAULT 0,
  `cus_sub` tinyint(4) NOT NULL DEFAULT 0,
  `cus_name` varchar(40) NOT NULL,
  `cus_email` varchar(70) NOT NULL,
  `cus_password` varchar(50) NOT NULL,
  `cus_org` varchar(100) NOT NULL,
  `cus_country` varchar(40) NOT NULL,
  `cus_city` varchar(40) NOT NULL,
  `cus_address` varchar(255) NOT NULL,
  `cus_address_1` varchar(255) NOT NULL,
  `cus_zip` varchar(10) NOT NULL,
  `cus_mobile` varchar(20) NOT NULL,
  `cus_landline` varchar(20) NOT NULL,
  `cus_pan` varchar(20) NOT NULL,
  `cus_gstin` varchar(30) NOT NULL,
  `gst_state` varchar(255) NOT NULL,
  `gstin_check` tinyint(4) NOT NULL DEFAULT 0,
  `cus_paymode` varchar(50) NOT NULL,
  `paymentgatewayid` int(11) NOT NULL,
  `currencyval` varchar(10) NOT NULL,
  `cus_activation` varchar(50) NOT NULL,
  `cus_email_verify` tinyint(4) NOT NULL DEFAULT 0,
  `dated` timestamp NOT NULL DEFAULT current_timestamp(),
  `mobileYes` tinyint(4) NOT NULL DEFAULT 0,
  `is_active` enum('Y','N','R') NOT NULL DEFAULT 'Y',
  `oauth_token` varchar(100) NOT NULL,
  `cus_designation` varchar(30) NOT NULL,
  `pc_id` int(11) NOT NULL,
  `cus_business_classification` varchar(100) NOT NULL,
  `cus_since` varchar(30) NOT NULL,
  `cus_eh_peryear` varchar(100) NOT NULL,
  `cus_ec_associated` varchar(100) NOT NULL,
  `cus_ssl_sales` varchar(100) NOT NULL,
  `cus_sell_products` varchar(100) NOT NULL,
  `cus_website` varchar(100) NOT NULL,
  `cus_dir_landline` varchar(30) NOT NULL,
  `cus_add_landline` varchar(30) NOT NULL,
  `razorpay_cust_id` varchar(155) NOT NULL,
  `paswd_rule` tinyint(4) NOT NULL DEFAULT 0,
  `pswd_updated` date NOT NULL,
  `refund_per` int(11) NOT NULL,
  `refund_time` int(11) NOT NULL,
  `pay_credit_time` int(11) NOT NULL,
  `wallet_balance` decimal(10,2) NOT NULL,
  `Customer_GSTIN_Org` varchar(255) NOT NULL,
  `gst_type` varchar(40) NOT NULL,
  `razor_vir_id` varchar(40) NOT NULL,
  `razor_vir_acc` varchar(20) NOT NULL,
  `razor_vir_ifsc` varchar(20) NOT NULL,
  `razor_vir_name` varchar(20) NOT NULL,
  `stripe_id` varchar(30) NOT NULL,
  `zoho_desk_cust_id` varchar(255) NOT NULL,
  `is_zoho_desk_enduser_flag` tinyint(4) NOT NULL DEFAULT 0,
  `is_zoho_desk_verified_flag` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_order_item`
--

CREATE TABLE `https_order_item` (
  `ID` int(11) NOT NULL,
  `order_id` varchar(200) NOT NULL,
  `oreder_type` char(2) NOT NULL DEFAULT 'N',
  `product_id` int(11) NOT NULL,
  `product_var_id` int(11) NOT NULL,
  `product_price` int(11) NOT NULL,
  `pr_quantity` int(11) NOT NULL,
  `ad_dom_qty` int(11) NOT NULL,
  `ad_dom_price` int(11) NOT NULL,
  `ad_server_qty` int(11) NOT NULL,
  `is_trial` enum('Y','N') NOT NULL DEFAULT 'N',
  `is_price_override` enum('Y','N') NOT NULL DEFAULT 'N',
  `cert_order_id` varchar(30) NOT NULL,
  `product_type` enum('P','S','PS') NOT NULL DEFAULT 'P',
  `used_san` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_order_mgmt`
--

CREATE TABLE `https_order_mgmt` (
  `ID` int(11) NOT NULL,
  `customer_id` varchar(200) NOT NULL,
  `order_id` varchar(100) NOT NULL,
  `transaction_id` varchar(200) NOT NULL,
  `order_date` datetime NOT NULL,
  `payment_date` varchar(30) NOT NULL,
  `order_status` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `subtotal_amount` int(11) NOT NULL,
  `tax_amount` int(11) NOT NULL,
  `discount_amount` int(11) NOT NULL,
  `wallet_credit` decimal(10,2) NOT NULL,
  `payment_status` int(11) NOT NULL,
  `payment_mode` varchar(200) NOT NULL,
  `currency` varchar(10) NOT NULL,
  `promo_id` int(11) NOT NULL,
  `promo_name` varchar(50) NOT NULL,
  `payment_source` varchar(200) NOT NULL,
  `payment_gateway_id` int(11) NOT NULL,
  `bank_reference_no` varchar(200) NOT NULL,
  `customer_rs_id` varchar(50) NOT NULL,
  `is_upgrade` char(2) NOT NULL DEFAULT 'N',
  `razor_order_id` varchar(100) NOT NULL,
  `razor_bank_acc` varchar(255) NOT NULL,
  `razor_ifsc` varchar(100) NOT NULL,
  `razor_acc_name` varchar(155) NOT NULL,
  `razor_status` int(11) NOT NULL DEFAULT 0,
  `order_type` enum('I','S') NOT NULL DEFAULT 'I',
  `api_order` tinyint(4) NOT NULL DEFAULT 0,
  `cancel_mail` tinyint(4) NOT NULL DEFAULT 0,
  `paypal_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `auto_wallet_cron_flag` tinyint(4) NOT NULL DEFAULT 0,
  `razor_refund_id` varchar(255) NOT NULL,
  `offline_refund_flag` tinyint(4) NOT NULL DEFAULT 0,
  `source` varchar(20) NOT NULL DEFAULT 'in',
  `razor_capture_stat` varchar(50) DEFAULT 'No',
  `capture_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_order_taxes`
--

CREATE TABLE `https_order_taxes` (
  `ID` int(11) NOT NULL,
  `order_id` varchar(100) NOT NULL,
  `Tax_name` varchar(100) NOT NULL,
  `Tax_Type` varchar(20) NOT NULL,
  `Tax_define` decimal(10,2) NOT NULL,
  `tax_amount` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_product`
--

CREATE TABLE `https_product` (
  `ID` int(11) NOT NULL,
  `auth_id` int(11) NOT NULL DEFAULT 1,
  `brand_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `pr_visible` varchar(20) NOT NULL DEFAULT 'A',
  `title` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `ptitle` varchar(255) NOT NULL,
  `subtitle` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `slug` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `short_desc` text CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `content` longtext CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `notice_info` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `quantity` int(11) NOT NULL,
  `product_rating` varchar(10) NOT NULL,
  `product_tags` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `banner` varchar(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `product_datasheet` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `server_enabled` tinyint(4) NOT NULL DEFAULT 1,
  `min_num_of_additional_domain` int(11) NOT NULL,
  `max_num_of_additional_domain` int(11) NOT NULL,
  `num_of_server` int(11) NOT NULL,
  `additional_domain_enabled` tinyint(4) NOT NULL DEFAULT 1,
  `brand_switching_enabled` tinyint(4) NOT NULL DEFAULT 0,
  `currency_convert` enum('auto','manual') CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT 'auto',
  `featured` enum('Y','N') NOT NULL DEFAULT 'N',
  `popular` enum('Y','N') NOT NULL DEFAULT 'N',
  `display_order` int(11) NOT NULL,
  `trial_ssl` enum('Y','N') NOT NULL DEFAULT 'N',
  `price_override` enum('Y','N') NOT NULL DEFAULT 'N',
  `pr_type` char(2) NOT NULL,
  `api_prCode` varchar(40) NOT NULL,
  `api_certType` varchar(50) NOT NULL,
  `api_certTypeName` varchar(50) NOT NULL,
  `api_certValidation` varchar(50) NOT NULL,
  `contract_id` varchar(100) NOT NULL,
  `site_seal_pref` varchar(100) NOT NULL,
  `on_demand_scan` tinyint(4) NOT NULL DEFAULT 0,
  `re_enroll` int(11) NOT NULL,
  `comodo_free_products` tinyint(4) NOT NULL DEFAULT 0,
  `seo_title` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `seo_oneliner` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `seo_description` tinytext CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `seo_keyword` varchar(255) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL,
  `dated` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `H_Product_Key` varchar(30) NOT NULL,
  `in_promo` enum('Yes','No') NOT NULL DEFAULT 'No',
  `v_quantity` int(11) NOT NULL DEFAULT 0,
  `login_enabled` tinyint(4) NOT NULL DEFAULT 0,
  `is_legacy` tinyint(4) NOT NULL DEFAULT 0,
  `crosssell_product` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `https_setting_mgmt`
--

CREATE TABLE `https_setting_mgmt` (
  `ID` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `https_setting_mgmt`
--

INSERT INTO `https_setting_mgmt` (`ID`, `name`, `value`) VALUES
(1, 'SECRET_KEY', 'sandipanchakrabo'),
(2, 'DI_API_PASSWORD', 'oV1z4ClNmOn1emj5oS6+T56l5e/CJz+p4DHfIupW4YRXMUHRXduTPiQclKavMhRs46jrVstADeKbIn+fZw7+GIcXaoyS2rXq7+FOARUBFnO1gKW+nI6e/vSIEcLSsxY6pnUGxj1FRWSCbMuC4EEVgQ=='),
(3, 'CO_API_USERNAME', 'pR6AsBlDL33I1f3nk6yLIUVvzl9+oScbXj+Wqo+QAO8='),
(4, 'CO_API_PASSWORD', '59OR3BcPMHGp//oCom3Ya2pT22hZUTF+Q8slaUmjVWI=');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `https_acme_accounts`
--
ALTER TABLE `https_acme_accounts`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `ca_id` (`ca_id`),
  ADD KEY `prevalidation_id` (`prevalidation_id`),
  ADD KEY `acme_directory_url` (`acme_directory_url`),
  ADD KEY `acme_eab_key` (`acme_eab_key`),
  ADD KEY `acme_hmac_key` (`acme_hmac_key`);

--
-- Indexes for table `https_acme_prevalidation_contact`
--
ALTER TABLE `https_acme_prevalidation_contact`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `prevalidation_id` (`prevalidation_id`);

--
-- Indexes for table `https_acme_prevalidation_status`
--
ALTER TABLE `https_acme_prevalidation_status`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `prevalidation_id` (`prevalidation_id`);

--
-- Indexes for table `https_api_admin_contact`
--
ALTER TABLE `https_api_admin_contact`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `certificate_id` (`certificate_id`);

--
-- Indexes for table `https_api_cert_auth`
--
ALTER TABLE `https_api_cert_auth`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `certificate_id` (`certificate_id`);

--
-- Indexes for table `https_api_cert_comodo_md`
--
ALTER TABLE `https_api_cert_comodo_md`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `certificate_id` (`certificate_id`);

--
-- Indexes for table `https_api_cert_details`
--
ALTER TABLE `https_api_cert_details`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `geotrust_order_id` (`geotrust_order_id`),
  ADD KEY `certificate_id` (`certificate_id`);

--
-- Indexes for table `https_api_cert_info`
--
ALTER TABLE `https_api_cert_info`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `certificate_id` (`certificate_id`),
  ADD KEY `Country` (`Country`);

--
-- Indexes for table `https_api_modification_events`
--
ALTER TABLE `https_api_modification_events`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `certificate_id` (`certificate_id`);

--
-- Indexes for table `https_api_organization`
--
ALTER TABLE `https_api_organization`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `certificate_id` (`certificate_id`);

--
-- Indexes for table `https_api_shipping`
--
ALTER TABLE `https_api_shipping`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `certificate_id` (`certificate_id`);

--
-- Indexes for table `https_api_tech_contact`
--
ALTER TABLE `https_api_tech_contact`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `certificate_id` (`certificate_id`);

--
-- Indexes for table `https_brands`
--
ALTER TABLE `https_brands`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `https_certificates_data`
--
ALTER TABLE `https_certificates_data`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `cert_id` (`cert_id`);

--
-- Indexes for table `https_certificate_mgmt`
--
ALTER TABLE `https_certificate_mgmt`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `order_item_id` (`order_item_id`),
  ADD KEY `certificate_id` (`certificate_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `product_var_id` (`product_var_id`),
  ADD KEY `API_id` (`API_id`),
  ADD KEY `certificate_parent` (`certificate_parent`);

--
-- Indexes for table `https_customers`
--
ALTER TABLE `https_customers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cus_id` (`cus_id`);

--
-- Indexes for table `https_order_item`
--
ALTER TABLE `https_order_item`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `cert_order_id` (`cert_order_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `product_var_id` (`product_var_id`);

--
-- Indexes for table `https_order_mgmt`
--
ALTER TABLE `https_order_mgmt`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `promo_id` (`promo_id`),
  ADD KEY `payment_gateway_id` (`payment_gateway_id`),
  ADD KEY `customer_rs_id` (`customer_rs_id`);

--
-- Indexes for table `https_order_taxes`
--
ALTER TABLE `https_order_taxes`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `https_product`
--
ALTER TABLE `https_product`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `brand_id` (`brand_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `auth_id` (`auth_id`),
  ADD KEY `api_prCode` (`api_prCode`);

--
-- Indexes for table `https_setting_mgmt`
--
ALTER TABLE `https_setting_mgmt`
  ADD PRIMARY KEY (`ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `https_acme_accounts`
--
ALTER TABLE `https_acme_accounts`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `https_acme_prevalidation_contact`
--
ALTER TABLE `https_acme_prevalidation_contact`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `https_acme_prevalidation_status`
--
ALTER TABLE `https_acme_prevalidation_status`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `https_api_admin_contact`
--
ALTER TABLE `https_api_admin_contact`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_api_cert_auth`
--
ALTER TABLE `https_api_cert_auth`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_api_cert_comodo_md`
--
ALTER TABLE `https_api_cert_comodo_md`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_api_cert_details`
--
ALTER TABLE `https_api_cert_details`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_api_cert_info`
--
ALTER TABLE `https_api_cert_info`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_api_modification_events`
--
ALTER TABLE `https_api_modification_events`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_api_organization`
--
ALTER TABLE `https_api_organization`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_api_shipping`
--
ALTER TABLE `https_api_shipping`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_api_tech_contact`
--
ALTER TABLE `https_api_tech_contact`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_brands`
--
ALTER TABLE `https_brands`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_certificates_data`
--
ALTER TABLE `https_certificates_data`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_certificate_mgmt`
--
ALTER TABLE `https_certificate_mgmt`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_customers`
--
ALTER TABLE `https_customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_order_item`
--
ALTER TABLE `https_order_item`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_order_mgmt`
--
ALTER TABLE `https_order_mgmt`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_order_taxes`
--
ALTER TABLE `https_order_taxes`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_product`
--
ALTER TABLE `https_product`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `https_setting_mgmt`
--
ALTER TABLE `https_setting_mgmt`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
