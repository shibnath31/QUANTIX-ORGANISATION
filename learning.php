<?php
// ============================================================
// FILE: learning.php - Project Learning Resources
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Resources - Quantix Organisation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #0a1628; min-height: 100vh; }
        
        /* Navbar Styles */
        .navbar { 
            background: #122240; 
            padding: 16px 40px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 1px solid #2a4a7a; 
            flex-wrap: wrap; 
            gap: 12px;
        }
        .brand { 
            color: #4fc3f7; 
            font-size: 20px; 
            font-weight: 700; 
            letter-spacing: 2px; 
        }
        .brand span { 
            color: #90caf9; 
            font-weight: 300; 
        }
        
        /* Navigation Links */
        .nav-links { 
            display: flex; 
            gap: 8px; 
            align-items: center; 
            flex-wrap: wrap; 
        }
        .nav-links a { 
            color: #90caf9; 
            text-decoration: none; 
            padding: 8px 18px; 
            border-radius: 6px; 
            transition: 0.3s; 
            font-size: 14px;
            font-weight: 500;
        }
        .nav-links a:hover { 
            background: #2a4a7a; 
            color: #fff; 
        }
        .nav-links a.active { 
            background: #0288d1; 
            color: #fff; 
        }
        
        .user-info { 
            color: #b0d4f0; 
            display: flex; 
            align-items: center; 
            gap: 16px; 
            flex-wrap: wrap; 
        }
        .user-info .name { 
            color: #fff; 
            font-weight: 600; 
        }
        .btn-logout { 
            background: #c62828; 
            color: #fff; 
            padding: 8px 20px; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            font-weight: 600; 
            transition: 0.3s; 
            text-decoration: none; 
            display: inline-block; 
        }
        .btn-logout:hover { 
            background: #b71c1c; 
            transform: scale(1.05); 
        }
        
        .status-badge { 
            display: inline-block; 
            padding: 4px 14px; 
            border-radius: 20px; 
            font-weight: 600; 
            font-size: 13px; 
        }
        .status-paid { 
            background: #1b5e20; 
            color: #a5d6a7; 
        }
        .status-pending { 
            background: #b71c1c; 
            color: #ffcdd2; 
        }
        
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        
        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, #1a2a4a, #0d1b33);
            border-radius: 16px;
            padding: 40px;
            margin-bottom: 30px;
            border: 1px solid #2a4a7a;
            text-align: center;
        }
        .hero-section h1 {
            color: #4fc3f7;
            font-size: 32px;
            margin-bottom: 10px;
        }
        .hero-section p {
            color: #90caf9;
            font-size: 16px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Learning Cards Grid */
        .learning-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
            margin-bottom: 30px;
        }
        
        .learning-card {
            background: #1a2a4a;
            border-radius: 12px;
            padding: 24px;
            border: 1px solid #2a4a7a;
            transition: 0.3s;
        }
        .learning-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.4);
            border-color: #4fc3f7;
        }
        .learning-card .card-icon {
            font-size: 40px;
            margin-bottom: 12px;
        }
        .learning-card h3 {
            color: #4fc3f7;
            font-size: 20px;
            margin-bottom: 8px;
        }
        .learning-card p {
            color: #90caf9;
            font-size: 14px;
            margin-bottom: 16px;
            line-height: 1.6;
        }
        .learning-card .resource-list {
            list-style: none;
            padding: 0;
        }
        .learning-card .resource-list li {
            margin-bottom: 8px;
        }
        .learning-card .resource-list a {
            color: #c8e0f8;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 6px;
            background: #0d1b33;
            transition: 0.3s;
            font-size: 14px;
        }
        .learning-card .resource-list a:hover {
            background: #2a4a7a;
            color: #4fc3f7;
            padding-left: 16px;
        }
        .learning-card .resource-list a .link-icon {
            font-size: 18px;
        }
        .learning-card .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-left: 8px;
        }
        .badge-python { background: #3776AB; color: #fff; }
        .badge-ml { background: #FF6F00; color: #fff; }
        .badge-ai { background: #7B1FA2; color: #fff; }
        .badge-colab { background: #F9AB00; color: #000; }
        .badge-overview { background: #00838F; color: #fff; }
        
        .lock-icon {
            color: #ff9800;
            font-size: 16px;
        }
        
        /* Payment Required Message */
        .payment-required {
            background: #1a2a4a;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            border: 2px dashed #ff9800;
        }
        .payment-required h3 {
            color: #ff9800;
            margin-bottom: 10px;
        }
        .payment-required p {
            color: #90caf9;
            margin-bottom: 16px;
        }
        .btn-pay-now {
            background: linear-gradient(135deg, #f57c00, #ff9800);
            color: #fff;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-pay-now:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255,152,0,0.4);
        }
        
        @media (max-width: 600px) {
            .navbar { 
                padding: 12px 16px; 
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            .brand { text-align: center; }
            .nav-links { 
                justify-content: center; 
                width: 100%;
            }
            .nav-links a { 
                padding: 6px 12px; 
                font-size: 13px;
            }
            .user-info { 
                justify-content: center; 
                width: 100%;
                gap: 10px;
            }
            .hero-section h1 { font-size: 24px; }
            .learning-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="brand">⚡ QUANTIX <span>Organisation</span></div>
        
        <!-- Navigation Links -->
        <div class="nav-links">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="learning.php" class="active">📚 Learning</a>
            <a href="view.php">⭐ Reviews</a>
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
        <!-- Hero Section -->
        <div class="hero-section">
            <h1>📚 Project Learning Resources</h1>
            <p>Access curated learning materials for Python, Machine Learning, AI, and more to accelerate your project development.</p>
        </div>

        

        <!-- Learning Resources Grid -->
        <div class="learning-grid">
            
            <!-- Python Card -->
            <div class="learning-card">
                <div class="card-icon">🐍</div>
                <h3>Python Programming</h3>
                <p>Master Python programming for data science, automation, and web development.</p>
                <ul class="resource-list">
                    <li>
                        <a href="https://www.python.org/doc/" target="_blank">
                            <span class="link-icon">📖</span> Official Python Documentation
                            <span class="badge badge-python">Official</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://realpython.com/" target="_blank">
                            <span class="link-icon">📘</span> Real Python Tutorials
                            <span class="badge badge-python">Tutorial</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.w3schools.com/python/" target="_blank">
                            <span class="link-icon">🌐</span> W3Schools Python
                            <span class="badge badge-python">Beginner</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.learnpython.org/" target="_blank">
                            <span class="link-icon">🎯</span> Learn Python Interactive
                            <span class="badge badge-python">Interactive</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://github.com/quantix-org/python-projects" target="_blank">
                            <span class="link-icon">📂</span> Python Project Examples
                            <span class="badge badge-python">Projects</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Machine Learning Card -->
            <div class="learning-card">
                <div class="card-icon">🤖</div>
                <h3>Machine Learning</h3>
                <p>Learn ML algorithms, model building, and real-world applications.</p>
                <ul class="resource-list">
                    <li>
                        <a href="https://scikit-learn.org/stable/" target="_blank">
                            <span class="link-icon">📊</span> Scikit-Learn Library
                            <span class="badge badge-ml">Library</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.tensorflow.org/learn" target="_blank">
                            <span class="link-icon">🧠</span> TensorFlow Learning
                            <span class="badge badge-ml">Deep Learning</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.kaggle.com/learn" target="_blank">
                            <span class="link-icon">🏆</span> Kaggle Learn ML
                            <span class="badge badge-ml">Practice</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://developers.google.com/machine-learning/crash-course" target="_blank">
                            <span class="link-icon">📚</span> Google ML Crash Course
                            <span class="badge badge-ml">Crash Course</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://github.com/quantix-org/ml-projects" target="_blank">
                            <span class="link-icon">📂</span> ML Project Examples
                            <span class="badge badge-ml">Projects</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Artificial Intelligence Card -->
            <div class="learning-card">
                <div class="card-icon">🧠</div>
                <h3>Artificial Intelligence</h3>
                <p>Explore AI concepts, neural networks, and advanced AI applications.</p>
                <ul class="resource-list">
                    <li>
                        <a href="https://www.deeplearning.ai/" target="_blank">
                            <span class="link-icon">🎓</span> DeepLearning.AI Courses
                            <span class="badge badge-ai">Courses</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://ai.google/education/" target="_blank">
                            <span class="link-icon">🔬</span> Google AI Education
                            <span class="badge badge-ai">Education</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://openai.com/research/" target="_blank">
                            <span class="link-icon">📝</span> OpenAI Research
                            <span class="badge badge-ai">Research</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.coursera.org/browse/artificial-intelligence" target="_blank">
                            <span class="link-icon">🎯</span> Coursera AI Courses
                            <span class="badge badge-ai">Certification</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://github.com/quantix-org/ai-projects" target="_blank">
                            <span class="link-icon">📂</span> AI Project Examples
                            <span class="badge badge-ai">Projects</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Overview / General Resources Card -->
            <div class="learning-card">
                <div class="card-icon">📖</div>
                <h3>Overview & Resources</h3>
                <p>General learning resources, articles, and best practices for project development.</p>
                <ul class="resource-list">
                    <li>
                        <a href="https://github.com/quantix-org/learning-resources" target="_blank">
                            <span class="link-icon">📂</span> Complete Resource Hub
                            <span class="badge badge-overview">Hub</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.kaggle.com/datasets" target="_blank">
                            <span class="link-icon">📊</span> Kaggle Datasets
                            <span class="badge badge-overview">Datasets</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://paperswithcode.com/" target="_blank">
                            <span class="link-icon">📄</span> Papers with Code
                            <span class="badge badge-overview">Research</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.analyticsvidhya.com/" target="_blank">
                            <span class="link-icon">📝</span> Analytics Vidhya
                            <span class="badge badge-overview">Articles</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://github.com/quantix-org/project-templates" target="_blank">
                            <span class="link-icon">📁</span> Project Templates
                            <span class="badge badge-overview">Templates</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Google Colab Card -->
            <div class="learning-card">
                <div class="card-icon">☁️</div>
                <h3>Google Colab</h3>
                <p>Access free GPU/TPU resources and run your ML/AI projects in the cloud.</p>
                <ul class="resource-list">
                    <li>
                        <a href="https://colab.research.google.com/" target="_blank">
                            <span class="link-icon">🚀</span> Google Colab Home
                            <span class="badge badge-colab">Launch</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://github.com/quantix-org/colab-notebooks" target="_blank">
                            <span class="link-icon">📓</span> Colab Notebooks Repository
                            <span class="badge badge-colab">Notebooks</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.tensorflow.org/tutorials" target="_blank">
                            <span class="link-icon">🧠</span> TensorFlow Colab Tutorials
                            <span class="badge badge-colab">Tutorials</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://pytorch.org/tutorials/" target="_blank">
                            <span class="link-icon">🔥</span> PyTorch Colab Tutorials
                            <span class="badge badge-colab">Tutorials</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://github.com/fastai/fastbook" target="_blank">
                            <span class="link-icon">📘</span> FastAI Colab Notebooks
                            <span class="badge badge-colab">AI</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Additional Resources Card -->
            <div class="learning-card">
                <div class="card-icon">🎓</div>
                <h3>Additional Learning</h3>
                <p>Extra resources for advanced learning and skill development.</p>
                <ul class="resource-list">
                    <li>
                        <a href="https://www.coursera.org/" target="_blank">
                            <span class="link-icon">🎓</span> Coursera
                            <span class="badge badge-overview">Courses</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.udemy.com/" target="_blank">
                            <span class="link-icon">📚</span> Udemy
                            <span class="badge badge-overview">Courses</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.edx.org/" target="_blank">
                            <span class="link-icon">🎯</span> edX
                            <span class="badge badge-overview">Certification</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.youtube.com/c/3blue1brown" target="_blank">
                            <span class="link-icon">📹</span> 3Blue1Brown (Math for ML)
                            <span class="badge badge-overview">Video</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://github.com/quantix-org/study-materials" target="_blank">
                            <span class="link-icon">📂</span> Study Materials Repository
                            <span class="badge badge-overview">Resources</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Quick Access Section -->
        <div class="hero-section" style="background: linear-gradient(135deg, #1a2a4a, #0d1b33);">
            <h3 style="color: #4fc3f7; margin-bottom: 16px;">⚡ Quick Access Tools</h3>
            <div style="display: flex; gap: 16px; justify-content: center; flex-wrap: wrap;">
                <a href="https://colab.research.google.com/" target="_blank" style="background: #F9AB00; color: #000; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: 0.3s;">
                    ☁️ Open Google Colab
                </a>
                <a href="https://github.com/" target="_blank" style="background: #24292e; color: #fff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: 0.3s;">
                    🐙 GitHub
                </a>
                <a href="https://www.kaggle.com/" target="_blank" style="background: #20BEFF; color: #fff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: 0.3s;">
                    🏆 Kaggle
                </a>
                <a href="https://stackoverflow.com/" target="_blank" style="background: #F48024; color: #fff; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600; transition: 0.3s;">
                    💬 Stack Overflow
                </a>
            </div>
        </div>

    </div>
</body>
</html>