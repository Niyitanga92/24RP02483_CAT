<?php
// borrow_book.php
session_start();
require_once __DIR__ . '/config/database.php';

// Check if user is logged in as student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_id'])) {
    $book_id = $_POST['book_id'];
    $student_id = $_SESSION['user_id'];
    
    try {
        // Check if book is available
        $check_stmt = $pdo->prepare("SELECT availability_status FROM books WHERE book_id = ?");
        $check_stmt->execute([$book_id]);
        $book = $check_stmt->fetch();
        
        if (!$book) {
            $_SESSION['error'] = "Book not found";
            header("Location: books.php");
            exit();
        }
        
        if ($book['availability_status'] != 'available') {
            $_SESSION['error'] = "Book is not available for borrowing";
            header("Location: books.php");
            exit();
        }
        
        // Check if student already borrowed this book
        $borrow_check = $pdo->prepare("SELECT * FROM borrowed_books WHERE student_id = ? AND book_id = ? AND status = 'borrowed'");
        $borrow_check->execute([$student_id, $book_id]);
        
        if ($borrow_check->rowCount() > 0) {
            $_SESSION['error'] = "You have already borrowed this book";
            header("Location: books.php");
            exit();
        }
        
        // Calculate dates
        $borrow_date = date('Y-m-d');
        $return_date = date('Y-m-d', strtotime('+14 days')); // 2 weeks borrowing period
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Insert into borrowed_books
        $stmt = $pdo->prepare("INSERT INTO borrowed_books (student_id, book_id, borrow_date, return_date) VALUES (?, ?, ?, ?)");
        $stmt->execute([$student_id, $book_id, $borrow_date, $return_date]);
        
        // Update book status
        $update_stmt = $pdo->prepare("UPDATE books SET availability_status = 'borrowed' WHERE book_id = ?");
        $update_stmt->execute([$book_id]);
        
        $pdo->commit();
        
        $_SESSION['success'] = "Book borrowed successfully! Return date: " . $return_date;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error borrowing book: " . $e->getMessage();
    }
}

header("Location: books.php");
exit();
?>