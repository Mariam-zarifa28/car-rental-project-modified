DROP DATABASE IF EXISTS car_rental;
CREATE DATABASE car_rental CHARACTER SET utf8mb4;
USE car_rental;

-- ---------- Tables ----------
CREATE TABLE offices (
  office_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  city VARCHAR(50) NOT NULL,
  country VARCHAR(50) NOT NULL
);

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(80) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  license_no VARCHAR(30) UNIQUE,
  role ENUM('customer','admin') NOT NULL DEFAULT 'customer'
);

CREATE TABLE cars (
  car_id INT AUTO_INCREMENT PRIMARY KEY,
  plate_id VARCHAR(20) NOT NULL UNIQUE,
  brand VARCHAR(40) NOT NULL,
  model VARCHAR(40) NOT NULL,
  year SMALLINT NOT NULL,
  color VARCHAR(20) NOT NULL,
  category VARCHAR(20) NOT NULL,
  transmission ENUM('automatic','manual') NOT NULL,
  fuel ENUM('petrol','diesel','electric','hybrid') NOT NULL,
  seats TINYINT NOT NULL,
  daily_rate DECIMAL(8,2) NOT NULL,
  office_id INT NOT NULL,
  status ENUM('active','rented','out_of_service') NOT NULL DEFAULT 'active',
  CHECK (daily_rate > 0),
  CHECK (year BETWEEN 1990 AND 2100),
  CHECK (seats BETWEEN 1 AND 60),
  FOREIGN KEY (office_id) REFERENCES offices(office_id),
  INDEX idx_cars_search (status, category, brand)
);

-- history of every status change of a car (used by the "status on a day" report)
CREATE TABLE car_status_log (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  car_id INT NOT NULL,
  status ENUM('active','rented','out_of_service') NOT NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (car_id) REFERENCES cars(car_id),
  INDEX idx_carlog (car_id, changed_at)
);

-- periods in which a car was (or is) under maintenance
CREATE TABLE maintenance (
  maintenance_id INT AUTO_INCREMENT PRIMARY KEY,
  car_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NULL,
  description VARCHAR(200) NOT NULL,
  CHECK (end_date IS NULL OR end_date >= start_date),
  FOREIGN KEY (car_id) REFERENCES cars(car_id),
  INDEX idx_maint (car_id, end_date)
);

CREATE TABLE reservations (
  reservation_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  car_id INT NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  status ENUM('reserved','picked_up','returned','cancelled') NOT NULL DEFAULT 'reserved',
  picked_up_at DATETIME,
  returned_at DATETIME,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (end_date > start_date),
  CHECK (total >= 0),
  FOREIGN KEY (user_id) REFERENCES users(user_id),
  FOREIGN KEY (car_id) REFERENCES cars(car_id),
  INDEX idx_res_car_dates (car_id, start_date, end_date),
  INDEX idx_res_status (status)
);

-- history of every status change of a reservation (created, picked up, returned, cancelled)
CREATE TABLE reservation_log (
  log_id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  status ENUM('reserved','picked_up','returned','cancelled') NOT NULL,
  changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reservation_id) REFERENCES reservations(reservation_id),
  INDEX idx_reslog (reservation_id, changed_at)
);

CREATE TABLE payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method ENUM('cash','card') NOT NULL,
  paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (amount > 0),
  FOREIGN KEY (reservation_id) REFERENCES reservations(reservation_id),
  INDEX idx_pay_date (paid_at)
);

-- ---------- Test data (all dates are relative to the day you import this file) ----------
INSERT INTO offices (name,city,country) VALUES
('Alexandria Office','Alexandria','Egypt'),('Cairo Office','Cairo','Egypt'),('Dubai Office','Dubai','UAE');

-- admin password: admin123      customers password: customer123
INSERT INTO users (full_name,email,password,phone,license_no,role) VALUES
('System Admin','admin@rental.com','$2y$10$4YrPUyFVkdGMVL4sGevIvOdraDMIT7GQqxEWTkMROqu9sX7QnPUw2','01000000000',NULL,'admin'),
('Ahmed Hassan','ahmed@example.com','$2y$10$xVfby91f6YR9Bgj89fVypuaSpXkVdnZowbhPtU03gPeFfOK6CN1b2','01010000001','LIC1001','customer'),
('Sara Ali','sara@example.com','$2y$10$xVfby91f6YR9Bgj89fVypuaSpXkVdnZowbhPtU03gPeFfOK6CN1b2','01010000002','LIC1002','customer'),
('Omar Adel','omar@example.com','$2y$10$xVfby91f6YR9Bgj89fVypuaSpXkVdnZowbhPtU03gPeFfOK6CN1b2','01010000003','LIC1003','customer'),
('Mona Samir','mona@example.com','$2y$10$xVfby91f6YR9Bgj89fVypuaSpXkVdnZowbhPtU03gPeFfOK6CN1b2','01010000004','LIC1004','customer'),
('Youssef Khaled','youssef@example.com','$2y$10$xVfby91f6YR9Bgj89fVypuaSpXkVdnZowbhPtU03gPeFfOK6CN1b2','01010000005','LIC1005','customer'),
('Laila Mostafa','laila@example.com','$2y$10$xVfby91f6YR9Bgj89fVypuaSpXkVdnZowbhPtU03gPeFfOK6CN1b2','01010000006','LIC1006','customer');

INSERT INTO cars (plate_id,brand,model,year,color,category,transmission,fuel,seats,daily_rate,office_id,status) VALUES
('ALX-101','Toyota','Corolla',2025,'White','Sedan','automatic','petrol',5,1200,1,'active'),
('ALX-102','Hyundai','Accent',2023,'Silver','Sedan','manual','petrol',5,800,1,'rented'),
('ALX-103','Kia','Sportage',2024,'Black','SUV','automatic','petrol',5,1800,1,'active'),
('CAI-201','Nissan','Sunny',2022,'Red','Sedan','manual','petrol',5,700,2,'active'),
('CAI-202','BMW','X5',2024,'Blue','SUV','automatic','diesel',5,4000,2,'out_of_service'),
('CAI-203','Toyota','Hiace',2023,'White','Van','manual','diesel',14,2200,2,'active'),
('DXB-301','Tesla','Model 3',2025,'White','Sedan','automatic','electric',5,3000,3,'active'),
('DXB-302','Toyota','RAV4',2025,'Grey','SUV','automatic','hybrid',5,2500,3,'active'),
('ALX-104','Kia','Cerato',2024,'Grey','Sedan','automatic','petrol',5,1500,1,'active'),
('CAI-204','Hyundai','Tucson',2023,'White','SUV','automatic','petrol',5,1900,2,'active'),
('CAI-205','Chevrolet','Optra',2021,'Blue','Sedan','manual','petrol',5,650,2,'active'),
('DXB-303','Nissan','Patrol',2024,'Black','SUV','automatic','petrol',7,3500,3,'active');

-- car status history: every car starts "active" 60 days ago, then the changes below
INSERT INTO car_status_log (car_id,status,changed_at)
SELECT car_id,'active',CURDATE() - INTERVAL 60 DAY FROM cars;
INSERT INTO car_status_log (car_id,status,changed_at) VALUES
(6,'rented',CURDATE() - INTERVAL 30 DAY),(6,'active',CURDATE() - INTERVAL 27 DAY),
(11,'out_of_service',CURDATE() - INTERVAL 40 DAY),(11,'active',CURDATE() - INTERVAL 35 DAY),
(5,'rented',CURDATE() - INTERVAL 25 DAY),(5,'active',CURDATE() - INTERVAL 22 DAY),
(1,'rented',CURDATE() - INTERVAL 20 DAY),(1,'active',CURDATE() - INTERVAL 17 DAY),
(9,'rented',CURDATE() - INTERVAL 15 DAY),(9,'active',CURDATE() - INTERVAL 12 DAY),
(4,'rented',CURDATE() - INTERVAL 10 DAY),(4,'active',CURDATE() - INTERVAL 8 DAY),
(10,'rented',CURDATE() - INTERVAL 6 DAY),(10,'active',CURDATE() - INTERVAL 3 DAY),
(5,'out_of_service',CURDATE() - INTERVAL 5 DAY),
(2,'rented',CURDATE() - INTERVAL 1 DAY);

INSERT INTO maintenance (car_id,start_date,end_date,description) VALUES
(11,CURDATE() - INTERVAL 40 DAY,CURDATE() - INTERVAL 35 DAY,'Brake replacement'),
(5,CURDATE() - INTERVAL 5 DAY,NULL,'Engine inspection');

INSERT INTO reservations (user_id,car_id,start_date,end_date,total,status,picked_up_at,returned_at,created_at) VALUES
(2,1,CURDATE()-INTERVAL 20 DAY,CURDATE()-INTERVAL 17 DAY,3600,'returned',CURDATE()-INTERVAL 20 DAY,CURDATE()-INTERVAL 17 DAY,CURDATE()-INTERVAL 22 DAY),   -- 1
(3,4,CURDATE()-INTERVAL 10 DAY,CURDATE()-INTERVAL 8 DAY,1400,'returned',CURDATE()-INTERVAL 10 DAY,CURDATE()-INTERVAL 8 DAY,CURDATE()-INTERVAL 12 DAY),     -- 2
(4,2,CURDATE()-INTERVAL 1 DAY,CURDATE()+INTERVAL 3 DAY,3200,'picked_up',CURDATE()-INTERVAL 1 DAY,NULL,CURDATE()-INTERVAL 2 DAY),                              -- 3
(5,3,CURDATE(),CURDATE()+INTERVAL 2 DAY,3600,'reserved',NULL,NULL,CURDATE()-INTERVAL 1 DAY),                                                                    -- 4 (partly paid)
(2,7,CURDATE()+INTERVAL 5 DAY,CURDATE()+INTERVAL 7 DAY,6000,'reserved',NULL,NULL,CURDATE()-INTERVAL 1 DAY),                                                     -- 5
(3,8,CURDATE()+INTERVAL 8 DAY,CURDATE()+INTERVAL 9 DAY,2500,'cancelled',NULL,NULL,CURDATE()-INTERVAL 3 DAY),                                                    -- 6
(6,9,CURDATE()-INTERVAL 15 DAY,CURDATE()-INTERVAL 12 DAY,4500,'returned',CURDATE()-INTERVAL 15 DAY,CURDATE()-INTERVAL 12 DAY,CURDATE()-INTERVAL 18 DAY),       -- 7
(7,10,CURDATE()-INTERVAL 6 DAY,CURDATE()-INTERVAL 3 DAY,5700,'returned',CURDATE()-INTERVAL 6 DAY,CURDATE()-INTERVAL 3 DAY,CURDATE()-INTERVAL 9 DAY),          -- 8
(4,6,CURDATE()-INTERVAL 30 DAY,CURDATE()-INTERVAL 27 DAY,6600,'returned',CURDATE()-INTERVAL 30 DAY,CURDATE()-INTERVAL 27 DAY,CURDATE()-INTERVAL 35 DAY),       -- 9
(5,12,CURDATE()+INTERVAL 2 DAY,CURDATE()+INTERVAL 6 DAY,14000,'reserved',NULL,NULL,CURDATE()),                                                                  -- 10 (unpaid)
(6,1,CURDATE()+INTERVAL 10 DAY,CURDATE()+INTERVAL 13 DAY,3600,'reserved',NULL,NULL,CURDATE()),                                                                  -- 11 (unpaid)
(7,11,CURDATE()-INTERVAL 5 DAY,CURDATE()-INTERVAL 3 DAY,1300,'cancelled',NULL,NULL,CURDATE()-INTERVAL 8 DAY),                                                   -- 12 (cancelled during its dates)
(2,5,CURDATE()-INTERVAL 25 DAY,CURDATE()-INTERVAL 22 DAY,12000,'returned',CURDATE()-INTERVAL 25 DAY,CURDATE()-INTERVAL 22 DAY,CURDATE()-INTERVAL 30 DAY);    -- 13

INSERT INTO reservation_log (reservation_id,status,changed_at) VALUES
(1,'reserved',CURDATE()-INTERVAL 22 DAY),(1,'picked_up',CURDATE()-INTERVAL 20 DAY),(1,'returned',CURDATE()-INTERVAL 17 DAY),
(2,'reserved',CURDATE()-INTERVAL 12 DAY),(2,'picked_up',CURDATE()-INTERVAL 10 DAY),(2,'returned',CURDATE()-INTERVAL 8 DAY),
(3,'reserved',CURDATE()-INTERVAL 2 DAY),(3,'picked_up',CURDATE()-INTERVAL 1 DAY),
(4,'reserved',CURDATE()-INTERVAL 1 DAY),
(5,'reserved',CURDATE()-INTERVAL 1 DAY),
(6,'reserved',CURDATE()-INTERVAL 3 DAY),(6,'cancelled',CURDATE()-INTERVAL 1 DAY),
(7,'reserved',CURDATE()-INTERVAL 18 DAY),(7,'picked_up',CURDATE()-INTERVAL 15 DAY),(7,'returned',CURDATE()-INTERVAL 12 DAY),
(8,'reserved',CURDATE()-INTERVAL 9 DAY),(8,'picked_up',CURDATE()-INTERVAL 6 DAY),(8,'returned',CURDATE()-INTERVAL 3 DAY),
(9,'reserved',CURDATE()-INTERVAL 35 DAY),(9,'picked_up',CURDATE()-INTERVAL 30 DAY),(9,'returned',CURDATE()-INTERVAL 27 DAY),
(10,'reserved',CURDATE()),
(11,'reserved',CURDATE()),
(12,'reserved',CURDATE()-INTERVAL 8 DAY),(12,'cancelled',CURDATE()-INTERVAL 4 DAY),
(13,'reserved',CURDATE()-INTERVAL 30 DAY),(13,'picked_up',CURDATE()-INTERVAL 25 DAY),(13,'returned',CURDATE()-INTERVAL 22 DAY);

INSERT INTO payments (reservation_id,amount,method,paid_at) VALUES
(1,1200,'card',CURDATE()-INTERVAL 22 DAY),(1,2400,'cash',CURDATE()-INTERVAL 20 DAY),
(2,1400,'cash',CURDATE()-INTERVAL 10 DAY),
(3,3200,'card',CURDATE()-INTERVAL 2 DAY),
(4,1000,'card',CURDATE()),
(5,6000,'card',CURDATE()-INTERVAL 1 DAY),
(7,4500,'card',CURDATE()-INTERVAL 18 DAY),
(8,2000,'card',CURDATE()-INTERVAL 9 DAY),(8,3700,'cash',CURDATE()-INTERVAL 6 DAY),
(9,6600,'cash',CURDATE()-INTERVAL 30 DAY),
(13,6000,'card',CURDATE()-INTERVAL 30 DAY),(13,6000,'cash',CURDATE()-INTERVAL 25 DAY);

