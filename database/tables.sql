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

