<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

if ($page === 'home' || $page === 'books'): ?>
    <section class="panel catalog" aria-labelledby="catalog-title">
        <div class="section-heading"><h2 id="catalog-title">All books</h2><span><?= count($books) ?> <?= count($books) === 1 ? 'result' : 'results' ?></span></div>
        <?php searchForm($page, $search, $field); ?>
        <?php if (!$books): ?>
            <p class="blank">No books found.</p>
        <?php else: ?>
            <div class="table-scroll"><table>
                <thead><tr><th>ID</th><th>Title</th><th>Publisher</th><th>Edition</th><th>Price (JOD)</th><th>Stock</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td><bdi><?= e($book['ID']) ?></bdi></td>
                        <th scope="row"><bdi><?= e($book['Title']) ?></bdi></th>
                        <td><bdi><?= e($book['Publisher']) ?></bdi></td>
                        <td><bdi><?= e($book['Edition']) ?></bdi></td>
                        <td><bdi><?= e($book['Price']) ?></bdi></td>
                        <td><?php quantity($book['Quantity']); ?></td>
                        <td class="row-actions"><a href="?page=book-edit&amp;id=<?= e($book['ID']) ?>">Edit</a><a class="danger-link" href="?page=book-delete&amp;id=<?= e($book['ID']) ?>">Delete</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>

<?php elseif ($page === 'students'): ?>
    <section class="panel" aria-labelledby="student-title">
        <div class="section-heading"><h2 id="student-title">Student directory</h2><span><?= count($students) ?> <?= count($students) === 1 ? 'result' : 'results' ?></span></div>
        <?php searchForm($page, $search, '', true); ?>
        <?php if (!$students): ?><p class="blank">No students found.</p><?php else: ?>
            <div class="table-scroll"><table>
                <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Date of birth</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($students as $student): ?>
                    <tr><td><bdi><?= e($student['Num']) ?></bdi></td><th scope="row"><bdi><?= e($student['Name']) ?></bdi></th>
                        <td><bdi><?= e($student['Phone']) ?></bdi></td><td><bdi><?= e($student['Bdate']) ?></bdi></td>
                        <td><a class="danger-link" href="?page=student-delete&amp;id=<?= e($student['Num']) ?>">Delete</a></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>

<?php elseif ($page === 'book-add' || $page === 'book-edit'): ?>
    <?php $editing = $page === 'book-edit'; ?>
    <section class="panel form-panel" aria-label="Book details">
        <?php formStart($editing ? 'book_edit' : 'book_add'); ?>
            <?php if ($editing): ?>
                <input type="hidden" name="original_quantity" value="<?= e($old ? input($old, 'original_quantity') : $selected['Quantity']) ?>">
            <?php endif; ?>
            <div class="form-grid">
                <?php
                field('id', 'Book ID', input($old, 'id') ?: ($selected['ID'] ?? ''), 'number', ['min' => 1, 'max' => 2147483647]);
                field('title', 'Title', $old ? input($old, 'title') : ($selected['Title'] ?? ''), 'text', ['maxlength' => 200, 'dir' => 'auto']);
                field('publisher', 'Publisher', $old ? input($old, 'publisher') : ($selected['Publisher'] ?? ''), 'text', ['maxlength' => 150, 'dir' => 'auto']);
                field('edition', 'Edition', $old ? input($old, 'edition') : ($selected['Edition'] ?? ''), 'text', ['maxlength' => 60, 'dir' => 'auto']);
                field('price', 'Price (JOD)', $old ? input($old, 'price') : ($selected['Price'] ?? ''), 'number', ['min' => 0, 'max' => '99999999.99', 'step' => '0.01']);
                field('quantity', 'Copies in stock', $old ? input($old, 'quantity') : ($selected['Quantity'] ?? ''), 'number', ['min' => 0, 'max' => 2147483647]);
                ?>
            </div>
            <div class="form-actions"><button type="submit"><?= $editing ? 'Save changes' : 'Add book' ?></button><a class="button secondary" href="?page=books">Cancel</a></div>
        </form>
    </section>

<?php elseif ($page === 'student-add'): ?>
    <section class="panel form-panel" aria-label="Student details">
        <?php formStart('student_add'); ?>
            <div class="form-grid">
                <?php
                field('num', 'Student ID', input($old, 'num'), 'number', ['min' => 1, 'max' => 2147483647]);
                field('name', 'Name', input($old, 'name'), 'text', ['maxlength' => 150, 'dir' => 'auto']);
                field('phone', 'Phone', input($old, 'phone'), 'tel', ['maxlength' => 30, 'dir' => 'ltr']);
                field('birth', 'Date of birth', input($old, 'birth'), 'date', ['min' => '1000-01-01', 'max' => date('Y-m-d')]);
                ?>
            </div>
            <div class="form-actions"><button type="submit">Add student</button><a class="button secondary" href="?page=students">Cancel</a></div>
        </form>
    </section>

<?php elseif ($page === 'book-delete' || $page === 'student-delete'): ?>
    <?php $isBook = $page === 'book-delete'; ?>
    <section class="panel form-panel">
        <h2>Confirm deletion</h2>
        <p>Delete <strong><bdi><?= e($selected[$isBook ? 'Title' : 'Name']) ?></bdi></strong> with ID <bdi><?= e($selected[$isBook ? 'ID' : 'Num']) ?></bdi>?</p>
        <?php formStart($isBook ? 'book_delete' : 'student_delete'); ?>
            <div class="form-actions"><button class="danger" type="submit">Confirm deletion</button><a class="button secondary" href="?page=<?= $isBook ? 'books' : 'students' ?>">Cancel</a></div>
        </form>
    </section>

<?php elseif ($page === 'loans' || $page === 'sales'): ?>
    <?php $lending = $page === 'loans'; ?>
    <div class="transaction-grid">
        <section class="panel">
            <h2><?= $lending ? 'New loan' : 'Sell a copy' ?></h2>
            <?php if (!$available || ($lending && !$students)): ?>
                <p class="blank"><?= !$available ? 'No copies in stock.' : 'Add a student before recording a loan.' ?></p>
                <?php if ($available && $lending): ?><a class="button secondary" href="?page=student-add">Add student</a><?php endif; ?>
            <?php else: ?>
                <?php formStart($lending ? 'borrow' : 'sell'); ?>
                    <div class="form-grid">
                        <label>Book
                            <select name="book_id" required>
                                <option value="">Choose a book</option>
                                <?php foreach ($available as $book): ?>
                                    <option dir="auto" value="<?= e($book['ID']) ?>" <?= input($old, 'book_id') === (string) $book['ID'] ? 'selected' : '' ?>><?= e($book['Title']) ?> · <?= e($book['ID']) ?><?= $lending ? '' : ' · ' . e($book['Price']) . ' JOD' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <?php if ($lending): ?>
                            <label>Student
                                <select name="student_id" required>
                                    <option value="">Choose a student</option>
                                    <?php foreach ($students as $student): ?>
                                        <option dir="auto" value="<?= e($student['Num']) ?>" <?= input($old, 'student_id') === (string) $student['Num'] ? 'selected' : '' ?>><?= e($student['Name']) ?> · <?= e($student['Num']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <?php
                            field('out_date', 'Loan date', $old ? input($old, 'out_date') : date('Y-m-d'), 'date');
                            field('due_date', 'Due date', $old ? input($old, 'due_date') : date('Y-m-d', strtotime('+7 days')), 'date');
                            ?>
                        <?php else: ?>
                            <?php field('sold_date', 'Sale date', $old ? input($old, 'sold_date') : date('Y-m-d'), 'date'); ?>
                        <?php endif; ?>
                    </div>
                    <div class="form-actions"><button type="submit"><?= $lending ? 'Record loan' : 'Record sale' ?></button></div>
                </form>
            <?php endif; ?>
        </section>
        <section class="panel">
            <h2>Available books</h2>
            <?php if (!$available): ?><p class="blank">No books in stock.</p><?php else: ?>
                <div class="table-scroll"><table>
                    <thead><tr><th>ID</th><th>Book</th><th>Stock</th></tr></thead>
                    <tbody>
                    <?php foreach ($available as $book): ?>
                        <tr><td><bdi><?= e($book['ID']) ?></bdi></td><th scope="row"><bdi><?= e($book['Title']) ?></bdi></th><td><?= e($book['Quantity']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </section>
    </div>
    <?php if ($lending): ?>
        <section class="panel transaction-history">
            <div class="section-heading"><h2>Loan history</h2><span><?= count($records) ?> <?= count($records) === 1 ? 'record' : 'records' ?></span></div>
            <?php if (!$records): ?><p class="blank">No records yet.</p><?php else: ?>
                <div class="table-scroll"><table>
                    <thead><tr><th>Book</th><th>Student</th><th>Loan date</th><th>Due date</th></tr></thead>
                    <tbody>
                    <?php foreach ($records as $record): ?>
                        <tr><th scope="row"><bdi><?= e($record['Title']) ?> · <?= e($record['BookID']) ?></bdi></th>
                            <td data-label="Student"><bdi><?= e($record['Name']) ?> · <?= e($record['Num']) ?></bdi></td>
                            <td data-label="Loan date"><bdi><?= e($record['Out_Date']) ?></bdi></td><td data-label="Due date"><bdi><?= e($record['Due_Date']) ?></bdi></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

<?php else: ?>
    <p><a class="button" href="?page=home">Back to catalog</a></p>
<?php endif; ?>
