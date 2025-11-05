<?php
// admin_books.php
session_start();
require_once __DIR__ . '/config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_book'])) {
        $title = trim($_POST['title']);
        $author = trim($_POST['author']);
        $category = trim($_POST['category']);
        
        $errors = [];
        
        if (empty($title)) $errors[] = "Title is required";
        if (empty($author)) $errors[] = "Author is required";
        
        if (empty($errors)) {
            $stmt = $pdo->prepare("INSERT INTO books (title, author, category) VALUES (?, ?, ?)");
            if ($stmt->execute([$title, $author, $category])) {
                $_SESSION['success'] = "Book added successfully!";
                header("Location: admin_books.php");
                exit();
            } else {
                $errors[] = "Failed to add book";
            }
        }
    }
    
    // Handle update - FIXED: Check if update_book is set
    if (isset($_POST['update_book'])) {
        $book_id = $_POST['book_id'];
        $title = trim($_POST['title']);
        $author = trim($_POST['author']);
        $category = trim($_POST['category']);
        
        $errors = [];
        
        if (empty($title)) $errors[] = "Title is required";
        if (empty($author)) $errors[] = "Author is required";
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE books SET title = ?, author = ?, category = ? WHERE book_id = ?");
                if ($stmt->execute([$title, $author, $category, $book_id])) {
                    $_SESSION['success'] = "Book updated successfully!";
                } else {
                    $_SESSION['error'] = "Failed to update book";
                }
            } catch (PDOException $e) {
                $_SESSION['error'] = "Database error: " . $e->getMessage();
            }
            header("Location: admin_books.php");
            exit();
        }
    }
    
    // Handle delete
    if (isset($_POST['delete_book'])) {
        $book_id = $_POST['book_id'];
        
        // Check if book is borrowed
        $check_stmt = $pdo->prepare("SELECT * FROM borrowed_books WHERE book_id = ? AND status = 'borrowed'");
        $check_stmt->execute([$book_id]);
        
        if ($check_stmt->rowCount() > 0) {
            $_SESSION['error'] = "Cannot delete book that is currently borrowed";
        } else {
            $stmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
            if ($stmt->execute([$book_id])) {
                $_SESSION['success'] = "Book deleted successfully!";
            }
        }
        header("Location: admin_books.php");
        exit();
    }
}

// Get all books
$stmt = $pdo->query("SELECT * FROM books ORDER BY book_id DESC");
$books = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RP Karongi Library - Admin Books</title>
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
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown">
                            Admin
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item active" href="admin_books.php">Manage Books</a></li>
                            <li><a class="dropdown-item" href="admin_borrowed.php">Borrowed Books</a></li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout (<?php echo $_SESSION['username']; ?>)</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Admin - Book Management</h3>
            <a href="books.php" class="btn btn-outline-primary">Back to Books</a>
        </div>

        <!-- Add Book Form -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Add New Book</h5>
            </div>
            <div class="card-body">
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-4">
                            <input type="text" name="title" class="form-control" placeholder="Book Title" required>
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="author" class="form-control" placeholder="Author" required>
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="category" class="form-control" placeholder="Category">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" name="add_book" class="btn btn-success w-100">Add Book</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Books Table -->
        <div class="card">
            <div class="card-header">
                <h5>All Books (<?php echo count($books); ?>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($books as $book): ?>
                                <tr>
                                    <td><?php echo $book['book_id']; ?></td>
                                    <td><?php echo htmlspecialchars($book['title']); ?></td>
                                    <td><?php echo htmlspecialchars($book['author']); ?></td>
                                    <td><?php echo htmlspecialchars($book['category']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $book['availability_status'] == 'available' ? 'bg-success' : 'bg-warning'; ?>">
                                            <?php echo $book['availability_status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm" role="group">
                                            <!-- Update Button -->
                                            <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#updateModal<?php echo $book['book_id']; ?>">
                                                Update
                                            </button>
                                            <!-- Delete Button -->
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="book_id" value="<?php echo $book['book_id']; ?>">
                                                <button type="submit" name="delete_book" class="btn btn-danger" 
                                                        onclick="return confirm('Are you sure you want to delete this book?')">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>

                                        <!-- Update Modal -->
                                        <div class="modal fade" id="updateModal<?php echo $book['book_id']; ?>" tabindex="-1" aria-labelledby="updateModalLabel<?php echo $book['book_id']; ?>" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title" id="updateModalLabel<?php echo $book['book_id']; ?>">Update Book: <?php echo htmlspecialchars($book['title']); ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form method="POST" action="">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="book_id" value="<?php echo $book['book_id']; ?>">
                                                            <div class="mb-3">
                                                                <label for="title<?php echo $book['book_id']; ?>" class="form-label">Book Title</label>
                                                                <input type="text" class="form-control" id="title<?php echo $book['book_id']; ?>" name="title" value="<?php echo htmlspecialchars($book['title']); ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label for="author<?php echo $book['book_id']; ?>" class="form-label">Author</label>
                                                                <input type="text" class="form-control" id="author<?php echo $book['book_id']; ?>" name="author" value="<?php echo htmlspecialchars($book['author']); ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label for="category<?php echo $book['book_id']; ?>" class="form-label">Category</label>
                                                                <input type="text" class="form-control" id="category<?php echo $book['book_id']; ?>" name="category" value="<?php echo htmlspecialchars($book['category']); ?>">
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" name="update_book" class="btn btn-primary">Update Book</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3 mt-5">
        <p>&copy; 2025 RP Karongi Library. All rights reserved.</p>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Debug Script -->
    <script>
        // Check if modals are working
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Page loaded - modals should work now');
            
            // Test if Bootstrap is loaded
            if (typeof bootstrap !== 'undefined') {
                console.log('Bootstrap loaded successfully');
            } else {
                console.log('Bootstrap not loaded');
            }
        });
    </script>
</body>
</html>