SET NAMES utf8mb4;

CREATE TABLE `Book` (
  ID INT UNSIGNED PRIMARY KEY,
  Title VARCHAR(200) NOT NULL,
  Publisher VARCHAR(150) NOT NULL,
  Edition VARCHAR(60) NOT NULL,
  Price DECIMAL(10,2) UNSIGNED NOT NULL,
  Quantity INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Student` (
  Num INT UNSIGNED PRIMARY KEY,
  Name VARCHAR(150) NOT NULL,
  Phone VARCHAR(30) NOT NULL,
  Bdate DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `User` (
  UserID INT UNSIGNED PRIMARY KEY,
  Username VARCHAR(100) NOT NULL UNIQUE,
  Password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Loan` (
  LoanID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  BookID INT UNSIGNED NOT NULL,
  Num INT UNSIGNED NOT NULL,
  Out_Date DATE NOT NULL,
  Due_Date DATE NOT NULL,
  FOREIGN KEY (BookID) REFERENCES `Book` (ID) ON UPDATE CASCADE ON DELETE RESTRICT,
  FOREIGN KEY (Num) REFERENCES `Student` (Num) ON UPDATE CASCADE ON DELETE RESTRICT,
  CHECK (Due_Date >= Out_Date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `Sale` (
  SaleID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  BookID INT UNSIGNED NOT NULL,
  Sold_Date DATE NOT NULL,
  UnitPrice DECIMAL(10,2) UNSIGNED NOT NULL,
  FOREIGN KEY (BookID) REFERENCES `Book` (ID) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO `Book` (ID, Title, Publisher, Edition, Price, Quantity) VALUES
  (111, 'Computer Skills', 'Random House', 'First', 21, 4),
  (112, 'Introduction to C++', 'Willy and Sons', 'First', 15, 3),
  (114, 'Database Concepts', 'Random House', 'Second', 33, 5),
  (211, 'Guide to Oracle', 'Random House', 'Third', 27, 2),
  (421, 'Data Structure', 'Pearson', 'Second', 42, 1);

INSERT INTO `Student` (Num, Name, Phone, Bdate) VALUES
  (5, 'Karam', '5489720', '1985-08-10'),
  (7, 'Ahmad', '3448445', '1991-10-16'),
  (9, 'Faris', '5436247', '1996-11-03'),
  (2, 'Fatima', '9872422', '1987-02-24'),
  (1, 'Rami', '2545644', '1988-05-28');

INSERT INTO `Loan` (BookID, Num, Out_Date, Due_Date) VALUES
  (111, 5, '2013-10-25', '2013-11-04'),
  (111, 7, '2013-10-27', '2013-11-05'),
  (211, 5, '2013-10-25', '2013-11-10'),
  (421, 1, '2013-10-30', '2013-11-13');

INSERT INTO `User` (UserID, Username, Password) VALUES
  (33, 'Hesham', '$2y$12$GNynGw82mOX4bZ6Ah.JL0e9GUOdEFhM5mtqDQR97cBlFR.LDmAX.m'),
  (44, 'Mustafa', '$2y$12$cfJ8t7PLHED4pgNzZwAMYenea.C2fyayfJ8ocqV6KOVPkNcZl8l/.'),
  (88, 'Jawad', '$2y$12$/bH7ChI00C8z4pb6XoEdbu9ZdowQHaMuvUeMfyln6o.WUcDx3iica'),
  (99, 'Khaled', '$2y$12$he6yE3Vzq3TxZRzxJNHPsetLLaXKaXbLjn3qARNZ0NpjqxgiMxCC.');

COMMIT;
