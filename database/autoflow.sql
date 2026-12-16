-- AutoFlow database (MySQL / MariaDB)
DROP DATABASE IF EXISTS autoflow;
CREATE DATABASE autoflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE autoflow;

CREATE TABLE settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value VARCHAR(500) NOT NULL DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE mechanics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(120) NULL,
  specialization VARCHAR(100) NULL,
  status ENUM('Active','On Leave','Inactive') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(40) NOT NULL UNIQUE,
  email VARCHAR(120) NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','receptionist','mechanic') NOT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  mechanic_id INT NULL,
  security_question TINYINT NULL,
  security_answer VARCHAR(255) NULL,
  sq_fails TINYINT NOT NULL DEFAULT 0,
  sq_locked_until DATETIME NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_mech FOREIGN KEY (mechanic_id) REFERENCES mechanics(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(120) NULL,
  address VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_cust_name (full_name), INDEX idx_cust_phone (phone)
) ENGINE=InnoDB;

CREATE TABLE vehicles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  reg_no VARCHAR(30) NOT NULL UNIQUE,
  make VARCHAR(50) NOT NULL,
  model VARCHAR(50) NOT NULL,
  year SMALLINT NOT NULL,
  color VARCHAR(30) NULL,
  vehicle_type VARCHAR(30) NULL,
  engine_no VARCHAR(50) NULL,
  mileage INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_veh_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  company VARCHAR(120) NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(120) NULL,
  address VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE spare_parts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sku VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(60) NOT NULL,
  purchase_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  selling_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  quantity INT NOT NULL DEFAULT 0,
  min_stock INT NOT NULL DEFAULT 5,
  supplier_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_part_cat (category),
  CONSTRAINT fk_part_sup FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE service_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_no VARCHAR(30) NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  vehicle_id INT NOT NULL,
  mechanic_id INT NULL,
  service_date DATE NOT NULL,
  mileage INT NOT NULL DEFAULT 0,
  complaint TEXT NOT NULL,
  diagnosis TEXT NULL,
  services_required TEXT NULL,
  repair_notes TEXT NULL,
  notes TEXT NULL,
  priority ENUM('Low','Normal','High','Urgent') NOT NULL DEFAULT 'Normal',
  status ENUM('Pending','Diagnosing','In Progress','Waiting for Parts','Completed','Delivered','Cancelled') NOT NULL DEFAULT 'Pending',
  estimated_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
  labor_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
  completed_at DATETIME NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_so_status (status), INDEX idx_so_date (service_date),
  CONSTRAINT fk_so_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
  CONSTRAINT fk_so_veh FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE RESTRICT,
  CONSTRAINT fk_so_mech FOREIGN KEY (mechanic_id) REFERENCES mechanics(id) ON DELETE SET NULL,
  CONSTRAINT fk_so_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE service_order_parts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  part_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_sop_order FOREIGN KEY (order_id) REFERENCES service_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_sop_part FOREIGN KEY (part_id) REFERENCES spare_parts(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE stock_movements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  part_id INT NOT NULL,
  movement_type ENUM('IN','OUT','ADJUST') NOT NULL,
  quantity INT NOT NULL COMMENT 'signed: + adds stock, - removes stock',
  reference VARCHAR(60) NULL,
  note VARCHAR(255) NULL,
  user_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_sm_part (part_id),
  CONSTRAINT fk_sm_part FOREIGN KEY (part_id) REFERENCES spare_parts(id) ON DELETE CASCADE,
  CONSTRAINT fk_sm_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE purchases (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref_no VARCHAR(30) NOT NULL UNIQUE,
  supplier_id INT NOT NULL,
  purchase_date DATE NOT NULL,
  status ENUM('Ordered','Received','Cancelled') NOT NULL DEFAULT 'Ordered',
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  notes VARCHAR(255) NULL,
  received_at DATETIME NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pur_sup FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pur_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE purchase_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  purchase_id INT NOT NULL,
  part_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_pi_pur FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  CONSTRAINT fk_pi_part FOREIGN KEY (part_id) REFERENCES spare_parts(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_no VARCHAR(30) NOT NULL UNIQUE,
  order_id INT NOT NULL UNIQUE,
  invoice_date DATE NOT NULL,
  labor_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  parts_total DECIMAL(12,2) NOT NULL DEFAULT 0,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('Unpaid','Partially Paid','Paid') NOT NULL DEFAULT 'Unpaid',
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_inv_status (status), INDEX idx_inv_date (invoice_date),
  CONSTRAINT fk_inv_order FOREIGN KEY (order_id) REFERENCES service_orders(id) ON DELETE RESTRICT,
  CONSTRAINT fk_inv_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE invoice_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  item_type ENUM('Labor','Part') NOT NULL,
  description VARCHAR(200) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL,
  line_total DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_ii_inv FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  method ENUM('Cash','Bank Transfer','Card','Mobile Wallet','Cheque') NOT NULL DEFAULT 'Cash',
  paid_at DATE NOT NULL,
  reference VARCHAR(80) NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_pay_date (paid_at),
  CONSTRAINT fk_pay_inv FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
  CONSTRAINT fk_pay_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===================== DEMO DATA =====================
INSERT INTO settings VALUES
('workshop_name','AutoFlow Auto Workshop'),
('workshop_address','Main Workshop Road, Quetta, Balochistan'),
('workshop_phone','+92 81 1234567'),
('workshop_email','info@autoflow.local'),
('currency','Rs.'),
('invoice_prefix','INV'),
('invoice_note','Thank you for choosing AutoFlow. Parts carry the manufacturer warranty.'),
('reset_demo_mode','1');

INSERT INTO mechanics (id,name,phone,email,specialization,status) VALUES
(1,'Ahmed Raza','0300-1112233','ahmed@autoflow.local','Engine & Transmission','Active'),
(2,'Bilal Khan','0301-2223344','bilal@autoflow.local','Brakes & Suspension','Active'),
(3,'Imran Shah','0302-3334455','imran@autoflow.local','Electrical & AC','Active'),
(4,'Kamran Ali','0303-4445566','kamran@autoflow.local','General Service','Active'),
(5,'Naveed Baloch','0304-5556677','naveed@autoflow.local','Body & Paint','On Leave');

INSERT INTO users (id,name,username,email,password,role,status,mechanic_id) VALUES
(1,'System Administrator','admin','admin@autoflow.local','$6$autoflowsalt1234$9Xu7Cq8KOMMr5HlyKTrK9eX5LQIPfsREYGmpLE1OBmG09kYsrz9YnIu.uAghXgB23q9QRfynXFmxSIC5WSjs2/','admin','Active',NULL),
(2,'Sara Manager','manager','manager@autoflow.local','$6$autoflowsalt1234$YpLVbh/hBuPF.gXLKto8klHt8YWAnu8yA1NXuaY5.BY1p1eQ/slupGFDBf2eWjVgV6te7TOh9yyk4jxVSW2UG.','manager','Active',NULL),
(3,'Rabia Receptionist','reception','reception@autoflow.local','$6$autoflowsalt1234$UjKEySKgquEzF5AOcxG9luAnUG7d5ls.rSP5eXWD.7ESOPTsxCVve7aDxt7c0o928BfsH0TBMYABcRdNfUlsK0','receptionist','Active',NULL),
(4,'Ahmed Raza','mechanic','ahmed@autoflow.local','$6$autoflowsalt1234$VD0kdk28aZpNLCgWbH63xqlKS2o7MXclUqezvJWaee68GuCuaL6hog3xE7XEFeyJivfAFccgt0EiR2pBaOSLL0','mechanic','Active',1);

INSERT INTO customers (id,full_name,phone,email,address) VALUES
(1,'Muhammad Asif','0333-1000001','asif@example.com','House 12, Jinnah Town'),
(2,'Sana Malik','0333-1000002','sana@example.com','Street 4, Satellite Town'),
(3,'Hamza Qureshi','0333-1000003','hamza@example.com','Block B, Samungli Road'),
(4,'Ayesha Siddiqui','0333-1000004','ayesha@example.com','Model Town'),
(5,'Tariq Mehmood','0333-1000005',NULL,'Airport Road'),
(6,'Farah Naz','0333-1000006','farah@example.com','Brewery Road'),
(7,'Usman Ghani','0333-1000007','usman@example.com','Hali Road'),
(8,'Zainab Iqbal','0333-1000008',NULL,'Chiltan Housing'),
(9,'Rashid Baloch','0333-1000009','rashid@example.com','Sariab Road'),
(10,'Nadia Hussain','0333-1000010','nadia@example.com','Zarghoon Road');

INSERT INTO vehicles (id,customer_id,reg_no,make,model,year,color,vehicle_type,engine_no,mileage) VALUES
(1,1,'BLN-1001','Toyota','Corolla',2018,'White','Car','1ZR-100231',68200),
(2,2,'BLN-1002','Honda','Civic',2020,'Black','Car','R18-554120',41500),
(3,3,'BLN-1003','Suzuki','Cultus',2019,'Silver','Car','K10-882311',55300),
(4,4,'BLN-1004','Toyota','Hilux',2017,'Grey','Pickup','2GD-778120',112400),
(5,5,'BLN-1005','Suzuki','Bolan',2015,'White','Van','F8B-120098',134900),
(6,6,'BLN-1006','Kia','Sportage',2021,'Red','SUV','G4F-330021',29800),
(7,7,'BLN-1007','Honda','City',2016,'Blue','Car','L15-410077',97650),
(8,8,'BLN-1008','Toyota','Yaris',2022,'White','Car','2NR-998123',18200),
(9,9,'BLN-1009','Hyundai','Tucson',2019,'Black','SUV','G4N-221907',63100),
(10,10,'BLN-1010','Suzuki','Alto',2021,'Silver','Car','K10-776540',32400);

INSERT INTO suppliers (id,name,company,phone,email,address) VALUES
(1,'Javed Iqbal','Iqbal Auto Parts','0321-5000001','sales@iqbalparts.example','Auto Market, Quetta'),
(2,'Shahid Mehmood','Mehmood Lubricants','0321-5000002','info@mehmoodlube.example','Industrial Area, Quetta'),
(3,'Adnan Rehman','Rehman Car Spares','0321-5000003','adnan@rehmanspares.example','Hazar Ganji, Quetta'),
(4,'Faisal Durrani','Durrani Electricals','0321-5000004','faisal@durrani.example','Prince Road, Quetta'),
(5,'Waqar Ahmed','Waqar Tyres & Suspension','0321-5000005','waqar@wts.example','Sariab Road, Quetta');

INSERT INTO spare_parts (id,sku,name,category,purchase_price,selling_price,quantity,min_stock,supplier_id) VALUES
(1,'BRK-001','Brake Pads (Front)','Brakes',2500,3500,25,8,1),
(2,'OIL-001','Engine Oil 4L 5W-30','Fluids',3200,4200,40,15,2),
(3,'FLT-001','Oil Filter','Filters',450,700,50,20,2),
(4,'FLT-002','Air Filter','Filters',700,1100,30,10,3),
(5,'SPK-001','Spark Plug Set (4)','Ignition',1800,2600,18,6,3),
(6,'BAT-001','Car Battery 12V 45Ah','Electrical',9500,12500,6,4,4),
(7,'TYR-001','Tyre 185/65 R15','Tyres',11000,14000,3,8,5),
(8,'CLT-001','Clutch Plate Kit','Transmission',6500,8800,7,3,1),
(9,'WPR-001','Wiper Blade Pair','Body',600,950,22,8,4),
(10,'BLB-001','Headlight Bulb H4','Electrical',350,600,35,12,4),
(11,'CLN-001','Coolant 4L','Fluids',1100,1600,4,10,2),
(12,'SHK-001','Shock Absorber (Front)','Suspension',5200,7200,10,4,5),
(13,'BLT-001','Timing Belt Kit','Engine',4800,6800,5,5,1),
(14,'RAD-001','Radiator Hose','Cooling',900,1400,12,5,3),
(15,'BRK-002','Brake Disc Rotor','Brakes',4200,5800,2,4,1);

INSERT INTO service_orders (id,order_no,customer_id,vehicle_id,mechanic_id,service_date,mileage,complaint,diagnosis,services_required,repair_notes,priority,status,estimated_cost,labor_cost,completed_at,created_by) VALUES
(1,'SO-2026-0001',1,1,1,DATE_SUB(CURDATE(),INTERVAL 152 DAY),68000,'Routine service due','Oil and filter worn','Oil change, filter replacement','Completed, no issues found','Normal','Delivered',6500,1500,DATE_SUB(NOW(),INTERVAL 151 DAY),3),
(2,'SO-2026-0002',2,2,2,DATE_SUB(CURDATE(),INTERVAL 102 DAY),41000,'Squeaking noise when braking','Front pads worn out','Front brake pad replacement','Pads replaced, brakes bled','High','Delivered',6500,2500,DATE_SUB(NOW(),INTERVAL 101 DAY),3),
(3,'SO-2026-0003',3,3,3,DATE_SUB(CURDATE(),INTERVAL 64 DAY),55000,'Car will not start in the morning','Battery weak','Battery replacement','New battery fitted, alternator OK','Urgent','Completed',13500,800,DATE_SUB(NOW(),INTERVAL 63 DAY),3),
(4,'SO-2026-0004',4,4,1,DATE_SUB(CURDATE(),INTERVAL 37 DAY),112000,'Engine misfire and low mileage','Spark plugs and air filter dirty','Tune-up','Tune-up completed','Normal','Completed',5500,1800,DATE_SUB(NOW(),INTERVAL 36 DAY),3),
(5,'SO-2026-0005',5,5,4,DATE_SUB(CURDATE(),INTERVAL 10 DAY),134500,'Clutch slipping','Clutch plate worn','Clutch plate replacement','Clutch kit replaced, test drive OK','High','Completed',14000,4500,DATE_SUB(NOW(),INTERVAL 8 DAY),3),
(6,'SO-2026-0006',6,6,1,DATE_SUB(CURDATE(),INTERVAL 3 DAY),29500,'Wipers not clearing the screen','Blades worn','Wiper replacement and wash','Working on it','Low','In Progress',2500,0,NULL,3),
(7,'SO-2026-0007',7,7,2,DATE_SUB(CURDATE(),INTERVAL 2 DAY),97500,'Vibration in the steering at speed','Front suspension check','Suspension inspection','Inspection under way','High','In Progress',9000,0,NULL,3),
(8,'SO-2026-0008',8,8,NULL,DATE_SUB(CURDATE(),INTERVAL 1 DAY),18200,'First free service','','First service','','Normal','Pending',3000,0,NULL,3),
(9,'SO-2026-0009',9,9,3,DATE_SUB(CURDATE(),INTERVAL 4 DAY),63000,'Engine overheating','Coolant leak, hose damaged','Radiator hose and coolant','Waiting for coolant stock','Urgent','Waiting for Parts',5000,0,NULL,3),
(10,'SO-2026-0010',10,10,1,CURDATE(),32400,'Strange noise from the engine','','Full diagnosis','','Normal','Diagnosing',4000,0,NULL,3);

INSERT INTO service_order_parts (order_id,part_id,quantity,unit_price) VALUES
(1,2,1,4200),(1,3,1,700),(2,1,1,3500),(3,6,1,12500),(4,5,1,2600),(4,4,1,1100),(5,8,1,8800),(6,9,1,950);

INSERT INTO purchases (id,ref_no,supplier_id,purchase_date,status,total,notes,received_at,created_by) VALUES
(1,'PO-2026-0001',1,DATE_SUB(CURDATE(),INTERVAL 170 DAY),'Received',71000,'Brake stock',DATE_SUB(NOW(),INTERVAL 168 DAY),2),
(2,'PO-2026-0002',2,DATE_SUB(CURDATE(),INTERVAL 120 DAY),'Received',114000,'Oil and filters',DATE_SUB(NOW(),INTERVAL 119 DAY),2),
(3,'PO-2026-0003',5,DATE_SUB(CURDATE(),INTERVAL 3 DAY),'Ordered',110000,'Tyre restock',NULL,2),
(4,'PO-2026-0004',3,DATE_SUB(CURDATE(),INTERVAL 1 DAY),'Ordered',14000,'Air filters',NULL,2);

INSERT INTO purchase_items (purchase_id,part_id,quantity,unit_price) VALUES
(1,1,20,2500),(1,15,5,4200),(2,2,30,3200),(2,3,40,450),(3,7,10,11000),(4,4,20,700);

INSERT INTO stock_movements (part_id,movement_type,quantity,reference,note,user_id) VALUES
(1,'IN',20,'PO-2026-0001','Purchase received',2),(15,'IN',5,'PO-2026-0001','Purchase received',2),
(2,'IN',30,'PO-2026-0002','Purchase received',2),(3,'IN',40,'PO-2026-0002','Purchase received',2),
(2,'OUT',-1,'SO-2026-0001','Used in service order',3),(3,'OUT',-1,'SO-2026-0001','Used in service order',3),
(1,'OUT',-1,'SO-2026-0002','Used in service order',3),(6,'OUT',-1,'SO-2026-0003','Used in service order',3),
(5,'OUT',-1,'SO-2026-0004','Used in service order',3),(4,'OUT',-1,'SO-2026-0004','Used in service order',3),
(8,'OUT',-1,'SO-2026-0005','Used in service order',4),(9,'OUT',-1,'SO-2026-0006','Used in service order',4),
(11,'ADJUST',-2,'Stock count','Damaged containers written off',2);

INSERT INTO invoices (id,invoice_no,order_id,invoice_date,labor_total,parts_total,subtotal,discount,total,paid,status,created_by) VALUES
(1,'INV-2026-0001',1,DATE_SUB(CURDATE(),INTERVAL 151 DAY),1500,4900,6400,400,6000,6000,'Paid',3),
(2,'INV-2026-0002',2,DATE_SUB(CURDATE(),INTERVAL 101 DAY),2500,3500,6000,0,6000,6000,'Paid',3),
(3,'INV-2026-0003',3,DATE_SUB(CURDATE(),INTERVAL 63 DAY),800,12500,13300,300,13000,5000,'Partially Paid',3),
(4,'INV-2026-0004',4,DATE_SUB(CURDATE(),INTERVAL 36 DAY),1800,3700,5500,0,5500,0,'Unpaid',3),
(5,'INV-2026-0005',5,DATE_SUB(CURDATE(),INTERVAL 8 DAY),4500,8800,13300,800,12500,12500,'Paid',3);

INSERT INTO invoice_items (invoice_id,item_type,description,quantity,unit_price,line_total) VALUES
(1,'Labor','Labor charges',1,1500,1500),(1,'Part','Engine Oil 4L 5W-30',1,4200,4200),(1,'Part','Oil Filter',1,700,700),
(2,'Labor','Labor charges',1,2500,2500),(2,'Part','Brake Pads (Front)',1,3500,3500),
(3,'Labor','Labor charges',1,800,800),(3,'Part','Car Battery 12V 45Ah',1,12500,12500),
(4,'Labor','Labor charges',1,1800,1800),(4,'Part','Spark Plug Set (4)',1,2600,2600),(4,'Part','Air Filter',1,1100,1100),
(5,'Labor','Labor charges',1,4500,4500),(5,'Part','Clutch Plate Kit',1,8800,8800);

INSERT INTO payments (invoice_id,amount,method,paid_at,reference,created_by) VALUES
(1,6000,'Cash',DATE_SUB(CURDATE(),INTERVAL 151 DAY),NULL,3),
(2,3000,'Cash',DATE_SUB(CURDATE(),INTERVAL 101 DAY),'Advance',3),
(2,3000,'Bank Transfer',DATE_SUB(CURDATE(),INTERVAL 96 DAY),'TRX-88231',3),
(3,5000,'Card',DATE_SUB(CURDATE(),INTERVAL 63 DAY),'POS-1204',3),
(5,12500,'Bank Transfer',DATE_SUB(CURDATE(),INTERVAL 8 DAY),'TRX-99120',3);

-- Demo security question for every demo user: question 1 (first school), answer: quetta
UPDATE users SET security_question = 1, security_answer = '$6$autoflowsalt1234$xUzoizIJw.QC8CfHEHfokUl/cH0LmS7vkYzncABVuMwdl9b4/ix93xo4Td8xFJAyvb529STJRA2IOZsAeGfcn/';
