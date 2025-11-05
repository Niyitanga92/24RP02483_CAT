<?php include 'includes/header.php'; ?>

<div class="hero-section text-center">
    <h1 class="display-4">Welcome to RP Karongi Library</h1>
    <p class="lead">Digital Library Management System</p>
    <?php if (!isset($_SESSION['user_id'])): ?>
        <a href="register.php" class="btn btn-light btn-lg mt-3">Get Started</a>
    <?php else: ?>
        <a href="books.php" class="btn btn-light btn-lg mt-3">Browse Books</a>
    <?php endif; ?>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <h5 class="card-title">📚 Book Collection</h5>
                <p class="card-text">Access our vast collection of books across various categories.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <h5 class="card-title">⚡ Easy Borrowing</h5>
                <p class="card-text">Simple and fast book borrowing process for registered students.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 mb-4">
        <div class="card h-100">
            <div class="card-body text-center">
                <h5 class="card-title">📱 Online Access</h5>
                <p class="card-text">Manage your library account anytime, anywhere.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>