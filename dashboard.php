<?php
// dashboard.php
session_start();
require_once __DIR__ . '/config/database.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user's borrowed books with book details
$stmt = $pdo->prepare("
    SELECT 
        bb.id as borrow_id,
        bb.borrow_date,
        bb.return_date,
        bb.status,
        b.book_id,
        b.title,
        b.author,
        b.category
    FROM borrowed_books bb 
    JOIN books b ON bb.book_id = b.book_id 
    WHERE bb.student_id = ? 
    ORDER BY bb.borrow_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$borrowed_books = $stmt->fetchAll();

// Count borrowed books
$total_borrowed = count($borrowed_books);
$active_borrowed = 0;
foreach ($borrowed_books as $book) {
    if ($book['status'] == 'borrowed') {
        $active_borrowed++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RP Karongi Library - Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">📚 RP Karongi Library</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="books.php">Books</a></li>
                    <li class="nav-item"><a class="nav-link active" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                Admin
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="admin_books.php">Manage Books</a></li>
                                <li><a class="dropdown-item" href="admin_borrowed.php">Borrowed Books</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout (<?php echo $_SESSION['username']; ?>)</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Welcome Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card bg-light">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h3>Welcome, <?php echo $_SESSION['username']; ?>!</h3>
                                <p class="text-muted mb-0">
                                    Student ID: <?php echo $_SESSION['student_id']; ?> | 
                                    Role: <?php echo ucfirst($_SESSION['role']); ?>
                                </p>
                            </div>
                            <div class="col-md-4 text-end">
                                <a href="books.php" class="btn btn-primary btn-lg">Browse Books</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body text-center">
                        <h4><?php echo $total_borrowed; ?></h4>
                        <p class="mb-0">Total Books Borrowed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-warning">
                    <div class="card-body text-center">
                        <h4><?php echo $active_borrowed; ?></h4>
                        <p class="mb-0">Currently Borrowed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body text-center">
                        <h4><?php echo $total_borrowed - $active_borrowed; ?></h4>
                        <p class="mb-0">Books Returned</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Borrowed Books Section -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">My Borrowing History</h5>
                        <span class="badge bg-primary"><?php echo $total_borrowed; ?> books</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($borrowed_books)): ?>
                            <div class="text-center py-4">
                                <div class="text-muted mb-3">
                                    <h5>No books borrowed yet</h5>
                                    <p>Start exploring our library collection!</p>
                                </div>
                                <a href="books.php" class="btn btn-primary">Browse Available Books</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>#</th>
                                            <th>Book Title</th>
                                            <th>Author</th>
                                            <th>Category</th>
                                            <th>Borrow Date</th>
                                            <th>Due Date</th>
                                            <th>Status</th>
                                            <th>Days Left</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($borrowed_books as $index => $book): 
                                            $due_date = new DateTime($book['return_date']);
                                            $today = new DateTime();
                                            $days_left = $today->diff($due_date)->days;
                                            $is_overdue = $today > $due_date;
                                        ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($book['category']); ?></span>
                                                </td>
                                                <td><?php echo date('M j, Y', strtotime($book['borrow_date'])); ?></td>
                                                <td>
                                                    <?php echo date('M j, Y', strtotime($book['return_date'])); ?>
                                                    <?php if ($is_overdue && $book['status'] == 'borrowed'): ?>
                                                        <span class="badge bg-danger">Overdue</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($book['status'] == 'borrowed'): ?>
                                                        <span class="badge bg-warning">Borrowed</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Returned</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($book['status'] == 'borrowed'): ?>
                                                        <?php if ($is_overdue): ?>
                                                            <span class="text-danger">-<?php echo $days_left; ?> days</span>
                                                        <?php else: ?>
                                                            <span class="text-success"><?php echo $days_left; ?> days</span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Summary -->
                            <div class="row mt-4">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6>Borrowing Summary</h6>
                                            <p class="mb-1">Total Books: <?php echo $total_borrowed; ?></p>
                                            <p class="mb-1">Currently Borrowed: <?php echo $active_borrowed; ?></p>
                                            <p class="mb-0">Returned: <?php echo $total_borrowed - $active_borrowed; ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body">
                                            <h6>Quick Actions</h6>
                                            <div class="d-grid gap-2">
                                                <a href="books.php" class="btn btn-primary">Borrow More Books</a>
                                                <?php if ($active_borrowed > 0): ?>
                                                    <small class="text-muted">You have <?php echo $active_borrowed; ?> active borrowings</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-5">
        <p>&copy; 2025 RP Karongi Library. All rights reserved.</p>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>