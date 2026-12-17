-- Report 1 - reservations that overlap a period, with all car and customer information
SELECT r.reservation_id, r.start_date, r.end_date, r.status, r.total,
       u.user_id, u.full_name, u.email, u.phone, u.license_no,
       c.plate_id, c.brand, c.model, c.year, c.color, c.category, c.transmission, c.fuel, c.seats, c.daily_rate, o.name AS office
FROM reservations r JOIN users u ON u.user_id = r.user_id JOIN cars c ON c.car_id = r.car_id JOIN offices o ON o.office_id = c.office_id
WHERE r.start_date <= :to AND r.end_date >= :from
ORDER BY r.start_date;

-- Report 2 - status of every car on one day (built from the status history tables)
SELECT c.plate_id, c.brand, c.model, o.name AS office,
  CASE
    WHEN s.status = 'out_of_service' THEN 'out_of_service'
    WHEN s.status = 'rented' THEN 'rented'
    WHEN EXISTS (SELECT 1 FROM reservations r
                 WHERE r.car_id = c.car_id AND :d2 >= r.start_date AND :d3 < r.end_date
                   AND (SELECT rl.status FROM reservation_log rl
                        WHERE rl.reservation_id = r.reservation_id AND DATE(rl.changed_at) <= :d4
                        ORDER BY rl.changed_at DESC, rl.log_id DESC LIMIT 1) = 'reserved') THEN 'reserved'
    ELSE 'available'
  END AS status_on_day
FROM cars c
JOIN offices o ON o.office_id = c.office_id
JOIN car_status_log s ON s.log_id = (SELECT l.log_id FROM car_status_log l
                                     WHERE l.car_id = c.car_id AND DATE(l.changed_at) <= :d1
                                     ORDER BY l.changed_at DESC, l.log_id DESC LIMIT 1)
ORDER BY c.plate_id;

-- Report 3 - all reservations of one customer
SELECT u.full_name, u.email, u.phone, u.license_no, r.reservation_id, r.start_date, r.end_date, r.status, c.model, c.plate_id
FROM users u JOIN reservations r ON r.user_id = u.user_id JOIN cars c ON c.car_id = r.car_id
WHERE u.user_id = :customer
ORDER BY r.start_date;

-- Report 4 - daily payments within a period
SELECT DATE(paid_at) AS day, COUNT(*) AS payments,
       SUM(CASE WHEN method='cash' THEN amount ELSE 0 END) AS cash,
       SUM(CASE WHEN method='card' THEN amount ELSE 0 END) AS card,
       SUM(amount) AS total
FROM payments
WHERE DATE(paid_at) BETWEEN :from AND :to
GROUP BY DATE(paid_at)
ORDER BY day;

