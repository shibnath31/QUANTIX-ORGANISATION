<?php
// ============================================================
// FILE: view.php - Student Reviews & Feedback
// ============================================================
require_once 'config.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$fullname = $_SESSION['fullname'];

// Fetch student details
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle review submission
$review_msg = '';
$review_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_review'])) {
    $rating = intval($_POST['rating']);
    $review_text = trim($_POST['review_text']);
    $project_title = trim($_POST['project_title']);
    
    if (empty($review_text)) {
        $review_error = "❌ Please write your review.";
    } elseif (strlen($review_text) < 10) {
        $review_error = "❌ Review must be at least 10 characters long.";
    } elseif ($rating < 1 || $rating > 5) {
        $review_error = "❌ Please select a valid rating.";
    } else {
        // Check if student already has a review
        $check_review = $conn->prepare("SELECT id FROM reviews WHERE student_id = ?");
        $check_review->bind_param("i", $student_id);
        $check_review->execute();
        $check_review->store_result();
        
        if ($check_review->num_rows > 0) {
            // Update existing review
            $update = $conn->prepare("UPDATE reviews SET rating = ?, review_text = ?, project_title = ?, updated_at = CURRENT_TIMESTAMP WHERE student_id = ?");
            $update->bind_param("issi", $rating, $review_text, $project_title, $student_id);
            
            if ($update->execute()) {
                $review_msg = "✅ Your review has been updated successfully!";
            } else {
                $review_error = "❌ Failed to update review. Please try again.";
            }
            $update->close();
        } else {
            // Insert new review
            $insert = $conn->prepare("INSERT INTO reviews (student_id, fullname, email, project_title, rating, review_text) VALUES (?, ?, ?, ?, ?, ?)");
            $insert->bind_param("isssis", $student_id, $fullname, $student['email'], $project_title, $rating, $review_text);
            
            if ($insert->execute()) {
                $review_msg = "✅ Thank you! Your review has been submitted successfully!";
            } else {
                $review_error = "❌ Failed to submit review. Please try again.";
            }
            $insert->close();
        }
        $check_review->close();
    }
}

// Fetch student's existing review
$existing_review = null;
$stmt = $conn->prepare("SELECT * FROM reviews WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $existing_review = $result->fetch_assoc();
}
$stmt->close();

// Fetch all student reviews for display
$all_reviews = $conn->query("SELECT * FROM reviews ORDER BY created_at DESC LIMIT 20");
$avg_rating = $conn->query("SELECT AVG(rating) as avg_rating, COUNT(*) as total_reviews FROM reviews")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Reviews - Quantix Organisation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #0a1628; min-height: 100vh; }
        .navbar { background: #122240; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #2a4a7a; flex-wrap: wrap; }
        .brand { color: #4fc3f7; font-size: 20px; font-weight: 700; letter-spacing: 2px; }
        .brand span { color: #90caf9; font-weight: 300; }
        .nav-links { display: flex; gap: 16px; align-items: center; flex-wrap: wrap; }
        .nav-links a { color: #90caf9; text-decoration: none; padding: 6px 14px; border-radius: 6px; transition: 0.3s; font-size: 14px; }
        .nav-links a:hover { background: #2a4a7a; color: #fff; }
        .nav-links a.active { background: #0288d1; color: #fff; }
        .user-info { color: #b0d4f0; display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
        .user-info .name { color: #fff; font-weight: 600; }
        .btn-logout { background: #c62828; color: #fff; padding: 8px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: 0.3s; text-decoration: none; display: inline-block; }
        .btn-logout:hover { background: #b71c1c; transform: scale(1.05); }
        .container { max-width: 1000px; margin: 30px auto; padding: 0 20px; }
        .card { background: #1a2a4a; border-radius: 12px; padding: 24px; border: 1px solid #2a4a7a; margin-bottom: 24px; }
        .card h2 { color: #4fc3f7; margin-bottom: 16px; font-size: 22px; border-bottom: 1px solid #2a4a7a; padding-bottom: 10px; }
        .card p { color: #c8e0f8; margin: 8px 0; font-size: 15px; }
        .card .label { color: #90caf9; font-weight: 500; }
        .status-badge { display: inline-block; padding: 4px 14px; border-radius: 20px; font-weight: 600; font-size: 13px; }
        .status-paid { background: #1b5e20; color: #a5d6a7; }
        .status-pending { background: #b71c1c; color: #ffcdd2; }
        
        /* Review Form Styles */
        .review-form .form-group { margin-bottom: 16px; }
        .review-form label { display: block; color: #b0d4f0; margin-bottom: 5px; font-weight: 500; }
        .review-form input, .review-form textarea, .review-form select {
            width: 100%;
            padding: 12px;
            border: 1px solid #2a4a7a;
            border-radius: 8px;
            background: #0d1b33;
            color: #e0f0ff;
            font-size: 15px;
            transition: 0.3s;
        }
        .review-form textarea { min-height: 120px; resize: vertical; }
        .review-form input:focus, .review-form textarea:focus, .review-form select:focus {
            outline: none;
            border-color: #4fc3f7;
            box-shadow: 0 0 0 3px rgba(79,195,247,0.2);
        }
        .review-form select option { background: #0d1b33; color: #e0f0ff; }
        .btn-submit { background: linear-gradient(135deg, #0288d1, #00bcd4); color: #fff; padding: 14px 30px; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.3s; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,188,212,0.4); }
        .payment-msg { padding: 12px; border-radius: 8px; margin-bottom: 16px; font-weight: 500; }
        .payment-msg.success { background: #1b5e20; color: #c8e6c9; }
        .payment-msg.error { background: #b71c1c; color: #ffcdd2; }
        
        /* Star Rating */
        .star-rating { display: flex; flex-direction: row-reverse; gap: 8px; justify-content: flex-end; }
        .star-rating input { display: none; }
        .star-rating label {
            font-size: 32px;
            color: #455a7a;
            cursor: pointer;
            transition: 0.2s;
        }
        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #ffc107;
        }
        
        /* Reviews Display */
        .review-item { background: #0d1b33; border-radius: 10px; padding: 16px; margin-bottom: 12px; border-left: 3px solid #4fc3f7; }
        .review-item .review-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 6px; }
        .review-item .reviewer-name { color: #4fc3f7; font-weight: 600; font-size: 16px; }
        .review-item .review-stars { color: #ffc107; font-size: 18px; letter-spacing: 2px; }
        .review-item .review-date { color: #78909c; font-size: 12px; }
        .review-item .review-project { color: #90caf9; font-size: 13px; }
        .review-item .review-text { color: #c8e0f8; margin-top: 6px; line-height: 1.6; }
        .review-item .review-text .quote { color: #4fc3f7; opacity: 0.5; font-size: 20px; }
        .no-reviews { color: #78909c; text-align: center; padding: 30px; }
        
        /* Stats */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 16px; }
        .stat-box { background: #0d1b33; padding: 16px; border-radius: 10px; text-align: center; }
        .stat-box .stat-number { font-size: 28px; color: #4fc3f7; font-weight: 700; }
        .stat-box .stat-label { color: #90caf9; font-size: 13px; margin-top: 4px; }
        
        @media (max-width: 600px) {
            .navbar { padding: 12px 16px; }
            .nav-links { width: 100%; justify-content: center; margin-top: 8px; }
            .user-info { width: 100%; justify-content: center; }
            .star-rating label { font-size: 28px; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="brand">⚡ QUANTIX <span>Organisation</span></div>

        <div class="nav-links">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="learning.php">📚 Learning</a>
            <a href="view.php" class="active">⭐ Reviews</a>
        </div>
        <div class="user-info">
            <span class="name">👋 <?= htmlspecialchars($fullname) ?></span>
            <span class="status-badge <?= ($student['payment_status'] == 'paid') ? 'status-paid' : 'status-pending' ?>">
                <?= ucfirst($student['payment_status']) ?>
            </span>
            <a href="logout.php" class="btn-logout">🚪 Logout</a>
        </div>
    </nav>

    <div class="container">
        <!-- Review Form -->
        <div class="card">
            <h2>✍️ Write a Review</h2>
            <p style="color: #90caf9; margin-bottom: 16px; font-size: 14px;">
                Share your experience with Quantix Organisation. Your feedback helps us improve!
            </p>
            
            <?php if ($review_msg): ?>
                <div class="payment-msg success"><?= $review_msg ?></div>
            <?php endif; ?>
            <?php if ($review_error): ?>
                <div class="payment-msg error"><?= $review_error ?></div>
            <?php endif; ?>
            
            <form method="POST" class="review-form">
                <div class="form-group">
                    <label>Project Title</label>
                    <input type="text" name="project_title" placeholder="e.g., AI-Based Attendance System" 
                           value="<?= htmlspecialchars($existing_review['project_title'] ?? $student['project_title'] ?? '') ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Rating</label>
                    <div class="star-rating">
                        <input type="radio" id="star5" name="rating" value="5" <?= ($existing_review['rating'] ?? 0) == 5 ? 'checked' : '' ?>>
                        <label for="star5">★</label>
                        <input type="radio" id="star4" name="rating" value="4" <?= ($existing_review['rating'] ?? 0) == 4 ? 'checked' : '' ?>>
                        <label for="star4">★</label>
                        <input type="radio" id="star3" name="rating" value="3" <?= ($existing_review['rating'] ?? 0) == 3 ? 'checked' : '' ?>>
                        <label for="star3">★</label>
                        <input type="radio" id="star2" name="rating" value="2" <?= ($existing_review['rating'] ?? 0) == 2 ? 'checked' : '' ?>>
                        <label for="star2">★</label>
                        <input type="radio" id="star1" name="rating" value="1" <?= ($existing_review['rating'] ?? 0) == 1 ? 'checked' : '' ?>>
                        <label for="star1">★</label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Your Review</label>
                    <textarea name="review_text" placeholder="Write your detailed review about the project and experience..." required><?= htmlspecialchars($existing_review['review_text'] ?? '') ?></textarea>
                </div>
                
                <button type="submit" name="submit_review" class="btn-submit">
                    <?= $existing_review ? '🔄 Update Review' : '⭐ Submit Review' ?>
                </button>
            </form>
        </div>

        <!-- Reviews Display -->
        <div class="card">
            <h2>📢 Student Reviews</h2>
            
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-number"><?= number_format($avg_rating['avg_rating'] ?? 0, 1) ?></div>
                    <div class="stat-label">⭐ Average Rating</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= $avg_rating['total_reviews'] ?? 0 ?></div>
                    <div class="stat-label">📝 Total Reviews</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?= $student['payment_status'] == 'paid' ? '✅' : '⏳' ?></div>
                    <div class="stat-label"><?= $student['payment_status'] == 'paid' ? 'Payment Done' : 'Payment Pending' ?></div>
                </div>
            </div>
            
            <?php if ($all_reviews && $all_reviews->num_rows > 0): ?>
                <?php while ($review = $all_reviews->fetch_assoc()): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <span class="reviewer-name"><?= htmlspecialchars($review['fullname']) ?></span>
                            <span class="review-stars">
                                <?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?>
                            </span>
                        </div>
                        <div class="review-project">📌 <?= htmlspecialchars($review['project_title']) ?></div>
                        <div class="review-text">
                            <span class="quote">"</span>
                            <?= nl2br(htmlspecialchars($review['review_text'])) ?>
                            <span class="quote">"</span>
                        </div>
                        <div class="review-date">📅 <?= date('d M Y, h:i A', strtotime($review['created_at'])) ?></div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-reviews">
                    <p style="font-size: 40px; margin-bottom: 10px;">📭</p>
                    <p>No reviews yet. Be the first to share your experience!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>