<?php
// ============================================================
// FILE: index.php - Landing Page with Branding
// ============================================================
require_once 'config.php';

// If already logged in, go to dashboard
if (isset($_SESSION['student_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quantix Organisation - Final Year Projects</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #0a1628; min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 20px; }
        .hero { text-align: center; max-width: 800px; }
        .logo { font-size: 48px; color: #4fc3f7; font-weight: 800; letter-spacing: 4px; margin-bottom: 4px; }
        .logo span { color: #90caf9; font-weight: 300; }
        .tagline { color: #4fc3f7; font-size: 18px; letter-spacing: 6px; margin-bottom: 20px; }
        .sub { color: #90caf9; font-size: 14px; margin-bottom: 30px; border-top: 1px solid #2a4a7a; padding-top: 20px; }
        .card { background: #1a2a4a; padding: 40px; border-radius: 16px; border: 1px solid #2a4a7a; margin: 20px 0; }
        .features { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; text-align: left; margin: 20px 0; }
        .feature-item { background: #0d1b33; padding: 16px; border-radius: 10px; border-left: 3px solid #4fc3f7; }
        .feature-item h4 { color: #4fc3f7; margin-bottom: 4px; }
        .feature-item p { color: #b0d4f0; font-size: 13px; }
        .btn-group { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; margin-top: 20px; }
        .btn { padding: 14px 40px; border-radius: 8px; font-weight: 700; font-size: 16px; text-decoration: none; transition: 0.3s; display: inline-block; }
        .btn-primary { background: linear-gradient(135deg, #0288d1, #00bcd4); color: #fff; }
        .btn-primary:hover { transform: translateY(-3px); box-shadow: 0 6px 24px rgba(0,188,212,0.4); }
        .btn-outline { background: transparent; color: #4fc3f7; border: 2px solid #4fc3f7; }
        .btn-outline:hover { background: #4fc3f7; color: #0a1628; }
        .footer { color: #455a7a; font-size: 12px; margin-top: 30px; letter-spacing: 1px; }
        .contact { color: #90caf9; font-size: 14px; margin-top: 10px; }
        @media (max-width: 600px) { .features { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="hero">
        <div class="logo">⚡ QUANTIX <span>Organisation</span></div>
        <div class="tagline">INTEGRATION. PRECISION. REVOLUTION.</div>
        
        <div class="card">
            <h2 style="color: #fff; font-size: 28px; margin-bottom: 8px;">Final Year Graduation Projects</h2>
            <p style="color: #90caf9; margin-bottom: 16px;">Bridging theory and practice — hands-on experience for academic & professional success.</p>
            
            <div class="features">
                <div class="feature-item"><h4>🤖 PHP Development Using AI</h4><p>Build intelligent applications with AI integration.</p></div>
                <div class="feature-item"><h4>🌐 Real-World Projects</h4><p>Work on industry-grade projects with practical impact.</p></div>
                <div class="feature-item"><h4>📊 Research Papers Using ML/AI</h4><p>In-depth research with machine learning & AI.</p></div>
                <div class="feature-item"><h4>📘 Hands-On Learning</h4><p>Learn by doing with expert guidance.</p></div>
            </div>
            
            <div class="btn-group">
                <a href="register.php" class="btn btn-primary">🚀 Get Started</a>
                <a href="login.php" class="btn btn-outline">🔐 Login</a>
            </div>
        </div>
        
        <div class="contact">📞 8101062528 &nbsp;|&nbsp; 🌐 quantix.github</div>
        <div class="footer">© 2026 Quantix Organisation — All Rights Reserved</div>
    </div>
</body>
</html>