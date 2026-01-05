-- Demo data for testing
-- Run this after schema.sql

USE daybook;

-- Sample people for admin user
INSERT INTO people (user_id, name, phone, email, notes) VALUES
(1, 'Rahul Sharma', '9876543210', 'rahul@example.com', 'College friend'),
(1, 'Priya Patel', '9876543211', 'priya@example.com', 'Neighbor'),
(1, 'Amit Kumar', '9876543212', 'amit@example.com', 'Office colleague'),
(1, 'Neha Singh', '9876543213', 'neha@example.com', 'Business partner'),
(1, 'Vikram Verma', '9876543214', 'vikram@example.com', 'Vendor'),
(1, 'Anjali Gupta', '9876543215', NULL, 'Family friend'),
(1, 'Ravi Mehta', '9876543216', 'ravi@example.com', 'Contractor'),
(1, 'Sunita Joshi', NULL, 'sunita@example.com', 'Online seller');

-- Sample transactions
INSERT INTO transactions (user_id, person_id, type, amount, date, category_id, payment_mode, notes) VALUES
-- Rahul Sharma - Lent money
(1, 1, 'lent', 15000.00, '2025-12-01', 1, 'cash', 'Personal loan'),
(1, 1, 'received', 5000.00, '2025-12-15', 1, 'upi', 'Partial repayment'),

-- Priya Patel - Business transactions
(1, 2, 'paid', 8500.00, '2025-12-05', 3, 'bank', 'Office supplies'),
(1, 2, 'got_paid', 12000.00, '2025-12-20', 3, 'bank', 'Commission payment'),

-- Amit Kumar - Salary advance
(1, 3, 'lent', 25000.00, '2025-11-25', 2, 'bank', 'Salary advance'),
(1, 3, 'received', 10000.00, '2025-12-10', 2, 'upi', 'First installment'),
(1, 3, 'received', 10000.00, '2025-12-25', 2, 'upi', 'Second installment'),

-- Neha Singh - Investment
(1, 4, 'lent', 50000.00, '2025-11-15', 5, 'bank', 'Business investment'),
(1, 4, 'got_paid', 5000.00, '2025-12-15', 5, 'bank', 'Monthly returns'),

-- Vikram Verma - Vendor payments
(1, 5, 'paid', 35000.00, '2025-12-01', 3, 'bank', 'Raw materials'),
(1, 5, 'paid', 22000.00, '2025-12-18', 3, 'upi', 'Packaging supplies'),

-- Anjali Gupta - Personal
(1, 6, 'lent', 3000.00, '2025-12-10', 4, 'cash', 'Medical emergency'),

-- Ravi Mehta - Contractor
(1, 7, 'paid', 45000.00, '2025-11-20', 3, 'bank', 'Project advance'),
(1, 7, 'paid', 30000.00, '2025-12-20', 3, 'bank', 'Project completion'),

-- Sunita Joshi - Online purchases
(1, 8, 'paid', 7500.00, '2025-12-05', 4, 'card', 'Online order'),
(1, 8, 'got_paid', 1500.00, '2025-12-12', 4, 'upi', 'Refund');

-- Recent transactions (current month)
INSERT INTO transactions (user_id, person_id, type, amount, date, category_id, payment_mode, notes) VALUES
(1, 1, 'lent', 5000.00, CURDATE() - INTERVAL 5 DAY, 4, 'upi', 'Quick loan'),
(1, 2, 'got_paid', 3500.00, CURDATE() - INTERVAL 3 DAY, 3, 'upi', 'Project payment'),
(1, 4, 'got_paid', 5000.00, CURDATE() - INTERVAL 1 DAY, 5, 'bank', 'Monthly returns'),
(1, 6, 'received', 1500.00, CURDATE(), 4, 'cash', 'Partial return');
