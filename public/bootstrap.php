<?php
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Asia/Amman');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $file = dirname(__DIR__) . '/config.php';
    if (!is_file($file)) {
        throw new RuntimeException('Missing database configuration.');
    }
    $config = require $file;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['host'], $config['port'], $config['database']);
    return $pdo = new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function redirect(string $page): never
{
    header('Location: ?page=' . $page, true, 303);
    exit;
}

function done(string $message, string $page): never
{
    $_SESSION['success'] = $message;
    redirect($page);
}

function csrfField(): void
{
    echo '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function formStart(string $action): void
{
    echo '<form method="post">';
    csrfField();
    echo '<input type="hidden" name="action" value="' . e($action) . '">';
}

function integer(string $value, string $label, int $min = 1): int
{
    if (!preg_match('/^[0-9]{1,10}$/D', $value) || (float) $value < $min || (float) $value > 2147483647) {
        throw new DomainException("Enter a valid number for $label.");
    }
    return (int) $value;
}

function requiredText(string $value, string $label, int $length): string
{
    if ($value === '' || !preg_match('/^.{1,' . $length . '}$/uD', $value)) {
        throw new DomainException("Enter $label using up to $length characters.");
    }
    return $value;
}

function validDate(string $value, string $label): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value || $value < '1000-01-01' || $value > '9999-12-31') {
        throw new DomainException("Enter a valid date for $label.");
    }
    return $value;
}

function reserveCopy(int $book, callable $record): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $changed = query('UPDATE `Book` SET Quantity = Quantity - 1 WHERE ID = ? AND Quantity > 0', [$book]);
        if ($changed->rowCount() !== 1) {
            throw new DomainException('This book is out of stock. Choose another book.');
        }
        $record();
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function handleAction(string $action): never
{
    if ($action === 'login') {
        $username = requiredText(input($_POST, 'username'), 'Username', 100);
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $user = query('SELECT UserID, Username, Password FROM `User` WHERE Username = ?', [$username])->fetch();
        if (!$user || strlen($password) > 72 || !password_verify($password, $user['Password'])) {
            throw new DomainException('Incorrect username or password.');
        }
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $user['UserID'], 'username' => $user['Username']];
        redirect('home');
    }
    if ($action === 'logout') {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600, 'path' => $cookie['path'], 'domain' => $cookie['domain'],
            'secure' => $cookie['secure'], 'httponly' => $cookie['httponly'], 'samesite' => $cookie['samesite'],
        ]);
        session_destroy();
        redirect('login');
    }
    if ($action === 'book_add' || $action === 'book_edit') {
        $id = integer(input($_POST, 'id'), 'Book ID');
        $title = requiredText(input($_POST, 'title'), 'Title', 200);
        $publisher = requiredText(input($_POST, 'publisher'), 'Publisher', 150);
        $edition = requiredText(input($_POST, 'edition'), 'Edition', 60);
        $price = input($_POST, 'price');
        if (!preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', $price)) {
            throw new DomainException('Enter a valid price with up to two decimal places.');
        }
        $quantity = integer(input($_POST, 'quantity'), 'Stock', 0);
        $values = [$id, $title, $publisher, $edition, $price, $quantity];
        if ($action === 'book_add') {
            query('INSERT INTO `Book` (ID, Title, Publisher, Edition, Price, Quantity) VALUES (?, ?, ?, ?, ?, ?)', $values);
            done('Book added.', 'books');
        }
        $original = integer(input($_GET, 'id'), 'current book ID');
        $originalQuantity = integer(input($_POST, 'original_quantity'), 'previous stock', 0);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $current = query('SELECT Quantity FROM `Book` WHERE ID = ? FOR UPDATE', [$original])->fetchColumn();
            if ($current === false) {
                throw new DomainException('Book not found.');
            }
            if ($quantity !== $originalQuantity && (int) $current !== $originalQuantity) {
                throw new DomainException('The stock changed while you were editing. Reopen the book to see the current stock.');
            }
            $values[5] = $quantity === $originalQuantity ? (int) $current : $quantity;
            query('UPDATE `Book` SET ID=?, Title=?, Publisher=?, Edition=?, Price=?, Quantity=? WHERE ID=?', [...$values, $original]);
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
        done('Book updated.', 'books');
    }
    if ($action === 'book_delete' || $action === 'student_delete') {
        $book = $action === 'book_delete';
        $id = integer(input($_GET, 'id'), $book ? 'Book ID' : 'Student ID');
        $deleted = $book
            ? query('DELETE FROM `Book` WHERE ID = ?', [$id])
            : query('DELETE FROM `Student` WHERE Num = ?', [$id]);
        if ($deleted->rowCount() !== 1) {
            throw new DomainException('Record not found.');
        }
        done($book ? 'Book deleted.' : 'Student deleted.', $book ? 'books' : 'students');
    }
    if ($action === 'student_add') {
        $num = integer(input($_POST, 'num'), 'Student ID');
        $name = requiredText(input($_POST, 'name'), 'Name', 150);
        $phone = input($_POST, 'phone');
        if (!preg_match('/^\+?[0-9][0-9 ()-]{4,29}$/D', $phone)) {
            throw new DomainException('Enter a valid phone number.');
        }
        $birth = validDate(input($_POST, 'birth'), 'Date of birth');
        if ($birth > date('Y-m-d')) {
            throw new DomainException('Date of birth must be today or earlier.');
        }
        query('INSERT INTO `Student` (Num, Name, Phone, Bdate) VALUES (?, ?, ?, ?)', [$num, $name, $phone, $birth]);
        done('Student added.', 'students');
    }
    if ($action === 'borrow') {
        $book = integer(input($_POST, 'book_id'), 'Book');
        $student = integer(input($_POST, 'student_id'), 'Student');
        $out = validDate(input($_POST, 'out_date'), 'Loan date');
        $due = validDate(input($_POST, 'due_date'), 'Due date');
        if ($due < $out) {
            throw new DomainException('The due date must be on or after the loan date.');
        }
        reserveCopy($book, static function () use ($book, $student, $out, $due): void {
            query('INSERT INTO `Loan` (BookID, Num, Out_Date, Due_Date) VALUES (?, ?, ?, ?)', [$book, $student, $out, $due]);
        });
        done('Loan recorded and stock updated.', 'loans');
    }
    if ($action === 'sell') {
        $book = integer(input($_POST, 'book_id'), 'Book');
        $date = validDate(input($_POST, 'sold_date'), 'Sale date');
        reserveCopy($book, static function () use ($book, $date): void {
            query('INSERT INTO `Sale` (BookID, Sold_Date, UnitPrice) SELECT ID, ?, Price FROM `Book` WHERE ID = ?', [$date, $book]);
        });
        done('Sale recorded and stock updated.', 'sales');
    }
    throw new DomainException('This action is unavailable.');
}
