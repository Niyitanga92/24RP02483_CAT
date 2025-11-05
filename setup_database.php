<?php
// setup_database.php - Run this once to set up your database
echo "<h3>Setting up Library Database...</h3>";

try {
    $host = 'localhost';
    $username = 'root';
    $password = '';
    
    // Connect without selecting database
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS library_db");
    $pdo->exec("USE library_db");
    
    echo "✅ Database created successfully<br>";
    
    // Create tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            student_id VARCHAR(20) NOT NULL UNIQUE,
            role ENUM('student', 'admin') DEFAULT 'student',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS books (
            book_id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            author VARCHAR(255) NOT NULL,
            category VARCHAR(100),
            availability_status ENUM('available', 'borrowed') DEFAULT 'available',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS borrowed_books (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT,
            book_id INT,
            borrow_date DATE NOT NULL,
            return_date DATE,
            status ENUM('borrowed', 'returned') DEFAULT 'borrowed',
            FOREIGN KEY (student_id) REFERENCES users(id),
            FOREIGN KEY (book_id) REFERENCES books(book_id)
        )
    ");
    
    echo "✅ Tables created successfully<br>";
    
    // Insert admin user with CORRECT password hash for 'admin123'
    $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, email, password, student_id, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute(['admin', 'admin@library.com', $admin_password, 'ADMIN001', 'admin']);
    
    // Insert sample student with password 'student123'
    $student_password = password_hash('student123', PASSWORD_DEFAULT);
    $stmt->execute(['student01', 'student@college.com', $student_password, 'STU2025001', 'student']);
    
    echo "✅ Admin user created: admin@library.com / admin123<br>";
    echo "✅ Student user created: student@college.com / student123<br>";
    
    // Insert sample books
    $pdo->exec("
        INSERT IGNORE INTO books (title, author, category, availability_status) VALUES
        ('Introduction to PHP', 'John Doe', 'Programming', 'available'),
        ('Web Development Basics', 'Jane Smith', 'Web Development', 'available'),
        ('Database Management', 'Mike Johnson', 'Database', 'available'),
        ('Mathematics for Computing', 'Dr. James Wilson', 'Mathematics', 'available'),
        ('Computer Networks', 'Sarah Brown', 'Networking', 'available')
    ");
    
    echo "✅ Sample books added<br>";
    echo "<h4>🎉 Setup completed successfully!</h4>";
    echo "<p>You can now <a href='login.php'>login to the system</a></p>";
    echo "<p><strong>Delete this setup_database.php file for security!</strong></p>";
    
} catch(PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
?>