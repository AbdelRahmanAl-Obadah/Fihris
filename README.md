# fahras

fahras is a PHP and MySQL library management application for CIS 341. It includes a searchable catalog, book and student records, loans, and sales. The seed data comes from the assignment. Initial stock reflects the copies available after the historical loans.

## Run locally

1. Install PHP 8.1 or later with `pdo_mysql` and MySQL 8 or later.
2. Create an empty database named `fahras` and import `schema.sql` once. You can use phpMyAdmin or run the following command with your database user.

   ```sh
   mysql -u fahras -p fahras < schema.sql
   ```

3. Copy `config.example.php` to `config.php` and enter your database connection details.
4. From the project directory, start the server and open [http://127.0.0.1:8080](http://127.0.0.1:8080).

   ```sh
   php -S 127.0.0.1:8080 -t public
   ```

## Demo accounts

| Username | Password |
| --- | --- |
| Hesham | 1234 |
| Mustafa | 4567 |
| Jawad | 8910 |
| Khaled | 1112 |

## Project files

- `public/index.php` handles requests and navigation.
- `public/bootstrap.php` handles sessions, validation, and inventory transactions.
- `public/views.php` and `public/assets/style.css` render and style the pages.
- `schema.sql` creates the tables, foreign keys, and starter data.

## Deploy for CIS 341

1. Create a MySQL database on a PHP-compatible host and import `schema.sql` using the host's database tools.
2. Set the site's document root to `public/`. Keep the populated `config.php` one level above that root alongside `config.example.php`. Use the database hostname, port, name, and credentials supplied by the host.
3. Open the deployed HTTPS URL and verify login, book search, student management, and loans. The seed accounts are for classroom demonstration. Use distinct passwords before putting real data into the system.
4. Submit the source files and the deployed application URL. A GitHub repository provides the source files. Running the application requires a PHP host with MySQL.
