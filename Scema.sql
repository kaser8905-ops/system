es` (الفروع المصرفية)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `branches` (
    `branch_id` INT(11) NOT NULL AUTO_INCREMENT,
    `branch_name` VARCHAR(100) NOT NULL UNIQUE,
    `location` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(20) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;-- قم بإنشاء قاعدة البيانات أولاً إذا لم تكن موجودة
-- CREATE DATABASE IF NOT EXISTS `wahda_bank` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `wahda_bank`;

-- -----------------------------------------------------
-- Table `users` (المستخدمون: مسؤولون وموظفون)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL, -- لتخزين كلمة المرور المشفرة (password_hash)
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'staff') NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1, -- 1: نشط, 0: غير نشط
  `last_login` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `customers` (العملاء)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `customers` (
  `customer_id` INT(11) NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(50) NOT NULL,
  `last_name` VARCHAR(50) NOT NULL,
  `national_id` VARCHAR(20) NOT NULL UNIQUE, -- الرقم الوطني أو رقم الهوية
  `date_of_birth` DATE NOT NULL,
  `phone_number` VARCHAR(20) NULL UNIQUE,
  `email` VARCHAR(100) NULL UNIQUE,
  `address` VARCHAR(255) NULL,
  `city` VARCHAR(50) NULL,
  `registration_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active', 'inactive', 'pending', 'blocked') NOT NULL DEFAULT 'active',
  `registered_by` INT(11) NULL, -- الموظف/المسؤول الذي قام بتسجيل العميل
  PRIMARY KEY (`customer_id`),
  CONSTRAINT `fk_customers_registered_by`
    FOREIGN KEY (`registered_by`)
    REFERENCES `users` (`user_id`)
    ON DELETE SET NULL -- إذا حذف المستخدم، يتم تعيين الحقل إلى NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `account_types` (أنواع الحسابات: جاري، توفير، إلخ)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `account_types` (
  `type_id` INT(11) NOT NULL AUTO_INCREMENT,
  `type_name` VARCHAR(50) NOT NULL UNIQUE,
  `interest_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00, -- نسبة الفائدة السنوية
  `min_balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00, -- الحد الأدنى للرصيد
  `description` TEXT NULL,
  PRIMARY KEY (`type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `accounts` (الحسابات المصرفية الفعلية)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `accounts` (
  `account_id` INT(11) NOT NULL AUTO_INCREMENT,
  `customer_id` INT(11) NOT NULL,
  `account_number` VARCHAR(20) NOT NULL UNIQUE, -- رقم الحساب (فريد)
  `account_type_id` INT(11) NOT NULL,
  `balance` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `currency` VARCHAR(5) NOT NULL DEFAULT 'LYD',
  `open_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active', 'closed', 'frozen') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`account_id`),
  CONSTRAINT `fk_accounts_customer_id`
    FOREIGN KEY (`customer_id`)
    REFERENCES `customers` (`customer_id`)
    ON DELETE CASCADE -- إذا حذف العميل، تحذف حساباته
    ON UPDATE CASCADE,
  CONSTRAINT `fk_accounts_account_type_id`
    FOREIGN KEY (`account_type_id`)
    REFERENCES `account_types` (`type_id`)
    ON DELETE RESTRICT -- لا يمكن حذف نوع حساب إذا كانت هناك حسابات مرتبطة به
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `transactions` (المعاملات المالية)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `transactions` (
  `transaction_id` INT(11) NOT NULL AUTO_INCREMENT,
  `account_id` INT(11) NOT NULL,
  `transaction_type` ENUM('deposit', 'withdrawal', 'transfer_in', 'transfer_out', 'loan_payment', 'card_payment', 'fee', 'interest_credit', 'interest_debit') NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `transaction_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `description` VARCHAR(255) NULL,
  `reference_number` VARCHAR(50) NULL UNIQUE, -- رقم مرجعي لبعض المعاملات (مثل التحويلات)
  `related_account_id` INT(11) NULL, -- للحوالات، الحساب الآخر المعني
  `processed_by` INT(11) NULL, -- الموظف/المسؤول الذي قام بالعملية
  PRIMARY KEY (`transaction_id`),
  CONSTRAINT `fk_transactions_account_id`
    FOREIGN KEY (`account_id`)
    REFERENCES `accounts` (`account_id`)
    ON DELETE CASCADE -- إذا حذف الحساب، تحذف معاملاته
    ON UPDATE CASCADE,
  CONSTRAINT `fk_transactions_related_account_id`
    FOREIGN KEY (`related_account_id`)
    REFERENCES `accounts` (`account_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE,
  CONSTRAINT `fk_transactions_processed_by`
    FOREIGN KEY (`processed_by`)
    REFERENCES `users` (`user_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `loans` (القروض)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `loans` (
  `loan_id` INT(11) NOT NULL AUTO_INCREMENT,
  `customer_id` INT(11) NOT NULL,
  `account_id` INT(11) NOT NULL, -- الحساب الذي يتم إيداع مبلغ القرض فيه/يخصم منه الأقساط
  `loan_amount` DECIMAL(15,2) NOT NULL,
  `interest_rate` DECIMAL(5,2) NOT NULL,
  `term_months` INT(11) NOT NULL,
  `monthly_payment` DECIMAL(15,2) NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected', 'completed', 'defaulted') NOT NULL DEFAULT 'pending',
  `approved_by` INT(11) NULL, -- المسؤول الذي وافق على القرض
  `application_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`loan_id`),
  CONSTRAINT `fk_loans_customer_id`
    FOREIGN KEY (`customer_id`)
    REFERENCES `customers` (`customer_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_loans_account_id`
    FOREIGN KEY (`account_id`)
    REFERENCES `accounts` (`account_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_loans_approved_by`
    FOREIGN KEY (`approved_by`)
    REFERENCES `users` (`user_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `loan_payments` (دفعات القروض)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `loan_payments` (
  `payment_id` INT(11) NOT NULL AUTO_INCREMENT,
  `loan_id` INT(11) NOT NULL,
  `payment_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `amount_paid` DECIMAL(15,2) NOT NULL,
  `principal_paid` DECIMAL(15,2) NOT NULL, -- الجزء المدفوع من أصل الدين
  `interest_paid` DECIMAL(15,2) NOT NULL, -- الجزء المدفوع من الفائدة
  `remaining_balance` DECIMAL(15,2) NOT NULL, -- الرصيد المتبقي بعد هذه الدفعة
  PRIMARY KEY (`payment_id`),
  CONSTRAINT `fk_loan_payments_loan_id`
    FOREIGN KEY (`loan_id`)
    REFERENCES `loans` (`loan_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `cards` (البطاقات المصرفية)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `cards` (
  `card_id` INT(11) NOT NULL AUTO_INCREMENT,
  `customer_id` INT(11) NOT NULL,
  `account_id` INT(11) NOT NULL, -- الحساب المرتبط بالبطاقة
  `card_number` VARCHAR(255) NOT NULL UNIQUE, -- يجب أن يتم تشفير هذا الحقل في التطبيق (لا تخزن الرقم كاملاً نصًا عاديًا)
  `card_type` ENUM('debit', 'credit', 'prepaid', 'virtual') NOT NULL,
  `expiry_date` DATE NOT NULL,
  `cvv` VARCHAR(255) NOT NULL, -- يجب أن يتم تشفير هذا الحقل (لا تخزن CVV نصًا عاديًا)
  `issue_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active', 'inactive', 'blocked', 'lost', 'stolen', 'pending_issue', 'rejected') NOT NULL DEFAULT 'pending_issue',
  PRIMARY KEY (`card_id`),
  CONSTRAINT `fk_cards_customer_id`
    FOREIGN KEY (`customer_id`)
    REFERENCES `customers` (`customer_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_cards_account_id`
    FOREIGN KEY (`account_id`)
    REFERENCES `accounts` (`account_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `card_transactions` (معاملات البطاقات)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `card_transactions` (
  `card_trans_id` INT(11) NOT NULL AUTO_INCREMENT,
  `card_id` INT(11) NOT NULL,
  `transaction_type` ENUM('purchase', 'atm_withdrawal', 'online_purchase', 'refund') NOT NULL,
  `amount` DECIMAL(15,2) NOT NULL,
  `transaction_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `merchant_name` VARCHAR(100) NULL,
  `location` VARCHAR(100) NULL, -- المدينة/الدولة أو تفاصيل الموقع
  `currency` VARCHAR(5) NOT NULL DEFAULT 'LYD',
  PRIMARY KEY (`card_trans_id`),
  CONSTRAINT `fk_card_transactions_card_id`
    FOREIGN KEY (`card_id`)
    REFERENCES `cards` (`card_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `audit_logs` (سجلات التدقيق)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `log_id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NULL, -- المستخدم الذي قام بالإجراء (NULL إذا كان إجراء نظام أو مستخدم غير مسجل)
  `action` VARCHAR(255) NOT NULL, -- وصف الإجراء (مثال: "تسجيل دخول", "تعديل بيانات عميل")
  `module` VARCHAR(50) NOT NULL, -- الوحدة التي تم فيها الإجراء (مثال: "Users", "Customers", "Accounts")
  `record_id` INT(11) NULL, -- معرف السجل المتأثر (مثال: customer_id, account_id)
  `ip_address` VARCHAR(45) NULL, -- عنوان IP الذي قام بالإجراء
  `timestamp` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  CONSTRAINT `fk_audit_logs_user_id`
    FOREIGN KEY (`user_id`)
    REFERENCES `users` (`user_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table `branch

