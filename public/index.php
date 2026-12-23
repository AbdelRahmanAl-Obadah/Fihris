<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

$pages = [
    'home' => 'Catalog', 'books' => 'Books', 'students' => 'Students',
    'loans' => 'Loans', 'sales' => 'Sales',
];
$titles = $pages + [
    'login' => 'Sign in', 'book-add' => 'Add book', 'book-edit' => 'Edit book',
    'book-delete' => 'Delete book', 'student-add' => 'Add student', 'student-delete' => 'Delete student',
];
$actions = [
    'login' => 'login', 'book-add' => 'book_add', 'book-edit' => 'book_edit',
    'book-delete' => 'book_delete', 'student-add' => 'student_add', 'student-delete' => 'student_delete',
    'loans' => 'borrow', 'sales' => 'sell',
];
$signedIn = isset($_SESSION['user_id']);
$page = input($_GET, 'page') ?: 'home';
if (!$signedIn && $page !== 'login') {
    redirect('login');
}
if ($signedIn && $page === 'login') {
    redirect('home');
}
if (!isset($titles[$page])) {
    http_response_code(404);
    $page = 'missing';
}

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = input($_POST, 'action');
    $old = $_POST;
    unset($old['password'], $old['csrf']);
    try {
        if (!hash_equals($_SESSION['csrf'], input($_POST, 'csrf'))) {
            http_response_code(403);
            throw new DomainException('This form has expired. Refresh the page and try again.');
        }
        if (($actions[$page] ?? null) !== $action && !($signedIn && $action === 'logout')) {
            http_response_code(400);
            throw new DomainException('This action is unavailable on this page.');
        }
        handleAction($action);
    } catch (DomainException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        $error = match ((int) ($exception->errorInfo[1] ?? 0)) {
            1062 => 'This ID is already in use. Choose another ID.',
            1451 => $action === 'book_delete'
                ? 'This book has a loan or sale on record and cannot be deleted.'
                : 'This student has a loan on record and cannot be deleted.',
            1452 => 'A required record no longer exists.',
            1205, 1213 => 'Another operation is updating this record. Try again.',
            default => 'Could not complete the action. Try again.',
        };
    } catch (Throwable $exception) {
        error_log($exception->getMessage());
        $error = 'Could not connect to the database. Check the configuration.';
    }
}

$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);
$search = input($_GET, 'q');
$field = input($_GET, 'field');
$books = $students = $available = $records = [];
$selected = null;
$ready = true;
try {
    if (in_array($page, ['home', 'books'], true)) {
        $columns = ['id' => 'ID', 'title' => 'Title', 'publisher' => 'Publisher', 'edition' => 'Edition'];
        $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $conditions = [];
        if ($search !== '') {
            foreach (isset($columns[$field]) ? [$columns[$field]] : $columns as $column) {
                $conditions[] = "$column LIKE ? ESCAPE '!'";
            }
        }
        $where = $conditions ? ' WHERE ' . implode(' OR ', $conditions) : '';
        $books = query('SELECT * FROM `Book`' . $where . ' ORDER BY Title, ID', array_fill(0, count($conditions), $pattern))->fetchAll();
    }
    if ($page === 'students') {
        $pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $students = $search === ''
            ? query('SELECT * FROM `Student` ORDER BY Name, Num')->fetchAll()
            : query("SELECT * FROM `Student` WHERE Num LIKE ? ESCAPE '!' OR Name LIKE ? ESCAPE '!' ORDER BY Name, Num", [$pattern, $pattern])->fetchAll();
    }
    if (in_array($page, ['book-edit', 'book-delete', 'student-delete'], true)) {
        $id = integer(input($_GET, 'id'), 'record ID');
        $selected = $page === 'student-delete'
            ? query('SELECT * FROM `Student` WHERE Num = ?', [$id])->fetch()
            : query('SELECT * FROM `Book` WHERE ID = ?', [$id])->fetch();
        if (!$selected) {
            http_response_code(404);
            throw new DomainException('Record not found.');
        }
    }
    if (in_array($page, ['loans', 'sales'], true)) {
        $available = query('SELECT ID, Title, Quantity, Price FROM `Book` WHERE Quantity > 0 ORDER BY Title, ID')->fetchAll();
    }
    if ($page === 'loans') {
        $students = query('SELECT Num, Name FROM `Student` ORDER BY Name, Num')->fetchAll();
        $records = query('SELECT l.*, b.Title, s.Name FROM `Loan` l JOIN `Book` b ON b.ID=l.BookID JOIN `Student` s ON s.Num=l.Num ORDER BY l.Out_Date DESC, l.LoanID DESC')->fetchAll();
    }
} catch (DomainException $exception) {
    $ready = false;
    $error = $exception->getMessage();
} catch (Throwable $exception) {
    $ready = false;
    http_response_code(503);
    error_log($exception->getMessage());
    $error = 'Could not load the data. Check the database configuration.';
}

function field(string $name, string $label, string|int $value, string $type = 'text', array $attributes = []): void
{
    echo '<label>' . e($label) . '<input required name="' . e($name) . '" type="' . e($type) . '" value="' . e($value) . '"';
    foreach ($attributes as $key => $attribute) {
        echo ' ' . e($key) . '="' . e($attribute) . '"';
    }
    echo '></label>';
}

function searchForm(string $page, string $search, string $field, bool $student = false): void
{
    ?>
    <form method="get" class="search" role="search">
        <input type="hidden" name="page" value="<?= e($page) ?>">
        <input name="q" type="search" value="<?= e($search) ?>" maxlength="200" aria-label="Search query"
               placeholder="<?= $student ? 'Search by name or ID' : 'Search by title, publisher, edition or ID' ?>">
        <?php if (!$student): ?>
            <select name="field" aria-label="Search field">
                <?php foreach (['' => 'All fields', 'title' => 'Title', 'id' => 'ID', 'publisher' => 'Publisher', 'edition' => 'Edition'] as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $field === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button type="submit">Search</button>
        <?php if ($search !== ''): ?><a class="button secondary" href="?page=<?= e($page) ?>">Clear</a><?php endif; ?>
    </form>
    <?php
}

function quantity(mixed $value): void
{
    $copies = (int) $value;
    ?>
    <span class="status <?= $copies > 0 ? 'available' : 'empty' ?>"><?= $copies > 0 ? 'In stock (' . $copies . ')' : 'Out of stock' ?></span>
    <?php
}

$active = match ($page) {
    'book-add', 'book-edit', 'book-delete' => 'books',
    'student-add', 'student-delete' => 'students',
    default => $page,
};
$label = $titles[$page] ?? 'Page not found';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($label) ?> | fahras</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= $signedIn ? 'app' : 'login' ?>">
<?php if ($signedIn): ?>
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="?page=home">fahras</a>
            <nav aria-label="Main navigation">
                <?php foreach ($pages as $key => $title): ?>
                    <a href="?page=<?= e($key) ?>" <?= $active === $key ? 'aria-current="page"' : '' ?>><?= e($title) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="account">
                <bdi><?= e($_SESSION['username']) ?></bdi>
                <?php formStart('logout'); ?><button class="secondary" type="submit">Sign out</button></form>
            </div>
        </div>
    </header>
<?php endif; ?>

<main class="<?= $signedIn ? 'container' : 'login-layout' ?>">
    <?php if ($page === 'login'): ?>
        <section class="login-form">
            <p class="brand login-brand">fahras</p>
            <h1>Sign in</h1>
            <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
            <?php formStart('login'); ?>
                <?php field('username', 'Username', input($old, 'username'), 'text', ['maxlength' => 100, 'autocomplete' => 'username', 'dir' => 'auto']); ?>
                <?php field('password', 'Password', '', 'password', ['maxlength' => 72, 'autocomplete' => 'current-password', 'dir' => 'ltr']); ?>
                <button type="submit">Sign in</button>
            </form>
        </section>
    <?php else: ?>
        <div class="page-heading">
            <div>
                <h1><?= $page === 'home' ? 'Library catalog' : e($label) ?></h1>
            </div>
            <?php if (in_array($page, ['home', 'books'], true)): ?><a class="button" href="?page=book-add">Add book</a><?php endif; ?>
            <?php if ($page === 'students'): ?><a class="button" href="?page=student-add">Add student</a><?php endif; ?>
        </div>

        <?php if ($error): ?><p class="notice error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <?php if ($success): ?><p class="notice success" role="status"><?= e($success) ?></p><?php endif; ?>
        <?php if ($ready) require __DIR__ . '/views.php'; ?>
    <?php endif; ?>
</main>
</body>
</html>
