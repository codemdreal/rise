SET NAMES utf8mb3;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL,
  `created_by` int NOT NULL,
  `action` enum('created','updated','deleted','bitbucket_notification_received','github_notification_received','sent','notified') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `log_type` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `log_type_title` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `log_type_id` int NOT NULL DEFAULT '0',
  `changes` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `log_for` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '0',
  `log_for_id` int NOT NULL DEFAULT '0',
  `log_for2` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `log_for_id2` int DEFAULT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `log_for` (`log_for`,`log_for_id`),
  KEY `log_for2` (`log_for2`,`log_for_id2`),
  KEY `log_type` (`log_type`,`log_type_id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_agents` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ai_service` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `base_model` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `embedding_model` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `app_actions` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_type` enum('text') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `parameters` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `system_prompt` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `max_output_tokens` int NOT NULL,
  `temperature` float NOT NULL,
  `status` enum('draft','active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `training_status` enum('not_applicable','training_pending','training_ongoing','completed','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_applicable',
  `files` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL,
  `created_by` int NOT NULL,
  `source_ids` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `deleted_source_ids` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_chat_messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `message` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int NOT NULL,
  `ai_agent_id` int NOT NULL,
  `chat_id` int NOT NULL DEFAULT '0',
  `files` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  `response_id` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_chats` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Untitled',
  `ai_agent_id` int NOT NULL,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `status` enum('active','transferred','closed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `assigned_to` int NOT NULL DEFAULT '0',
  `visitor_info` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_response_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `response_id` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `input_token` int NOT NULL,
  `output_token` int NOT NULL,
  `created_at` datetime NOT NULL,
  `created_by` int NOT NULL,
  `action` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_training_data_sources` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `file_name` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_id` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `service_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` double NOT NULL,
  `created_at` datetime NOT NULL,
  `created_by` int NOT NULL,
  `source_type` enum('file','text_snippet','excel_file','kb_articles','url') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_vector_data` (
  `id` int NOT NULL AUTO_INCREMENT,
  `source_id` int NOT NULL,
  `prompt` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `context` enum('kb_article') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `context_id` int NOT NULL,
  `created_at` datetime NOT NULL,
  `created_by` int NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_vector_data_status` (
  `id` int NOT NULL AUTO_INCREMENT,
  `vector_data_id` int NOT NULL,
  `agent_id` int NOT NULL,
  `status` enum('draft','processing','completed','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_at` datetime NOT NULL,
  `created_by` int NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `announcements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `created_by` int NOT NULL,
  `share_with` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `created_at` datetime NOT NULL,
  `files` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `read_by` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `article_helpful_status` (
  `id` int NOT NULL AUTO_INCREMENT,
  `article_id` int NOT NULL,
  `status` enum('yes','no') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `feedback` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `created_by` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `article_id` (`article_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `status` enum('incomplete','pending','approved','rejected','deleted') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'incomplete',
  `user_id` int NOT NULL,
  `in_time` datetime NOT NULL,
  `out_time` datetime DEFAULT NULL,
  `checked_by` int DEFAULT NULL,
  `note` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `checked_at` datetime DEFAULT NULL,
  `reject_reason` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `checked_by` (`checked_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `automation_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `matching_type` enum('match_any','match_all') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `event_name` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `conditions` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `actions` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `related_to` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'active',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `checklist_groups` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `checklists` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `checklist_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `is_checked` int NOT NULL DEFAULT '0',
  `task_id` int NOT NULL DEFAULT '0',
  `sort` double NOT NULL DEFAULT '1',
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `checklist_template` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `ci_sessions` (
  `id` varchar(128) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `data` blob NOT NULL,
  KEY `ci_sessions_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_groups` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `client_wallet` (
  `id` int NOT NULL AUTO_INCREMENT,
  `amount` double NOT NULL,
  `payment_date` date NOT NULL,
  `note` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `client_id` int NOT NULL,
  `created_by` int DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `clients` (
  `id` int NOT NULL AUTO_INCREMENT,
  `company_name` varchar(150) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `type` enum('organization','person') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'organization',
  `address` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `city` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `state` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `zip` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `country` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `created_date` datetime DEFAULT NULL,
  `website` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `phone` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `currency_symbol` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `starred_by` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `group_ids` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `is_lead` tinyint(1) NOT NULL DEFAULT '0',
  `lead_status_id` int NOT NULL,
  `owner_id` int NOT NULL,
  `created_by` int NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `lead_source_id` int NOT NULL,
  `last_lead_status` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `client_migration_date` date DEFAULT NULL,
  `vat_number` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `gst_number` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `stripe_customer_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `stripe_card_ending_digit` int NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `disable_online_payment` tinyint(1) NOT NULL DEFAULT '0',
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `managers` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `owner_id` (`owner_id`),
  KEY `created_by` (`created_by`),
  KEY `lead_source_id` (`lead_source_id`),
  KEY `is_lead` (`is_lead`),
  KEY `lead_status_id` (`lead_status_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `company` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `address` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `phone` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `email` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `website` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `vat_number` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `gst_number` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `logo` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `company` (`id`, `name`, `address`, `phone`, `email`, `website`, `vat_number`, `gst_number`, `is_default`, `logo`, `deleted`) VALUES ('1', 'Company Name', '', '', '', '', '', '', '1', '', '0');

CREATE TABLE IF NOT EXISTS `contract_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `quantity` double NOT NULL,
  `unit_type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `rate` double NOT NULL,
  `total` double NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `contract_id` int NOT NULL,
  `item_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `contract_templates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `template` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `contract_templates` (`id`, `title`, `template`, `deleted`) VALUES ('1', 'Template 3.7', '<p>&nbsp;</p>\r\n<table class=\"table\" style=\"background-color: #3d3d3d; color: #ffffff; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"text-align: center; width: 100%;\">\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<div><span style=\"font-size: 40px;\"><strong>{CONTRACT_TITLE}</strong></span></div>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p style=\"text-align: justify;\">This contract states the terms and conditions that shall govern the contractual agreement between {COMPANY_NAME} (the Service Provider) and {CONTRACT_TO_COMPANY_NAME} (the Client) who agrees to be bound by the terms of the contract.</p>\r\n<table style=\"margin-top: 0px; margin-bottom: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"padding: 0px; width: 100%;\">\r\n<div style=\"margin-top: 20px;\">\r\n<div style=\"text-align: center;\">\r\n<div style=\"font-size: 30px;\">{CONTRACT_ID}</div>\r\n<table style=\"margin-top: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">\r\n<div style=\"border-bottom: 5px solid #ff9800;\">&nbsp;</div>\r\n</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n</div>\r\n</div>\r\n</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<div>Contract Date: {CONTRACT_DATE}<br>Expiry Date: {CONTRACT_EXPIRY_DATE}</div>\r\n<table style=\"width: 100%; padding-top: 30px; margin-top: 0px;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"width: 50%; padding-left: 0; padding-right: 10px;\">\r\n<p>Client</p>\r\n{CONTRACT_TO_INFO}</td>\r\n<td style=\"width: 50%; padding-left: 10px;\">\r\n<p>Service Provider</p>\r\n{COMPANY_INFO}</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<p>&nbsp;</p>\r\n<table style=\"margin-top: 0px; margin-bottom: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"padding: 0px; width: 100%;\">\r\n<div style=\"margin-top: 20px;\">\r\n<div style=\"text-align: center;\">\r\n<div style=\"font-size: 30px;\">Service Details</div>\r\n<table style=\"margin-top: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"width: 14.4239%;\">&nbsp;</td>\r\n<td style=\"width: 14.4239%;\">&nbsp;</td>\r\n<td style=\"width: 14.4239%;\">&nbsp;</td>\r\n<td style=\"width: 14.4239%;\">\r\n<div style=\"border-bottom: 5px solid #ff9800;\">&nbsp;</div>\r\n</td>\r\n<td style=\"width: 14.4239%;\">&nbsp;</td>\r\n<td style=\"width: 14.4239%;\">&nbsp;</td>\r\n<td style=\"width: 12.8504%;\">&nbsp;</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n</div>\r\n</div>\r\n</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<p style=\"text-align: justify;\">The specific scope, timeline, and any additional requirements related to the services shall be detailed in a separate document or statement of work, which shall form an integral part of this contract.</p>\r\n<p>&nbsp;</p>\r\n<p>{CONTRACT_ITEMS}</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<table style=\"margin-top: 0px; margin-bottom: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"padding: 0px; width: 100%;\">\r\n<div style=\"margin-top: 20px;\">\r\n<div style=\"text-align: center;\">\r\n<div style=\"font-size: 30px;\">1. Service Policy</div>\r\n<table style=\"margin-top: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">\r\n<div style=\"border-bottom: 5px solid #ff9800;\">&nbsp;</div>\r\n</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n</div>\r\n</div>\r\n</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<p style=\"text-align: justify;\">The Service Policy outlines the terms and conditions governing the provision of services by Service Provider to the Client. It encompasses guidelines regarding service delivery, quality standards, support mechanisms, and dispute resolution procedures. The Service Provider is committed to upholding the highest level of professionalism, responsiveness, and customer satisfaction in delivering the agreed upon services.</p>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p style=\"text-align: justify;\">Any deviations from the Service Policy shall be communicated promptly and resolved in a timely manner to ensure seamless collaboration and adherence to the mutual objectives outlined in the contract.</p>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<table style=\"margin-top: 0px; margin-bottom: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"padding: 0px; width: 100%;\">\r\n<div style=\"margin-top: 20px;\">\r\n<div style=\"text-align: center;\">\r\n<div style=\"font-size: 30px;\">2. Delivery</div>\r\n<table style=\"margin-top: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">\r\n<div style=\"border-bottom: 5px solid #ff9800;\">&nbsp;</div>\r\n</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n</div>\r\n</div>\r\n</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<p style=\"text-align: justify;\">The Service Provider will commence delivery of services upon receipt of a signed contract and any necessary initial payments as specified. Delivery timelines and milestones will be outlined in the project schedule or statement of work provided to the Client. The Service Provider will make reasonable efforts to meet agreed-upon deadlines and milestones, keeping the Client informed of any delays or changes to the delivery schedule. Delivery methods may vary depending on the nature of the services and may include in-person meetings, electronic communication, or physical shipment of goods.</p>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p style=\"text-align: justify;\">Upon completion of the services, the Client will be provided with deliverables as outlined in the project scope or statement of work, with any necessary documentation or training materials included as specified.</p>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<table style=\"margin-top: 0px; margin-bottom: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"padding: 0px; width: 100%;\">\r\n<div style=\"margin-top: 20px;\">\r\n<div style=\"text-align: center;\">\r\n<div style=\"font-size: 30px;\">3. Intellectual property rights</div>\r\n<table style=\"margin-top: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">\r\n<div style=\"border-bottom: 5px solid #ff9800;\">&nbsp;</div>\r\n</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n</div>\r\n</div>\r\n</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<p style=\"text-align: justify;\">All intellectual property rights, including but not limited to copyrights, patents, trademarks, and trade secrets, associated with the services provided under this contract shall remain the exclusive property of the originating party unless otherwise agreed upon in writing. The Service Provider retains ownership of any proprietary methodologies, technologies, or materials utilized in delivering the services, and the Client agrees not to reproduce, distribute, or disclose such intellectual property without prior written consent.</p>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p style=\"text-align: justify;\">Any intellectual property created or developed during the course of providing the services shall be jointly owned by both parties unless otherwise specified in a separate agreement. Any use or exploitation of intellectual property rights beyond the scope of this contract requires the express written consent of the owning party.</p>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<table style=\"margin-top: 0px; margin-bottom: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"padding: 0px; width: 100%;\">\r\n<div style=\"margin-top: 20px;\">\r\n<div style=\"text-align: center;\">\r\n<div style=\"font-size: 30px;\">4. Confidentiality</div>\r\n<table style=\"margin-top: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">\r\n<div style=\"border-bottom: 5px solid #ff9800;\">&nbsp;</div>\r\n</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n</div>\r\n</div>\r\n</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<p style=\"text-align: justify;\">Both parties agree to maintain strict confidentiality regarding any proprietary or sensitive information disclosed during the course of this contract. This includes but is not limited to trade secrets, business strategies, financial information, and client data. The Service Provider shall take all necessary precautions to prevent unauthorized access or disclosure of confidential information and shall only share such information with authorized personnel directly involved in fulfilling the obligations of this contract.</p>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p style=\"text-align: justify;\">The Client agrees not to disclose any confidential information obtained from the Service Provider to any third parties without prior written consent. This confidentiality obligation shall survive the termination of this contract and continue indefinitely thereafter.</p>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p>&nbsp;</p>\r\n<table style=\"margin-top: 0px; margin-bottom: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"padding: 0px; width: 100%;\">\r\n<div style=\"margin-top: 20px;\">\r\n<div style=\"text-align: center;\">\r\n<div style=\"font-size: 30px;\">5. Support</div>\r\n<table style=\"margin-top: 10px; width: 100%;\">\r\n<tbody>\r\n<tr>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">\r\n<div style=\"border-bottom: 5px solid #ff9800;\">&nbsp;</div>\r\n</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n<td style=\"width: 14.5125%;\">&nbsp;</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n</div>\r\n</div>\r\n</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<p style=\"text-align: justify;\">The Service Provider agrees to provide reasonable support and assistance to the Client during the term of this contract. Support may include but is not limited to troubleshooting, technical assistance, and guidance related to the services provided. The Service Provider will make commercially reasonable efforts to respond promptly to inquiries and requests for support from the Client, within the parameters specified in the service level agreement (SLA) or support agreement. Support will be provided during normal business hours unless otherwise agreed upon. Any additional support beyond the scope outlined in this contract may be subject to additional fees or terms as mutually agreed upon by both parties.</p>\r\n<p style=\"text-align: justify;\">&nbsp;</p>\r\n<p style=\"text-align: justify;\">{CONTRACT_NOTE}</p>', '0');

CREATE TABLE IF NOT EXISTS `contracts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `client_id` int NOT NULL,
  `project_id` int NOT NULL,
  `contract_date` date NOT NULL,
  `valid_until` date NOT NULL,
  `note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `last_email_sent_date` date DEFAULT NULL,
  `status` enum('draft','sent','accepted','declined') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'draft',
  `tax_id` int NOT NULL DEFAULT '0',
  `tax_id2` int NOT NULL DEFAULT '0',
  `discount_type` enum('before_tax','after_tax') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `discount_amount` double NOT NULL,
  `discount_amount_type` enum('percentage','fixed_amount') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `content` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `public_key` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `accepted_by` int NOT NULL DEFAULT '0',
  `staff_signed_by` int NOT NULL DEFAULT '0',
  `meta_data` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `files` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `company_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `display_id` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `custom_field_values` (
  `id` int NOT NULL AUTO_INCREMENT,
  `related_to_type` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `related_to_id` int NOT NULL,
  `custom_field_id` int NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `related_to_type` (`related_to_type`),
  KEY `related_to_id` (`related_to_id`),
  KEY `custom_field_id` (`custom_field_id`),
  KEY `related_to_id_custom_field_id` (`related_to_id`,`custom_field_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `custom_fields` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `title_language_key` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `placeholder_language_key` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `show_in_embedded_form` tinyint NOT NULL DEFAULT '0',
  `placeholder` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `template_variable_name` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `options` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `field_type` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `related_to` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` int NOT NULL,
  `required` tinyint(1) NOT NULL DEFAULT '0',
  `add_filter` tinyint(1) NOT NULL DEFAULT '0',
  `show_in_table` tinyint(1) NOT NULL DEFAULT '0',
  `show_in_invoice` tinyint(1) NOT NULL DEFAULT '0',
  `show_in_estimate` tinyint(1) NOT NULL DEFAULT '0',
  `show_in_contract` tinyint(1) NOT NULL DEFAULT '0',
  `show_in_order` tinyint(1) NOT NULL DEFAULT '0',
  `show_in_proposal` tinyint(1) NOT NULL DEFAULT '0',
  `visible_to_admins_only` tinyint(1) NOT NULL DEFAULT '0',
  `hide_from_clients` tinyint(1) NOT NULL DEFAULT '0',
  `disable_editing_by_clients` tinyint(1) NOT NULL DEFAULT '0',
  `editable_by_admins_only` tinyint(1) NOT NULL DEFAULT '0',
  `show_on_kanban_card` tinyint(1) NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `show_in_subscription` tinyint(1) NOT NULL DEFAULT '0',
  `display_settings` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `related_to` (`related_to`),
  KEY `field_type` (`field_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `custom_widgets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `content` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `show_title` tinyint(1) NOT NULL DEFAULT '0',
  `show_border` tinyint(1) NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `dashboards` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `data` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `color` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `e_invoice_templates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` tinytext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `template` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `context` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `context_id` int NOT NULL DEFAULT '0',
  `template_name` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `to_email` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `cc` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `bcc` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `reply_to` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `from_email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `subject` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `message` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `message_hidden` tinyint(1) NOT NULL DEFAULT '0',
  `attachments` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `protocol` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `status` enum('pending','sent','failed') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'pending',
  `error` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int NOT NULL DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `context` (`context`,`context_id`),
  KEY `status` (`status`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_templates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `template_name` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `email_subject` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `default_message` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `custom_message` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `template_type` enum('default','custom') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'default',
  `language` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `email_templates` (`id`, `template_name`, `email_subject`, `default_message`, `custom_message`, `template_type`, `language`, `deleted`) VALUES ('1', 'login_info', 'Login details', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Your account is ready</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {USER_FIRST_NAME} {USER_LAST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">An account has been created for you. Use the details below to sign in.</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Email</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">{USER_LOGIN_EMAIL}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Password</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b; font-family: Menlo, Consolas, Courier New, monospace;\">{USER_LOGIN_PASSWORD}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{DASHBOARD_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">Sign in</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">Or open this link: <a href=\"{DASHBOARD_URL}\" target=\"_blank\" style=\"color: #18181b;\">{DASHBOARD_URL}</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">For your security, please change your password after you sign in.</p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('2', 'reset_password', 'Reset password', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Reset your password</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {ACCOUNT_HOLDER_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">We received a request to reset the password for your account. Click the button below to choose a new password.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{RESET_PASSWORD_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">Reset password</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">Or open this link: <a href=\"{RESET_PASSWORD_URL}\" target=\"_blank\" style=\"color: #18181b;\">{RESET_PASSWORD_URL}</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">If you didn\'t request a password reset, you can safely ignore this email. Your password will not change.</p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('3', 'team_member_invitation', 'You\'re invited to join the team', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">You\'re invited to join the team</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{INVITATION_SENT_BY} has invited you to join their team.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{INVITATION_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">Accept invitation</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">Or open this link: <a href=\"{INVITATION_URL}\" target=\"_blank\" style=\"color: #18181b;\">{INVITATION_URL}</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">If you don\'t want to accept this invitation, you can ignore this email.</p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('4', 'send_invoice', 'New invoice', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Invoice {INVOICE_FULL_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Thank you for your business. Your invoice is attached to this email.</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Balance due</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">{BALANCE_DUE}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Due date</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{DUE_DATE}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{INVOICE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View invoice</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('5', 'signature', 'Signature', '<p style=\"margin: 0; font-size: 13px; line-height: 20px; color: #71717a;\">Powered by <a href=\"https://fairsketch.com/\" target=\"_blank\" style=\"color: #71717a;\">fairsketch</a></p>', '', 'default', '', '0'),
('6', 'client_contact_invitation', 'You\'re invited to the client portal', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">You\'re invited to the client portal</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{INVITATION_SENT_BY} has invited you to join the client portal.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{INVITATION_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">Accept invitation</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">Or open this link: <a href=\"{INVITATION_URL}\" target=\"_blank\" style=\"color: #18181b;\">{INVITATION_URL}</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">If you don\'t want to accept this invitation, you can ignore this email.</p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('7', 'ticket_created', 'Ticket #{TICKET_ID} - {TICKET_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Ticket #{TICKET_ID} opened</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\"><strong>{TICKET_TITLE}</strong></p>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{TICKET_CONTENT}</div>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{TICKET_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View ticket</a></p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Regards,<br>{USER_NAME}</p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('8', 'ticket_commented', 'Ticket #{TICKET_ID} - {TICKET_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">New reply on ticket #{TICKET_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\"><strong>{TICKET_TITLE}</strong></p>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{TICKET_CONTENT}</div>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{TICKET_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View ticket</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('9', 'ticket_closed', 'Ticket #{TICKET_ID} - {TICKET_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Ticket #{TICKET_ID} closed</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">The ticket <strong>{TICKET_TITLE}</strong> has been closed by {USER_NAME}.</p>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{TICKET_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View ticket</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('10', 'ticket_reopened', 'Ticket #{TICKET_ID} - {TICKET_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Ticket #{TICKET_ID} reopened</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">The ticket <strong>{TICKET_TITLE}</strong> has been reopened by {USER_NAME}.</p>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{TICKET_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View ticket</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('11', 'general_notification', '{EVENT_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<p style=\"margin: 0 0 8px 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">{APP_TITLE}</p>\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">{EVENT_TITLE}</h1>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{EVENT_DETAILS}</div>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{NOTIFICATION_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View details</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('12', 'invoice_payment_confirmation', 'Payment received', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Payment received</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">We have received your payment of {PAYMENT_AMOUNT} for invoice {INVOICE_FULL_ID}. Thank you for your business.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{INVOICE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View invoice</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('13', 'message_received', '{SUBJECT}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">{USER_NAME} sent you a message</h1>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{MESSAGE_CONTENT}</div>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{MESSAGE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">Reply</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('14', 'invoice_due_reminder_before_due_date', 'Invoice due reminder', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Invoice due reminder</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">This is a friendly reminder that invoice {INVOICE_FULL_ID} is due on {DUE_DATE}. Please make the payment by the due date.</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Balance due</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">{BALANCE_DUE}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Due date</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{DUE_DATE}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{INVOICE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View invoice</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">If you have already paid, please ignore this email.</p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('15', 'invoice_overdue_reminder', 'Invoice overdue reminder', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Invoice overdue</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">This is a reminder that invoice {INVOICE_FULL_ID} is overdue. Please make the payment as soon as possible.</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Balance due</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">{BALANCE_DUE}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Due date</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{DUE_DATE}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{INVOICE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View invoice</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">If you have already paid, please ignore this email.</p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('16', 'recurring_invoice_creation_reminder', 'Recurring invoice creation reminder', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Upcoming recurring invoice</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">This is a reminder that a new invoice will be created from the recurring invoice {INVOICE_FULL_ID} on {NEXT_RECURRING_DATE}.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{INVOICE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View invoice</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('17', 'project_task_deadline_reminder', 'Project task deadline reminder', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<p style=\"margin: 0 0 8px 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">{APP_TITLE}</p>\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Task deadline reminder</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">The following tasks are due on {DEADLINE}:</p>\n<div style=\"margin: 0 0 24px 0; font-size: 14px; line-height: 22px;\">{TASKS_LIST}</div>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('18', 'estimate_sent', 'New estimate', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Estimate #{ESTIMATE_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Your estimate is attached to this email.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{ESTIMATE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View estimate</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('19', 'estimate_request_received', 'Estimate request received', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">New estimate request</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{CONTACT_FIRST_NAME} {CONTACT_LAST_NAME} has sent a new estimate request (#{ESTIMATE_REQUEST_ID}).</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{ESTIMATE_REQUEST_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View request</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('20', 'estimate_rejected', 'Estimate rejected', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Estimate #{ESTIMATE_ID} rejected</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Estimate #{ESTIMATE_ID} has been rejected.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{ESTIMATE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View estimate</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('21', 'estimate_accepted', 'Estimate accepted', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Estimate #{ESTIMATE_ID} accepted</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Estimate #{ESTIMATE_ID} has been accepted.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{ESTIMATE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View estimate</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('22', 'new_client_greetings', 'Welcome!', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Welcome to {COMPANY_NAME}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Thank you for creating an account. We\'re glad to have you with us.</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">You can sign in to your dashboard at any time.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{DASHBOARD_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">Go to dashboard</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('23', 'verify_email', 'Please verify your email', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Verify your email</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Click the button below to verify your email address and complete your sign-up.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{VERIFY_EMAIL_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">Verify email</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">Or open this link: <a href=\"{VERIFY_EMAIL_URL}\" target=\"_blank\" style=\"color: #18181b;\">{VERIFY_EMAIL_URL}</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">If you didn\'t request this, you can safely ignore this email.</p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('24', 'new_order_received', 'New order received', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">New order #{ORDER_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">A new order has been received from {CONTACT_FIRST_NAME} {CONTACT_LAST_NAME}. The order is attached to this email.</p>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{ORDER_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View order</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('25', 'order_status_updated', 'Order status updated', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Order #{ORDER_ID} updated</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Your order has been updated. The latest copy is attached to this email. Thank you for your business.</p>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{ORDER_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View order</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('26', 'proposal_sent', 'Proposal sent', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Proposal #{PROPOSAL_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">We have prepared a proposal for you. Click the button below to view it.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{PROPOSAL_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View proposal</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">Public link: <a href=\"{PUBLIC_PROPOSAL_URL}\" target=\"_blank\" style=\"color: #18181b;\">{PUBLIC_PROPOSAL_URL}</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('27', 'project_completed', 'Project completed', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Project #{PROJECT_ID} completed</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">The project <strong>{PROJECT_TITLE}</strong> has been completed by {USER_NAME}.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{PROJECT_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View project</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('28', 'proposal_accepted', 'Proposal accepted', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Proposal #{PROPOSAL_ID} accepted</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Proposal #{PROPOSAL_ID} has been accepted.</p>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{PROPOSAL_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View proposal</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('29', 'proposal_rejected', 'Proposal rejected', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Proposal #{PROPOSAL_ID} rejected</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Proposal #{PROPOSAL_ID} has been rejected.</p>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{PROPOSAL_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View proposal</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('30', 'estimate_commented', 'Estimate #{ESTIMATE_ID}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">New comment on estimate #{ESTIMATE_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{USER_NAME} wrote:</p>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{COMMENT_CONTENT}</div>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{ESTIMATE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View estimate</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('31', 'contract_sent', 'Contract sent', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Contract #{CONTRACT_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">We have prepared a contract for you. Click the button below to view it.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{CONTRACT_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View contract</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">Public link: <a href=\"{PUBLIC_CONTRACT_URL}\" target=\"_blank\" style=\"color: #18181b;\">{PUBLIC_CONTRACT_URL}</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('32', 'contract_accepted', 'Contract accepted', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Contract #{CONTRACT_ID} accepted</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Contract #{CONTRACT_ID} has been accepted.</p>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{CONTRACT_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View contract</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('33', 'contract_rejected', 'Contract rejected', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Contract #{CONTRACT_ID} rejected</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Contract #{CONTRACT_ID} has been rejected.</p>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{CONTRACT_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View contract</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('34', 'invoice_manual_payment_added', 'Manual payment added', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Payment added</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">A new payment has been added to invoice {INVOICE_FULL_ID}.</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Amount</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">{PAYMENT_AMOUNT}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Added by</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{ADDED_BY}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{INVOICE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View invoice</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('35', 'subscription_request_sent', 'New subscription request', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">New subscription request</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">You have a new subscription request for <strong>{SUBSCRIPTION_TITLE}</strong>. Click the button below to review it.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{SUBSCRIPTION_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View subscription</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('36', 'announcement_created', '{ANNOUNCEMENT_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<p style=\"margin: 0 0 8px 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Announcement</p>\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">{ANNOUNCEMENT_TITLE}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{USER_NAME} has posted a new announcement.</p>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{ANNOUNCEMENT_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View announcement</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('37', 'task_general', '{TASK_TITLE} (Task #{TASK_ID})', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">{EVENT_TITLE}</h1>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Task</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">#{TASK_ID} - {TASK_TITLE}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">{CONTEXT_LABEL}</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{CONTEXT_TITLE}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{TASK_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View task</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('38', 'task_assigned', '{TASK_TITLE} (Task #{TASK_ID})', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Task assigned</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{USER_NAME} assigned a task to {ASSIGNED_TO_USER_NAME}.</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Task</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">#{TASK_ID} - {TASK_TITLE}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">{CONTEXT_LABEL}</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{CONTEXT_TITLE}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{TASK_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View task</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('39', 'task_commented', '{TASK_TITLE} (Task #{TASK_ID})', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">New comment on a task</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{USER_NAME} commented on a task.</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Task</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">#{TASK_ID} - {TASK_TITLE}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">{CONTEXT_LABEL}</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{CONTEXT_TITLE}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{TASK_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View task</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('40', 'subscription_started', 'Subscription started', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Subscription started</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Your subscription <strong>{SUBSCRIPTION_TITLE}</strong> has started.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{SUBSCRIPTION_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View subscription</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('41', 'subscription_invoice_created_via_cron_job', 'New invoice generated from subscription', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Invoice {INVOICE_FULL_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Thank you for your business. A new invoice for your subscription <strong>{SUBSCRIPTION_TITLE}</strong> has been generated and is attached to this email.</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Balance due</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">{BALANCE_DUE}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Due date</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{DUE_DATE}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{INVOICE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View invoice</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('42', 'send_credit_note', 'New credit note', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Credit note {CREDIT_NOTE_FULL_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Invoice {INVOICE_FULL_ID} has been credited. The credit note is attached to this email.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{CREDIT_NOTE_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View credit note</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('43', 'subscription_cancelled', 'Subscription cancelled', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Subscription cancelled</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">The subscription <strong>{SUBSCRIPTION_TITLE}</strong> has been cancelled by {CANCELLED_BY}.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{SUBSCRIPTION_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View subscription</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('44', 'proposal_commented', 'Proposal #{PROPOSAL_ID}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">New comment on proposal #{PROPOSAL_ID}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{USER_NAME} wrote:</p>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{COMMENT_CONTENT}</div>\n<p style=\"margin: 8px 0 0 0;\"><a href=\"{PROPOSAL_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View proposal</a></p>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('45', 'subscription_renewal_reminder', 'Subscription renewal reminder', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Subscription renewal reminder</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi {CONTACT_FIRST_NAME},</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">This is a reminder that your subscription <strong>{SUBSCRIPTION_TITLE}</strong> will renew on {NEXT_RENEW_DATE}. Please make sure your payment details are up to date to avoid any interruption to your service.</p>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{SUBSCRIPTION_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View subscription</a></p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">If you have already renewed your subscription, please ignore this email.</p>\n<p style=\"margin: 0 0 8px 0; font-size: 13px; line-height: 20px; color: #71717a;\">Thank you for your continued support.</p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('46', 'upcoming_event', 'Upcoming event', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Upcoming event</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Here are the details of an upcoming event:</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Title</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">{EVENT_TITLE}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Time</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{EVENT_DATE_TIME}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<div style=\"margin: 0 0 24px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{EVENT_DESCRIPTION}</div>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{EVENT_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View event</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('47', 'upcoming_reminder', 'Upcoming reminder', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">Upcoming reminder</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Hi,</p>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">Here are the details of an upcoming reminder:</p>\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" style=\"width: 100%; border-spacing: 0; margin: 0 0 24px 0; background-color: #f4f4f5; border-radius: 6px;\">\n<tbody>\n<tr>\n<td style=\"padding: 16px 20px;\">\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Title</p>\n<p style=\"margin: 0 0 12px 0; font-size: 15px; line-height: 22px; color: #18181b;\">{REMINDER_TITLE}</p>\n<p style=\"margin: 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Time</p>\n<p style=\"margin: 0 0 0 0; font-size: 15px; line-height: 22px; color: #18181b;\">{REMINDER_DATE_TIME}</p>\n</td>\n</tr>\n</tbody>\n</table>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{REMINDER_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View reminder</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('48', 'store_item_comment_created', 'New comment on {ITEM_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<p style=\"margin: 0 0 8px 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">New comment</p>\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">{ITEM_TITLE}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{USER_NAME} wrote a new comment.</p>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{COMMENT_CONTENT}</div>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{ITEM_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View comment</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('49', 'store_item_comment_replied', 'New reply on {ITEM_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<p style=\"margin: 0 0 8px 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">New reply</p>\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">{ITEM_TITLE}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{USER_NAME} replied to a comment.</p>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{COMMENT_CONTENT}</div>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{ITEM_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View reply</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('50', 'store_item_review_submitted', 'New review on {ITEM_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<p style=\"margin: 0 0 8px 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">New review</p>\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">{ITEM_TITLE}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{USER_NAME} rated this item {REVIEW_RATING}.</p>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{REVIEW_CONTENT}</div>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{ITEM_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View review</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0'),
('51', 'store_item_review_replied', 'Reply to your review of {ITEM_TITLE}', '<div style=\"background-color: #f4f4f5; padding: 40px 16px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<table width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"width: 100%; max-width: 560px; border-spacing: 0; margin: 0 auto; background-color: #ffffff; border: 1px solid #e4e4e7; border-radius: 8px; border-collapse: separate;\">\n<tbody>\n<tr>\n<td style=\"padding: 32px; font-family: -apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica, Arial, sans-serif;\">\n<p style=\"margin: 0 0 8px 0; font-size: 12px; line-height: 18px; color: #71717a; text-transform: uppercase; letter-spacing: 0.5px;\">Reply to your review</p>\n<h1 style=\"margin: 0 0 16px 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #18181b;\">{ITEM_TITLE}</h1>\n<p style=\"margin: 0 0 16px 0; font-size: 15px; line-height: 24px; color: #3f3f46;\">{USER_NAME} replied to your review.</p>\n<div style=\"margin: 0 0 24px 0; padding: 12px 20px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; line-height: 24px; color: #3f3f46;\">{REPLY_CONTENT}</div>\n<p style=\"margin: 8px 0 24px 0;\"><a href=\"{ITEM_URL}\" target=\"_blank\" style=\"display: inline-block; background-color: #18181b; color: #ffffff; font-size: 15px; font-weight: 600; line-height: 20px; text-decoration: none; padding: 12px 28px; border-radius: 6px;\">View reply</a></p>\n<hr style=\"margin: 24px 0 20px 0; border: 0; border-top: 1px solid #e4e4e7;\">\n<div style=\"font-size: 13px; line-height: 20px; color: #71717a;\">{SIGNATURE}</div>\n</td>\n</tr>\n</tbody>\n</table>\n</div>', '', 'default', '', '0');

CREATE TABLE IF NOT EXISTS `estimate_comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `estimate_id` int NOT NULL DEFAULT '0',
  `files` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `estimate_forms` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `assigned_to` int NOT NULL,
  `public` tinyint(1) NOT NULL DEFAULT '0',
  `enable_attachment` tinyint NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `estimate_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `quantity` double NOT NULL,
  `unit_type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `rate` double NOT NULL,
  `total` double NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `estimate_id` int NOT NULL,
  `item_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `estimate_requests` (
  `id` int NOT NULL AUTO_INCREMENT,
  `estimate_form_id` int NOT NULL,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `client_id` int NOT NULL,
  `lead_id` int NOT NULL,
  `assigned_to` int NOT NULL,
  `status` enum('new','processing','hold','canceled','estimated') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'new',
  `files` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `estimates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `estimate_request_id` int NOT NULL DEFAULT '0',
  `estimate_date` date NOT NULL,
  `valid_until` date NOT NULL,
  `note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `last_email_sent_date` date DEFAULT NULL,
  `status` enum('draft','sent','accepted','declined') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'draft',
  `tax_id` int NOT NULL DEFAULT '0',
  `tax_id2` int NOT NULL DEFAULT '0',
  `discount_type` enum('before_tax','after_tax') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `discount_amount` double NOT NULL,
  `discount_amount_type` enum('percentage','fixed_amount') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `project_id` int NOT NULL DEFAULT '0',
  `accepted_by` int NOT NULL DEFAULT '0',
  `meta_data` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `created_by` int NOT NULL,
  `signature` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `public_key` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `company_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `display_id` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_tracker` (
  `id` int NOT NULL AUTO_INCREMENT,
  `event_type` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `context` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `context_id` int NOT NULL,
  `read_count` int DEFAULT NULL,
  `status` enum('new','read') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT 'new',
  `last_read_time` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `logs` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `random_id` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `events` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `created_by` int NOT NULL,
  `location` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `client_id` int NOT NULL DEFAULT '0',
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `share_with` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `editable_google_event` tinyint(1) NOT NULL DEFAULT '0',
  `google_event_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  `lead_id` int NOT NULL DEFAULT '0',
  `ticket_id` int NOT NULL DEFAULT '0',
  `project_id` int NOT NULL DEFAULT '0',
  `task_id` int NOT NULL DEFAULT '0',
  `proposal_id` int NOT NULL DEFAULT '0',
  `contract_id` int NOT NULL DEFAULT '0',
  `subscription_id` int NOT NULL DEFAULT '0',
  `invoice_id` int NOT NULL DEFAULT '0',
  `order_id` int NOT NULL DEFAULT '0',
  `estimate_id` int NOT NULL DEFAULT '0',
  `related_user_id` int NOT NULL DEFAULT '0',
  `next_recurring_time` datetime DEFAULT NULL,
  `no_of_cycles_completed` int NOT NULL DEFAULT '0',
  `snoozing_time` datetime DEFAULT NULL,
  `reminder_status` enum('new','shown','done') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'new',
  `type` enum('event','reminder') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'event',
  `color` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `recurring` int NOT NULL DEFAULT '0',
  `repeat_every` int NOT NULL DEFAULT '0',
  `repeat_type` enum('days','weeks','months','years') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `no_of_cycles` int NOT NULL DEFAULT '0',
  `last_start_date` date DEFAULT NULL,
  `recurring_dates` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `confirmed_by` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `rejected_by` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `files` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `event_id` int DEFAULT '0',
  `public_holiday` tinyint DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  KEY `project_id` (`project_id`),
  KEY `task_id` (`task_id`),
  KEY `recurring` (`recurring`),
  KEY `start_date` (`start_date`),
  KEY `end_date` (`end_date`),
  KEY `client_id` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `expense_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `expense_categories` (`id`, `title`, `deleted`) VALUES ('1', 'Miscellaneous expense', '0');

CREATE TABLE IF NOT EXISTS `expenses` (
  `id` int NOT NULL AUTO_INCREMENT,
  `expense_date` date NOT NULL,
  `category_id` int NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `amount` double NOT NULL,
  `files` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `project_id` int NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `tax_id` int NOT NULL DEFAULT '0',
  `tax_id2` int NOT NULL DEFAULT '0',
  `client_id` int NOT NULL DEFAULT '0',
  `recurring` tinyint NOT NULL DEFAULT '0',
  `recurring_expense_id` tinyint NOT NULL DEFAULT '0',
  `repeat_every` int NOT NULL DEFAULT '0',
  `repeat_type` enum('days','weeks','months','years') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `no_of_cycles` int NOT NULL DEFAULT '0',
  `next_recurring_date` date DEFAULT NULL,
  `no_of_cycles_completed` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `file_category` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `type` enum('project') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'project',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `folders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `folder_id` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `parent_id` int NOT NULL,
  `level` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `permissions` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `context` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `context_id` int NOT NULL,
  `starred_by` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `general_files` (
  `id` int NOT NULL AUTO_INCREMENT,
  `file_name` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `file_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `service_type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `description` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `file_size` double NOT NULL,
  `created_at` datetime NOT NULL,
  `client_id` int NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `uploaded_by` int NOT NULL,
  `folder_id` int DEFAULT '0',
  `context` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `context_id` int DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `help_articles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `category_id` int NOT NULL,
  `created_by` int NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'active',
  `files` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `total_views` int NOT NULL DEFAULT '0',
  `sort` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `related_article_ids` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `help_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `type` enum('help','knowledge_base') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `parent_id` int NOT NULL DEFAULT '0',
  `sort` int NOT NULL,
  `articles_order` varchar(3) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `status` enum('active','inactive') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'active',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `related_articles` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `banner_image` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `banner_url` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `icon` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `color` varchar(7) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `quantity` double NOT NULL,
  `unit_type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `rate` double NOT NULL,
  `total` double NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `invoice_id` int NOT NULL,
  `item_id` int NOT NULL DEFAULT '0',
  `taxable` tinyint(1) NOT NULL DEFAULT '1',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `tax_id` int NOT NULL DEFAULT '0',
  `tax_id2` int NOT NULL DEFAULT '0',
  `tax_code` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `amount` double NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method_id` int NOT NULL,
  `note` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `invoice_id` int NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `transaction_id` tinytext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `created_by` int DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id` (`id`),
  KEY `id_2` (`id`),
  KEY `invoice_id` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` enum('invoice','credit_note') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'invoice',
  `client_id` int NOT NULL,
  `project_id` int NOT NULL DEFAULT '0',
  `bill_date` date NOT NULL,
  `due_date` date NOT NULL,
  `note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `last_email_sent_date` date DEFAULT NULL,
  `status` enum('draft','not_paid','cancelled','credited') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'draft',
  `tax_id` int NOT NULL DEFAULT '0',
  `tax_id2` int NOT NULL DEFAULT '0',
  `tax_id3` int NOT NULL DEFAULT '0',
  `recurring` tinyint NOT NULL DEFAULT '0',
  `recurring_invoice_id` int NOT NULL DEFAULT '0',
  `repeat_every` int NOT NULL DEFAULT '0',
  `repeat_type` enum('days','weeks','months','years') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `no_of_cycles` int NOT NULL DEFAULT '0',
  `next_recurring_date` date DEFAULT NULL,
  `no_of_cycles_completed` int NOT NULL DEFAULT '0',
  `due_reminder_date` date DEFAULT NULL,
  `recurring_reminder_date` date DEFAULT NULL,
  `discount_amount` double NOT NULL,
  `discount_amount_type` enum('percentage','fixed_amount') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `discount_type` enum('before_tax','after_tax') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` int NOT NULL,
  `files` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `company_id` int NOT NULL DEFAULT '0',
  `estimate_id` int NOT NULL DEFAULT '0',
  `main_invoice_id` int NOT NULL DEFAULT '0',
  `subscription_id` int NOT NULL DEFAULT '0',
  `invoice_total` double NOT NULL,
  `invoice_subtotal` double NOT NULL,
  `discount_total` double NOT NULL,
  `tax` double NOT NULL,
  `tax2` double NOT NULL,
  `tax3` double NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `order_id` int NOT NULL DEFAULT '0',
  `display_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `number_year` int DEFAULT NULL,
  `number_sequence` int DEFAULT NULL,
  `created_by` int NOT NULL,
  `sales_executive_id` int NOT NULL DEFAULT '0',
  `meta_data` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `due_date` (`due_date`),
  KEY `client_id` (`client_id`),
  KEY `project_id` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `item_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `item_categories` (`id`, `title`, `sort`, `deleted`) VALUES ('1', 'General item', '0', '0');

CREATE TABLE IF NOT EXISTS `items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `unit_type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `rate` double NOT NULL,
  `old_rate` double NOT NULL DEFAULT '0',
  `files` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `show_in_client_portal` tinyint(1) NOT NULL DEFAULT '0',
  `category_id` int NOT NULL,
  `taxable` tinyint(1) NOT NULL DEFAULT '0',
  `sort` int NOT NULL DEFAULT '0',
  `checkout_fields` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `fixed_quantity` tinyint(1) NOT NULL DEFAULT '0',
  `recurring` tinyint(1) NOT NULL DEFAULT '0',
  `repeat_every` int NOT NULL DEFAULT '0',
  `repeat_type` enum('days','weeks','months','years') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `no_of_cycles` int NOT NULL DEFAULT '0',
  `delivery_note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `delivery_files` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `content` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `plugin_data` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `tax_id` int NOT NULL DEFAULT '0',
  `tax_id2` int NOT NULL DEFAULT '0',
  `tax_code` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `labels` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `color` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `context` enum('event','invoice','note','project','task','ticket','to_do','subscription','client','help','knowledge_base') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `user_id` int NOT NULL DEFAULT '0',
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `context` (`context`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `lead_source` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` int NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `lead_source` (`id`, `title`, `sort`, `deleted`) VALUES ('1', 'Google', '1', '0'),
('2', 'Facebook', '2', '0'),
('3', 'Twitter', '3', '0'),
('4', 'Youtube', '4', '0'),
('5', 'Elsewhere', '5', '0');

CREATE TABLE IF NOT EXISTS `lead_status` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `color` varchar(7) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` int NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `lead_status` (`id`, `title`, `color`, `sort`, `deleted`) VALUES ('1', 'New', '#f1c40f', '0', '0'),
('2', 'Qualified', '#2d9cdb', '1', '0'),
('3', 'Discussion', '#29c2c2', '2', '0'),
('4', 'Negotiation', '#2d9cdb', '3', '0'),
('5', 'Won', '#83c340', '4', '0'),
('6', 'Lost', '#e74c3c', '5', '0');

CREATE TABLE IF NOT EXISTS `leave_applications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `leave_type_id` int NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_hours` decimal(7,2) NOT NULL,
  `total_days` decimal(5,2) NOT NULL,
  `applicant_id` int NOT NULL,
  `reason` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` enum('pending','approved','rejected','canceled') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL,
  `created_by` int NOT NULL,
  `checked_at` datetime DEFAULT NULL,
  `checked_by` int NOT NULL DEFAULT '0',
  `files` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  `rejection_reason` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `leave_type_id` (`leave_type_id`),
  KEY `user_id` (`applicant_id`),
  KEY `checked_by` (`checked_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `leave_types` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'active',
  `color` varchar(7) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `leave_types` (`id`, `title`, `status`, `color`, `description`, `deleted`) VALUES ('1', 'Casual Leave', 'active', '#83c340', '', '0');

CREATE TABLE IF NOT EXISTS `likes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_comment_id` int NOT NULL,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `live_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `event` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `data` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `subject` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Untitled',
  `message` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  `from_user_id` int NOT NULL,
  `to_user_id` int NOT NULL,
  `status` enum('unread','read') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'unread',
  `message_id` int NOT NULL DEFAULT '0',
  `deleted` int NOT NULL DEFAULT '0',
  `files` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted_by_users` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `message_from` (`from_user_id`),
  KEY `message_to` (`to_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `milestones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `project_id` int NOT NULL,
  `due_date` date NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `note_category` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `user_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `notes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `title` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `project_id` int NOT NULL DEFAULT '0',
  `client_id` int NOT NULL DEFAULT '0',
  `user_id` int NOT NULL DEFAULT '0',
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `files` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `category_id` int DEFAULT '0',
  `color` varchar(14) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `notification_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `event` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `category` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `enable_email` int NOT NULL DEFAULT '0',
  `enable_web` int NOT NULL DEFAULT '0',
  `enable_slack` int NOT NULL DEFAULT '0',
  `notify_to_team` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `notify_to_team_members` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `notify_to_terms` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` int NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `event` (`event`)
) ENGINE=InnoDB AUTO_INCREMENT=92 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `notification_settings` (`id`, `event`, `category`, `enable_email`, `enable_web`, `enable_slack`, `notify_to_team`, `notify_to_team_members`, `notify_to_terms`, `sort`, `deleted`) VALUES ('1', 'project_created', 'project', '0', '0', '0', '', '', '', '1', '0'),
('2', 'project_deleted', 'project', '0', '0', '0', '', '', '', '2', '0'),
('3', 'project_task_created', 'project', '0', '1', '0', '', '', 'task_assignee,task_collaborators', '3', '0'),
('4', 'project_task_updated', 'project', '0', '1', '0', '', '', 'task_assignee,task_collaborators', '4', '0'),
('5', 'project_task_assigned', 'project', '0', '1', '0', '', '', 'task_assignee,task_collaborators', '5', '0'),
('7', 'project_task_started', 'project', '0', '0', '0', '', '', '', '7', '0'),
('8', 'project_task_finished', 'project', '0', '0', '0', '', '', '', '8', '0'),
('9', 'project_task_reopened', 'project', '0', '0', '0', '', '', '', '9', '0'),
('10', 'project_task_deleted', 'project', '0', '1', '0', '', '', 'task_assignee,task_collaborators', '10', '0'),
('11', 'project_task_commented', 'project', '0', '1', '0', '', '', 'task_assignee,task_collaborators,mentioned_members', '11', '0'),
('12', 'project_member_added', 'project', '0', '1', '0', '', '', 'project_members', '12', '0'),
('13', 'project_member_deleted', 'project', '0', '1', '0', '', '', 'project_members', '13', '0'),
('14', 'project_file_added', 'project', '0', '1', '0', '', '', 'project_members', '14', '0'),
('15', 'project_file_deleted', 'project', '0', '1', '0', '', '', 'project_members', '15', '0'),
('16', 'project_file_commented', 'project', '0', '1', '0', '', '', 'project_members,mentioned_members', '16', '0'),
('17', 'project_comment_added', 'project', '0', '1', '0', '', '', 'project_members,mentioned_members', '17', '0'),
('18', 'project_comment_replied', 'project', '0', '1', '0', '', '', 'project_members,comment_creator,mentioned_members', '18', '0'),
('19', 'project_customer_feedback_added', 'project', '0', '1', '0', '', '', 'project_members,mentioned_members', '19', '0'),
('20', 'project_customer_feedback_replied', 'project', '0', '1', '0', '', '', 'project_members,client_primary_contact,comment_creator,mentioned_members', '20', '0'),
('21', 'client_signup', 'client', '0', '0', '0', '', '', '', '21', '0'),
('22', 'invoice_online_payment_received', 'invoice', '0', '0', '0', '', '', '', '22', '0'),
('23', 'leave_application_submitted', 'leave', '0', '0', '0', '', '', '', '23', '0'),
('24', 'leave_approved', 'leave', '0', '1', '0', '', '', 'leave_applicant', '24', '0'),
('25', 'leave_assigned', 'leave', '0', '1', '0', '', '', 'leave_applicant', '25', '0'),
('26', 'leave_rejected', 'leave', '0', '1', '0', '', '', 'leave_applicant', '26', '0'),
('27', 'leave_canceled', 'leave', '0', '0', '0', '', '', '', '27', '0'),
('28', 'ticket_created', 'ticket', '0', '0', '0', '', '', 'ticket_assignee', '28', '0'),
('29', 'ticket_commented', 'ticket', '0', '1', '0', '', '', 'client_primary_contact,ticket_creator,ticket_assignee', '29', '0'),
('30', 'ticket_closed', 'ticket', '0', '1', '0', '', '', 'client_primary_contact,ticket_creator,ticket_assignee', '30', '0'),
('31', 'ticket_reopened', 'ticket', '0', '1', '0', '', '', 'client_primary_contact,ticket_creator,ticket_assignee', '31', '0'),
('32', 'estimate_request_received', 'estimate', '0', '0', '0', '', '', '', '32', '0'),
('34', 'estimate_accepted', 'estimate', '0', '0', '0', '', '', '', '34', '0'),
('35', 'estimate_rejected', 'estimate', '0', '0', '0', '', '', '', '35', '0'),
('36', 'new_message_sent', 'message', '0', '0', '0', '', '', '', '36', '0'),
('37', 'message_reply_sent', 'message', '0', '0', '0', '', '', '', '37', '0'),
('38', 'invoice_payment_confirmation', 'invoice', '0', '0', '0', '', '', '', '22', '0'),
('39', 'new_event_added_in_calendar', 'event', '0', '1', '0', '', '', 'recipient', '39', '0'),
('40', 'recurring_invoice_created_vai_cron_job', 'invoice', '0', '0', '0', '', '', 'client_primary_contact', '22', '0'),
('41', 'new_announcement_created', 'announcement', '0', '1', '0', '', '', 'recipient', '41', '0'),
('42', 'invoice_due_reminder_before_due_date', 'invoice', '0', '1', '0', '', '', 'client_primary_contact', '22', '0'),
('43', 'invoice_overdue_reminder', 'invoice', '0', '1', '0', '', '', 'client_primary_contact', '22', '0'),
('44', 'recurring_invoice_creation_reminder', 'invoice', '0', '0', '0', '', '', '', '22', '0'),
('45', 'project_completed', 'project', '0', '0', '0', '', '', '', '2', '0'),
('46', 'lead_created', 'lead', '0', '0', '0', '', '', '', '21', '0'),
('47', 'client_created_from_lead', 'lead', '0', '0', '0', '', '', '', '21', '0'),
('48', 'project_task_deadline_pre_reminder', 'project', '0', '1', '0', '', '', 'task_assignee', '20', '0'),
('49', 'project_task_reminder_on_the_day_of_deadline', 'project', '0', '1', '0', '', '', 'task_assignee', '20', '0'),
('50', 'project_task_deadline_overdue_reminder', 'project', '0', '1', '0', '', '', 'task_assignee', '20', '0'),
('51', 'recurring_task_created_via_cron_job', 'project', '0', '1', '0', '', '', 'project_members,task_assignee', '20', '0'),
('52', 'calendar_event_modified', 'event', '0', '0', '0', '', '', '', '39', '0'),
('53', 'client_contact_requested_account_removal', 'client', '0', '0', '0', '', '', '', '21', '0'),
('54', 'bitbucket_push_received', 'project', '0', '0', '0', '', '', '', '45', '0'),
('55', 'github_push_received', 'project', '0', '0', '0', '', '', '', '45', '0'),
('56', 'invited_client_contact_signed_up', 'client', '0', '0', '0', '', '', '', '21', '0'),
('57', 'created_a_new_post', 'timeline', '0', '0', '0', '', '', '', '52', '0'),
('58', 'timeline_post_commented', 'timeline', '0', '1', '0', '', '', 'post_creator', '52', '0'),
('59', 'ticket_assigned', 'ticket', '0', '1', '0', '', '', 'ticket_assignee', '31', '0'),
('60', 'new_order_received', 'order', '0', '0', '0', '', '', '', '1', '0'),
('61', 'order_status_updated', 'order', '0', '0', '0', '', '', '', '2', '0'),
('62', 'proposal_accepted', 'proposal', '0', '0', '0', '', '', '', '34', '0'),
('63', 'proposal_rejected', 'proposal', '0', '0', '0', '', '', '', '35', '0'),
('64', 'estimate_commented', 'estimate', '0', '0', '0', '', '', '', '35', '0'),
('65', 'invoice_manual_payment_added', 'invoice', '0', '0', '0', '', '', '', '22', '0'),
('66', 'contract_accepted', 'contract', '0', '0', '0', '', '', '', '66', '0'),
('67', 'contract_rejected', 'contract', '0', '0', '0', '', '', '', '67', '0'),
('68', 'subscription_request_sent', 'subscription', '0', '1', '0', '', '', 'client_primary_contact', '68', '0'),
('69', 'subscription_started', 'subscription', '0', '1', '0', '', '', 'client_primary_contact', '68', '0'),
('70', 'subscription_invoice_created_via_cron_job', 'subscription', '0', '1', '0', '', '', 'client_primary_contact', '68', '0'),
('71', 'general_task_created', 'general_task', '0', '1', '0', '', '', 'task_assignee,task_collaborators', '69', '0'),
('72', 'general_task_updated', 'general_task', '0', '1', '0', '', '', 'task_assignee,task_collaborators', '70', '0'),
('73', 'general_task_assigned', 'general_task', '0', '1', '0', '', '', 'task_assignee,task_collaborators', '71', '0'),
('74', 'general_task_started', 'general_task', '0', '0', '0', '', '', '', '72', '0'),
('75', 'general_task_finished', 'general_task', '0', '0', '0', '', '', '', '73', '0'),
('76', 'general_task_reopened', 'general_task', '0', '0', '0', '', '', '', '74', '0'),
('77', 'general_task_deleted', 'general_task', '0', '1', '0', '', '', 'task_assignee,task_collaborators', '75', '0'),
('78', 'general_task_commented', 'general_task', '0', '1', '0', '', '', 'task_assignee,task_collaborators,mentioned_members', '76', '0'),
('79', 'proposal_commented', 'proposal', '0', '0', '0', '', '', '', '77', '0'),
('80', 'subscription_cancelled', 'subscription', '0', '0', '0', '', '', '', '68', '0'),
('81', 'proposal_preview_opened', 'proposal', '0', '0', '0', '', '', '', '77', '0'),
('82', 'proposal_email_opened', 'proposal', '0', '0', '0', '', '', '', '77', '0'),
('83', 'subscription_renewal_reminder', 'subscription', '0', '0', '0', '', '', '', '68', '0'),
('84', 'upcoming_event', 'event', '0', '0', '0', '', '', '', '81', '0'),
('85', 'upcoming_reminder', 'reminder', '0', '0', '0', '', '', '', '82', '0'),
('86', 'store_item_comment_created', 'order', '1', '1', '0', '', '', 'store_item_managers', '3', '0'),
('87', 'store_item_comment_replied', 'order', '1', '1', '0', '', '', 'store_item_comment_participants,store_item_managers', '4', '0'),
('88', 'store_item_review_submitted', 'order', '1', '1', '0', '', '', 'store_item_managers', '5', '0'),
('89', 'store_item_review_replied', 'order', '1', '1', '0', '', '', 'store_item_reviewer', '6', '0'),
('90', 'ai_chat_transferred', 'ai_chat', '1', '1', '0', '', '', 'ai_chat_assignee', '1', '0'),
('91', 'ai_chat_customer_replied', 'ai_chat', '0', '1', '0', '', '', 'ai_chat_assignee', '2', '0');

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `description` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  `notify_to` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `read_by` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `event` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `project_id` int NOT NULL,
  `task_id` int NOT NULL,
  `project_comment_id` int NOT NULL,
  `ticket_id` int NOT NULL,
  `ticket_comment_id` int NOT NULL,
  `project_file_id` int NOT NULL,
  `leave_id` int NOT NULL,
  `post_id` int NOT NULL,
  `to_user_id` int NOT NULL,
  `activity_log_id` int NOT NULL,
  `client_id` int NOT NULL,
  `lead_id` int NOT NULL,
  `invoice_payment_id` int NOT NULL,
  `invoice_id` int NOT NULL,
  `estimate_id` int NOT NULL,
  `contract_id` int NOT NULL,
  `order_id` int NOT NULL,
  `estimate_request_id` int NOT NULL,
  `actual_message_id` int NOT NULL,
  `parent_message_id` int NOT NULL,
  `event_id` int NOT NULL,
  `announcement_id` int NOT NULL,
  `proposal_id` int NOT NULL,
  `estimate_comment_id` int NOT NULL,
  `subscription_id` int NOT NULL,
  `expense_id` int NOT NULL,
  `proposal_comment_id` int NOT NULL,
  `reminder_log_id` int NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  `reminder_id` int DEFAULT '0',
  `context` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `context_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `task_id` (`task_id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `context_id` (`context_id`),
  KEY `activity_log_id` (`activity_log_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `quantity` double NOT NULL,
  `unit_type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `rate` double NOT NULL,
  `total` double NOT NULL,
  `order_id` int NOT NULL,
  `created_by` int NOT NULL,
  `item_id` int NOT NULL DEFAULT '0',
  `sort` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `created_by_hash` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `options` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `recurring` tinyint(1) NOT NULL DEFAULT '0',
  `repeat_every` int NOT NULL DEFAULT '0',
  `repeat_type` enum('days','weeks','months','years') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `no_of_cycles` int NOT NULL DEFAULT '0',
  `subscription_id` int NOT NULL DEFAULT '0',
  `delivery_note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `plugin_data` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_status` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `color` varchar(7) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` int NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `order_status` (`id`, `title`, `color`, `sort`, `deleted`) VALUES ('1', 'New', '#f1c40f', '0', '0'),
('2', 'Processing', '#29c2c2', '1', '0'),
('3', 'Confirmed', '#83c340', '2', '0');

CREATE TABLE IF NOT EXISTS `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `order_date` date NOT NULL,
  `note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `status_id` int NOT NULL,
  `tax_id` int NOT NULL DEFAULT '0',
  `tax_id2` int NOT NULL DEFAULT '0',
  `discount_amount` double NOT NULL,
  `discount_amount_type` enum('percentage','fixed_amount') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `discount_type` enum('before_tax','after_tax') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `created_by` int NOT NULL DEFAULT '0',
  `project_id` int NOT NULL DEFAULT '0',
  `files` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `company_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `created_by_hash` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `display_id` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `payment_method_id` int NOT NULL DEFAULT '0',
  `transaction_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `paid_amount` double NOT NULL DEFAULT '0',
  `paid_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `pages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `content` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `slug` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'active',
  `internal_use_only` tinyint(1) NOT NULL DEFAULT '0',
  `visible_to_team_members_only` tinyint(1) NOT NULL DEFAULT '0',
  `visible_to_clients_only` tinyint(1) NOT NULL DEFAULT '0',
  `full_width` tinyint(1) NOT NULL DEFAULT '0',
  `hide_topbar` tinyint(1) NOT NULL DEFAULT '0',
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `payment_methods` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `type` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'custom',
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `online_payable` tinyint(1) NOT NULL DEFAULT '0',
  `available_on_invoice` tinyint(1) NOT NULL DEFAULT '0',
  `minimum_payment_amount` double NOT NULL DEFAULT '0',
  `invoice_by_provider` tinyint(1) NOT NULL DEFAULT '0',
  `settings` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `payment_methods` (`id`, `title`, `type`, `description`, `online_payable`, `available_on_invoice`, `minimum_payment_amount`, `invoice_by_provider`, `settings`, `sort`, `deleted`) VALUES ('1', 'Cash', 'custom', 'Cash payments', '0', '0', '0', '0', '', '0', '0'),
('2', 'Stripe', 'stripe', 'Stripe online payments', '1', '0', '0', '0', 'a:3:{s:15:\"pay_button_text\";s:6:\"Stripe\";s:10:\"secret_key\";s:6:\"\";s:15:\"publishable_key\";s:6:\"\";}', '0', '0'),
('3', 'PayPal Payments Standard', 'paypal_payments_standard', 'PayPal Payments Standard Online Payments', '1', '0', '0', '0', 'a:4:{s:15:\"pay_button_text\";s:6:\"PayPal\";s:5:\"email\";s:4:\"\";s:11:\"paypal_live\";s:1:\"0\";s:5:\"debug\";s:1:\"0\";}', '0', '0'),
('4', 'Paytm', 'paytm', 'Paytm online payments', '1', '0', '0', '0', '', '0', '0'),
('5', 'Client Wallet', 'client_wallet', 'Client wallet to store and allocate funds to invoices', '0', '0', '0', '0', '', '0', '0');

CREATE TABLE IF NOT EXISTS `pin_comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_comment_id` int NOT NULL DEFAULT '0',
  `ticket_comment_id` int NOT NULL DEFAULT '0',
  `pinned_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `posts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `post_id` int NOT NULL,
  `share_with` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `files` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `project_id` int NOT NULL DEFAULT '0',
  `comment_id` int NOT NULL DEFAULT '0',
  `task_id` int NOT NULL DEFAULT '0',
  `file_id` int NOT NULL DEFAULT '0',
  `customer_feedback_id` int NOT NULL DEFAULT '0',
  `files` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`),
  KEY `project_id` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_files` (
  `id` int NOT NULL AUTO_INCREMENT,
  `file_name` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `file_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `service_type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `description` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `file_size` double NOT NULL,
  `created_at` datetime NOT NULL,
  `project_id` int NOT NULL,
  `uploaded_by` int NOT NULL,
  `category_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `folder_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_members` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `project_id` int NOT NULL,
  `is_leader` tinyint(1) DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `project_id` (`project_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_settings` (
  `project_id` int NOT NULL,
  `setting_name` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `setting_value` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  UNIQUE KEY `unique_index` (`project_id`,`setting_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_status` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `title_language_key` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `key_name` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `icon` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `project_status` (`id`, `title`, `title_language_key`, `key_name`, `icon`, `deleted`) VALUES ('1', 'Open', 'open', 'open', 'grid', '0'),
('2', 'Completed', 'completed', 'completed', 'check-circle', '0'),
('3', 'Hold', 'hold', '', 'pause-circle', '0'),
('4', 'Canceled', 'canceled', '', 'x-circle', '0');

CREATE TABLE IF NOT EXISTS `project_time` (
  `id` int NOT NULL AUTO_INCREMENT,
  `project_id` int NOT NULL,
  `user_id` int NOT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime DEFAULT NULL,
  `hours` float NOT NULL,
  `status` enum('open','logged','approved') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'logged',
  `note` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `task_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `context` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `context_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `projects` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `project_type` enum('client_project','internal_project') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'client_project',
  `start_date` date DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `client_id` int NOT NULL,
  `created_date` date DEFAULT NULL,
  `created_by` int NOT NULL DEFAULT '0',
  `status` enum('open','completed','hold','canceled') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'open',
  `status_id` int NOT NULL DEFAULT '1',
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `price` double NOT NULL DEFAULT '0',
  `starred_by` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `estimate_id` int NOT NULL,
  `order_id` int NOT NULL,
  `proposal_id` int DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `status_id` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `proposal_comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `proposal_id` int NOT NULL DEFAULT '0',
  `files` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `proposal_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `quantity` double NOT NULL,
  `unit_type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `rate` double NOT NULL,
  `total` double NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `proposal_id` int NOT NULL,
  `item_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `proposal_templates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `template` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `proposal_templates` (`id`, `title`, `template`, `deleted`) VALUES ('1', 'Template 3.9', '<p><br></p>\r\n<p><br></p>\r\n<p><br></p>\r\n<h1 style=\"text-align: center;\">Web Design Proposal</h1>\r\n<p style=\"text-align: center;\"><br></p>\r\n\r\n\r\n<p><img src=\"/assets/images/image_preview.png\" style=\"width: 100%;\"><br>\r\n</p>\r\n<p><br></p>\r\n<p style=\"text-align: justify;\">In response to the growing demands and opportunities within the industry, we propose to develop a comprehensive solution tailored to address key challenges and capitalize on emerging trends. Our proposal aims to deliver tangible value by leveraging our expertise, innovative approaches, and commitment to excellence.</p>\r\n<p style=\"text-align: justify;\"><br></p>\r\n<p><br></p>\r\n<h3 style=\"text-align: left;\">{PROPOSAL_ID}</h3>\r\n<p style=\"text-align: left;\">Issued on {PROPOSAL_DATE}. Please note: this proposal expires on {PROPOSAL_EXPIRY_DATE}.</p>\r\n<p style=\"text-align: left;\"><br></p>\r\n<p style=\"text-align: left;\">To:</p>\r\n<p style=\"text-align: left;\">{PROPOSAL_TO_INFO}</p>\r\n<p style=\"text-align: left;\"><br></p>\r\n<p style=\"text-align: left;\">Proposal from:&nbsp;</p>\r\n<p style=\"text-align: left;\">{COMPANY_INFO}</p>\r\n<p><br></p>\r\n<p><br></p>\r\n<h3>Our Best Offer</h3>\r\n<p>In consideration of your unique needs and aspirations, we are pleased to present our best offer, crafted with meticulous attention to detail and driven by a commitment to delivering exceptional value.</p>\r\n<p>{PROPOSAL_ITEMS}</p>\r\n<p><br></p>\r\n<h3><br></h3>\r\n<h3><br></h3>\r\n<h3>Our Objective</h3>\r\n<p>Our objective is to align seamlessly with your business goals, leveraging our expertise and resources to drive tangible results and foster long-term success. Through a collaborative partnership, we aim to understand your unique challenges, opportunities, and aspirations, enabling us to tailor our approach to meet your specific needs. By focusing on measurable outcomes, continuous improvement, and proactive communication, we are committed to exceeding your expectations and establishing a foundation for sustained growth and competitiveness in a dynamic business environment.</p>\r\n<p><img src=\"/assets/images/image_preview.png\" style=\"width: 100%;\"><br>\r\n</p>\r\n<p><br></p>\r\n<p><br></p>\r\n<p><br></p>\r\n<p><br></p>\r\n<p><br></p>\r\n<p><br></p>\r\n<h3>Our Portfolio</h3>\r\n<p>Some of our recent work here:</p>\r\n<table class=\"table table-bordered\">\r\n<tbody>\r\n<tr>\r\n<td>\r\n<p>\r\n<span class=\"timeline-images inline-block\"><img class=\"pasted-image\" src=\"/assets/images/image_preview.png\"></span><br>\r\n</p>\r\n</td>\r\n<td>\r\n<p>\r\n<span class=\"timeline-images inline-block\"><img class=\"pasted-image\" src=\"/assets/images/image_preview.png\"></span>\r\n</p>\r\n</td>\r\n</tr>\r\n<tr>\r\n<td>\r\n<p>\r\n<span class=\"timeline-images inline-block\"><img class=\"pasted-image\" src=\"/assets/images/image_preview.png\"></span>\r\n</p>\r\n</td>\r\n<td>\r\n<p>\r\n<span class=\"timeline-images inline-block\"><img class=\"pasted-image\" src=\"/assets/images/image_preview.png\"></span>\r\n\r\n</p>\r\n</td>\r\n</tr>\r\n</tbody>\r\n</table>\r\n<p><br></p>\r\n<h3>Let’s Connect</h3>\r\n<p>We are excited about the chance to collaborate. Drop us a line at {COMPANY_EMAIL} or give us a call at {COMPANY_PHONE} — we would love to hear from you.</p>', '0');

CREATE TABLE IF NOT EXISTS `proposals` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `proposal_date` date NOT NULL,
  `valid_until` date NOT NULL,
  `note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `last_email_sent_date` date DEFAULT NULL,
  `status` enum('draft','sent','accepted','declined') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'draft',
  `tax_id` int NOT NULL DEFAULT '0',
  `tax_id2` int NOT NULL DEFAULT '0',
  `discount_type` enum('before_tax','after_tax') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `discount_amount` double NOT NULL,
  `discount_amount_type` enum('percentage','fixed_amount') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `content` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `public_key` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `accepted_by` int NOT NULL DEFAULT '0',
  `created_by` int NOT NULL DEFAULT '0',
  `total_views` int NOT NULL DEFAULT '0',
  `last_preview_seen` datetime DEFAULT NULL,
  `meta_data` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `company_id` int NOT NULL DEFAULT '0',
  `project_id` int DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `display_id` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `push_subscriptions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `endpoint` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `endpoint_hash` char(64) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `p256dh` varchar(200) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `auth` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `user_agent` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `endpoint_hash` (`endpoint_hash`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `reminder_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `context` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `context_id` int NOT NULL,
  `reminder_event` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `notification_status` enum('draft','completed') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'draft',
  `reminder_date` date DEFAULT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `reminder_time` time DEFAULT NULL,
  `notify_to` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `reminder_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'app',
  `context` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `reminder_event` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `reminder1` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `reminder2` int DEFAULT NULL,
  `reminder3` int DEFAULT NULL,
  `reminder4` int DEFAULT NULL,
  `reminder5` int DEFAULT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `user_id` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `permissions` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
  `setting_name` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `setting_value` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'app',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  UNIQUE KEY `setting_name` (`setting_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `settings` (`setting_name`, `setting_value`, `type`, `deleted`) VALUES ('accepted_file_formats', 'jpg,jpeg,png,doc,xlsx,txt,pdf,zip,webm', 'app', '0'),
('ai_system_prompt_for_describe', 'Provide a detailed description of the following text. Do not ask any questions or make any initial remarks.', 'app', '0'),
('ai_system_prompt_for_improve', 'Improve the following text for professional tone, grammar, and flow while maintaining the original meaning. Do not ask any questions or make any initial remarks.', 'app', '0'),
('ai_system_prompt_for_key_points', 'Provide a list of key points from the following text. Do not ask any questions or make any initial remarks.', 'app', '0'),
('ai_system_prompt_for_summarize', 'Provide a concise summary of the following text. Focus on the main points and key information. Do not ask any questions or make any initial remarks.', 'app', '0'),
('allowed_ip_addresses', '', 'app', '0'),
('app_title', 'RISE - Ultimate Project Manager and CRM', 'app', '0'),
('app_verification_key', 'APP-VERIFICATION-KEY', 'app', '0'),
('contract_color', '#000000', 'app', '0'),
('currency_symbol', '$', 'app', '0'),
('date_format', 'Y-m-d', 'app', '0'),
('decimal_separator', '.', 'app', '0'),
('default_contract_template', '1', 'app', '0'),
('default_currency', 'USD', 'app', '0'),
('default_due_date_after_billing_date', '14', 'app', '0'),
('default_permissions_for_non_primary_contact', 'projects', 'app', '0'),
('default_proposal_template', '1', 'app', '0'),
('default_theme_color', 'F2F2F2', 'app', '0'),
('email_sent_from_address', 'admin_email', 'app', '0'),
('email_sent_from_name', 'admin_first_name', 'app', '0'),
('enable_audio_recording', '1', 'app', '0'),
('estimate_color', '#000000', 'app', '0'),
('first_day_of_week', '0', 'app', '0'),
('invoice_color', '#000000', 'app', '0'),
('invoice_item_list_background', '#f4f4f4', 'app', '0'),
('invoice_logo', 'default-invoice-logo.png', 'app', '0'),
('invoice_number_format', '{SERIAL}', 'app', '0'),
('invoice_prefix', 'INVOICE #', 'app', '0'),
('item_purchase_code', 'ITEM-PURCHASE-CODE', 'app', '0'),
('module_announcement', '1', 'app', '0'),
('module_attendance', '1', 'app', '0'),
('module_chat', '1', 'app', '0'),
('module_contract', '1', 'app', '0'),
('module_email_log', '1', 'app', '0'),
('module_estimate', '1', 'app', '0'),
('module_estimate_request', '1', 'app', '0'),
('module_event', '1', 'app', '0'),
('module_expense', '1', 'app', '0'),
('module_file_manager', '1', 'app', '0'),
('module_gantt', '1', 'app', '0'),
('module_help', '1', 'app', '0'),
('module_invoice', '1', 'app', '0'),
('module_knowledge_base', '1', 'app', '0'),
('module_lead', '1', 'app', '0'),
('module_leave', '1', 'app', '0'),
('module_message', '1', 'app', '0'),
('module_note', '1', 'app', '0'),
('module_order', '1', 'app', '0'),
('module_project', '1', 'app', '0'),
('module_project_timesheet', '1', 'app', '0'),
('module_proposal', '1', 'app', '0'),
('module_reminder', '1', 'app', '0'),
('module_subscription', '1', 'app', '0'),
('module_task', '1', 'app', '0'),
('module_ticket', '1', 'app', '0'),
('module_timeline', '1', 'app', '0'),
('module_todo', '1', 'app', '0'),
('order_color', '#000000', 'app', '0'),
('proposal_color', '#000000', 'app', '0'),
('scrollbar', 'native', 'app', '0'),
('show_the_status_checkbox_in_tasks_list', '1', 'app', '0'),
('show_theme_color_changer', 'yes', 'app', '0'),
('signin_page_background', 'sigin-background-image.jpg', 'app', '0'),
('site_logo', 'default-stie-logo.png', 'app', '0'),
('task_point_range', '5', 'app', '0'),
('time_format', 'small', 'app', '0'),
('timezone', 'UTC', 'app', '0');

CREATE TABLE IF NOT EXISTS `social_links` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `facebook` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `twitter` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `linkedin` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `googleplus` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `digg` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `youtube` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `pinterest` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `instagram` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `github` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `tumblr` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `vine` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `whatsapp` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `other_links` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_item_comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `item_id` int NOT NULL,
  `parent_id` int NOT NULL DEFAULT '0',
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `hidden` tinyint(1) NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`),
  KEY `parent_id` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_item_reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `item_id` int NOT NULL,
  `client_id` int NOT NULL,
  `order_id` int NOT NULL DEFAULT '0',
  `rating` tinyint NOT NULL,
  `review` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  `reply` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `replied_by` int NOT NULL DEFAULT '0',
  `replied_at` datetime DEFAULT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `item_id` (`item_id`),
  KEY `client_id` (`client_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `store_item_wishlist` (
  `id` int NOT NULL AUTO_INCREMENT,
  `item_id` int NOT NULL,
  `user_id` int NOT NULL,
  `client_id` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `item_user` (`item_id`,`user_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `subscription_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `quantity` double NOT NULL,
  `unit_type` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `rate` double NOT NULL,
  `total` double NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `subscription_id` int NOT NULL,
  `item_id` int NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `client_id` int NOT NULL,
  `bill_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `status` enum('draft','pending','active','cancelled') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'draft',
  `payment_status` enum('success','failed') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'success',
  `tax_id` int NOT NULL DEFAULT '0',
  `tax_id2` int NOT NULL DEFAULT '0',
  `repeat_every` int NOT NULL DEFAULT '1',
  `repeat_type` enum('days','weeks','months','years') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `no_of_cycles` int NOT NULL DEFAULT '0',
  `next_recurring_date` date DEFAULT NULL,
  `no_of_cycles_completed` int NOT NULL DEFAULT '0',
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` int NOT NULL,
  `files` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `company_id` int NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `type` enum('app','stripe') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'app',
  `stripe_subscription_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `stripe_product_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `stripe_product_price_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `display_id` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `task_priority` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `icon` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `color` varchar(7) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `task_priority` (`id`, `title`, `icon`, `color`, `deleted`) VALUES ('1', 'Minor', 'arrow-down', '#aab7b7', '0'),
('2', 'Major', 'arrow-up', '#e18a00', '0'),
('3', 'Critical ', 'alert-circle', '#ad159e', '0'),
('4', 'Blocker ', 'alert-octagon', '#e74c3c', '0');

CREATE TABLE IF NOT EXISTS `task_status` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `key_name` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `color` varchar(7) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` int NOT NULL,
  `hide_from_kanban` tinyint(1) NOT NULL DEFAULT '0',
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `hide_from_non_project_related_tasks` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `task_status` (`id`, `title`, `key_name`, `color`, `sort`, `hide_from_kanban`, `deleted`, `hide_from_non_project_related_tasks`) VALUES ('1', 'To Do', 'to_do', '#F9A52D', '0', '0', '0', '0'),
('2', 'In progress', 'in_progress', '#1672B9', '1', '0', '0', '0'),
('3', 'Done', 'done', '#00B393', '2', '0', '0', '0');

CREATE TABLE IF NOT EXISTS `tasks` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `project_id` int NOT NULL,
  `milestone_id` int NOT NULL DEFAULT '0',
  `assigned_to` int NOT NULL,
  `deadline` datetime DEFAULT NULL,
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `points` tinyint NOT NULL DEFAULT '1',
  `status` enum('to_do','in_progress','done') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'to_do',
  `status_id` int NOT NULL,
  `priority_id` int NOT NULL,
  `start_date` datetime DEFAULT NULL,
  `collaborators` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` double NOT NULL DEFAULT '0',
  `recurring` tinyint(1) NOT NULL DEFAULT '0',
  `repeat_every` int NOT NULL DEFAULT '0',
  `repeat_type` enum('days','weeks','months','years') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `no_of_cycles` int NOT NULL DEFAULT '0',
  `recurring_task_id` int NOT NULL DEFAULT '0',
  `no_of_cycles_completed` int NOT NULL DEFAULT '0',
  `created_date` date DEFAULT NULL,
  `blocking` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `blocked_by` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `parent_task_id` int NOT NULL,
  `next_recurring_date` date DEFAULT NULL,
  `reminder_date` date DEFAULT NULL,
  `ticket_id` int NOT NULL,
  `status_changed_at` datetime DEFAULT NULL,
  `deleted` tinyint NOT NULL DEFAULT '0',
  `expense_id` int NOT NULL DEFAULT '0',
  `subscription_id` int NOT NULL DEFAULT '0',
  `proposal_id` int NOT NULL DEFAULT '0',
  `contract_id` int NOT NULL DEFAULT '0',
  `order_id` int NOT NULL DEFAULT '0',
  `estimate_id` int NOT NULL DEFAULT '0',
  `invoice_id` int NOT NULL DEFAULT '0',
  `lead_id` int NOT NULL DEFAULT '0',
  `client_id` int NOT NULL DEFAULT '0',
  `context` enum('project','client','lead','invoice','estimate','order','contract','proposal','subscription','ticket','expense','general') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'general',
  `created_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status_id` (`status_id`),
  KEY `priority_id` (`priority_id`),
  KEY `sort` (`sort`),
  KEY `project_id` (`project_id`),
  KEY `milestone_id` (`milestone_id`),
  KEY `assigned_to` (`assigned_to`),
  KEY `ticket_id` (`ticket_id`),
  KEY `client_id` (`client_id`),
  KEY `invoice_id` (`invoice_id`),
  KEY `estimate_id` (`estimate_id`),
  KEY `order_id` (`order_id`),
  KEY `contract_id` (`contract_id`),
  KEY `proposal_id` (`proposal_id`),
  KEY `subscription_id` (`subscription_id`),
  KEY `expense_id` (`expense_id`),
  KEY `lead_id` (`lead_id`),
  KEY `parent_task_id` (`parent_task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `taxes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` tinytext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `percentage` double NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `stripe_tax_id` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `taxes` (`id`, `title`, `percentage`, `deleted`, `stripe_tax_id`) VALUES ('1', 'Tax (10%)', '10', '0', '');

CREATE TABLE IF NOT EXISTS `team` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `members` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `team_member_job_info` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `date_of_hire` date DEFAULT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  `salary` double NOT NULL DEFAULT '0',
  `salary_term` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `ticket_comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ticket_id` int NOT NULL,
  `files` longtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `is_note` tinyint(1) NOT NULL DEFAULT '0',
  `email_authentication` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `email_message_id` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT '',
  `email_subject` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `email_message_id` (`email_message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `ticket_templates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `ticket_type_id` int NOT NULL,
  `private` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `ticket_types` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `ticket_types` (`id`, `title`, `deleted`) VALUES ('1', 'General Support', '0');

CREATE TABLE IF NOT EXISTS `tickets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `client_id` int NOT NULL,
  `project_id` int NOT NULL DEFAULT '0',
  `ticket_type_id` int NOT NULL,
  `title` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int NOT NULL,
  `requested_by` int NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `status` enum('new','client_replied','open','closed') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'new',
  `last_activity_at` datetime DEFAULT NULL,
  `assigned_to` int NOT NULL DEFAULT '0',
  `creator_name` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `creator_email` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `task_id` int NOT NULL,
  `closed_at` datetime DEFAULT NULL,
  `merged_with_ticket_id` int NOT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `cc_contacts_and_emails` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `client_last_activity_at` datetime DEFAULT NULL,
  `message_id` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_id` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `lead_id` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `client_id` (`client_id`),
  KEY `ticket_type_id` (`ticket_type_id`),
  KEY `assigned_to` (`assigned_to`),
  KEY `lead_id` (`lead_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `to_do` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_by` int NOT NULL,
  `created_at` datetime NOT NULL,
  `title` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `labels` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `status` enum('to_do','done') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'to_do',
  `start_date` date DEFAULT NULL,
  `deleted` tinyint(1) NOT NULL DEFAULT '0',
  `files` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `sort` double NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `last_name` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `user_type` enum('staff','client','lead') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'client',
  `is_admin` tinyint(1) NOT NULL DEFAULT '0',
  `role_id` int NOT NULL DEFAULT '0',
  `email` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `image` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'active',
  `message_checked_at` datetime DEFAULT NULL,
  `client_id` int NOT NULL DEFAULT '0',
  `notification_checked_at` datetime DEFAULT NULL,
  `is_primary_contact` tinyint(1) NOT NULL DEFAULT '0',
  `job_title` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL DEFAULT 'Untitled',
  `disable_login` tinyint(1) NOT NULL DEFAULT '0',
  `note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `address` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `alternative_address` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `phone` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `alternative_phone` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `ssn` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `gender` enum('male','female','other') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `sticky_note` mediumtext CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `skype` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `language` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `enable_web_notification` tinyint(1) NOT NULL DEFAULT '1',
  `enable_email_notification` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `last_online` datetime DEFAULT NULL,
  `requested_account_removal` tinyint(1) NOT NULL DEFAULT '0',
  `client_permissions` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `user_type` (`user_type`),
  KEY `email` (`email`),
  KEY `client_id` (`client_id`),
  KEY `deleted` (`deleted`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

INSERT INTO `users` (`id`, `first_name`, `last_name`, `user_type`, `is_admin`, `role_id`, `email`, `password`, `image`, `status`, `message_checked_at`, `client_id`, `notification_checked_at`, `is_primary_contact`, `job_title`, `disable_login`, `note`, `address`, `alternative_address`, `phone`, `alternative_phone`, `dob`, `ssn`, `gender`, `sticky_note`, `skype`, `language`, `enable_web_notification`, `enable_email_notification`, `created_at`, `last_online`, `requested_account_removal`, `client_permissions`, `deleted`) VALUES ('1', 'admin_first_name', 'admin_last_name', 'staff', '1', '0', 'admin_email', 'admin_password', NULL, 'active', NULL, '0', NULL, '0', 'Admin', '0', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'male', NULL, NULL, '', '1', '1', '0000-00-00 00:00:00', NULL, '0', NULL, '0');

CREATE TABLE IF NOT EXISTS `verification` (
  `id` int NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `type` enum('invoice_payment','reset_password','verify_email','invitation') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `code` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `params` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `deleted` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_unicode_ci;

