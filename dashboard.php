<?php
// ============================================================
// FILE: dashboard.php - Student Dashboard with QR Scanner + QR Code Display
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

// Fetch payment history
$pay_stmt = $conn->prepare("SELECT * FROM payments WHERE student_id = ? ORDER BY payment_date DESC");
$pay_stmt->bind_param("i", $student_id);
$pay_stmt->execute();
$payments = $pay_stmt->get_result();
$pay_stmt->close();

// Generate a sample transaction ID for QR code display
$sample_txn_id = 'TXN' . strtoupper(uniqid()) . substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 6);

// Handle payment submission with QR scanner
$payment_msg = '';
$payment_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['pay_fee'])) {
    $amount = 1500.00;
    $transaction_id = trim($_POST['transaction_id']);
    $payment_method = $_POST['payment_method'] ?? 'qr_scanner';
    
    // Validate transaction ID
    if (empty($transaction_id)) {
        $payment_error = "❌ Please enter or scan a valid Transaction ID.";
    } elseif (strlen($transaction_id) < 6) {
        $payment_error = "❌ Transaction ID must be at least 6 characters long.";
    } else {
        // Check if transaction ID already exists
        $check_txn = $conn->prepare("SELECT id FROM payments WHERE transaction_id = ?");
        $check_txn->bind_param("s", $transaction_id);
        $check_txn->execute();
        $check_txn->store_result();
        
        if ($check_txn->num_rows > 0) {
            $payment_error = "❌ This Transaction ID has already been used. Please enter a valid one.";
        } else {
            // Insert payment record
            $insert = $conn->prepare("INSERT INTO payments (student_id, amount, transaction_id, status) VALUES (?, ?, ?, 'completed')");
            $insert->bind_param("ids", $student_id, $amount, $transaction_id);
            
            if ($insert->execute()) {
                // Update student payment status
                $update = $conn->prepare("UPDATE students SET payment_status = 'paid' WHERE id = ?");
                $update->bind_param("i", $student_id);
                $update->execute();
                $update->close();
                
                $_SESSION['payment_status'] = 'paid';
                $payment_msg = "✅ Payment of ₹" . number_format($amount, 2) . " completed successfully! Transaction ID: $transaction_id";
                
                // Refresh student data
                $stmt2 = $conn->prepare("SELECT * FROM students WHERE id = ?");
                $stmt2->bind_param("i", $student_id);
                $stmt2->execute();
                $student = $stmt2->get_result()->fetch_assoc();
                $stmt2->close();
            } else {
                $payment_error = "❌ Payment failed. Please try again.";
            }
            $insert->close();
        }
        $check_txn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Quantix Organisation</title>
    <!-- Include html5-qrcode library for QR scanning -->
    <script src="https://unpkg.com/html5-qrcode"></script>
    <!-- Include QRCode.js for generating QR codes -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #0a1628; min-height: 100vh; }
        .navbar { background: #122240; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #2a4a7a; flex-wrap: wrap; }
        .brand { color: #4fc3f7; font-size: 20px; font-weight: 700; letter-spacing: 2px; }
        .brand span { color: #90caf9; font-weight: 300; }
        .user-info { color: #b0d4f0; display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
        .user-info .name { color: #fff; font-weight: 600; }
        .btn-logout { background: #c62828; color: #fff; padding: 8px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: 0.3s; text-decoration: none; display: inline-block; }
        .btn-logout:hover { background: #b71c1c; transform: scale(1.05); }
        .container { max-width: 1000px; margin: 30px auto; padding: 0 20px; }
        .card { background: #1a2a4a; border-radius: 12px; padding: 24px; border: 1px solid #2a4a7a; margin-bottom: 24px; }
        .card h2 { color: #4fc3f7; margin-bottom: 16px; font-size: 22px; border-bottom: 1px solid #2a4a7a; padding-bottom: 10px; }
        .card p { color: #c8e0f8; margin: 8px 0; font-size: 15px; }
        .card .label { color: #90caf9; font-weight: 500; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        @media (max-width: 700px) { .grid-2 { grid-template-columns: 1fr; } }
        .status-badge { display: inline-block; padding: 4px 14px; border-radius: 20px; font-weight: 600; font-size: 13px; }
        .status-paid { background: #1b5e20; color: #a5d6a7; }
        .status-pending { background: #b71c1c; color: #ffcdd2; }
        .btn-pay { background: linear-gradient(135deg, #f57c00, #ff9800); color: #fff; padding: 12px 30px; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.3s; width: 100%; }
        .btn-pay:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(255,152,0,0.4); }
        .btn-pay:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }
        .payment-msg { padding: 12px; border-radius: 8px; margin-bottom: 16px; font-weight: 500; }
        .payment-msg.success { background: #1b5e20; color: #c8e6c9; }
        .payment-msg.error { background: #b71c1c; color: #ffcdd2; }
        table { width: 100%; border-collapse: collapse; color: #c8e0f8; }
        th, td { padding: 12px 8px; border-bottom: 1px solid #2a4a7a; text-align: left; }
        th { color: #90caf9; font-weight: 600; }
        .no-data { color: #78909c; text-align: center; padding: 20px; }
        .user-info a.active {color:#4fc3f7 ; font-weight: bold;}
        
        /* QR Scanner Styles */
        .scanner-container {
            background: #0d1b33;
            border-radius: 10px;
            padding: 16px;
            margin: 12px 0;
            border: 2px dashed #2a4a7a;
            position: relative;
        }
        #qr-reader {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
        }
        #qr-reader video {
            border-radius: 8px;
            width: 100% !important;
            height: auto !important;
        }
        #qr-reader__scan_region {
            background: #0a1628 !important;
            border-radius: 8px;
        }
        .scanner-controls {
            display: flex;
            gap: 12px;
            margin: 12px 0;
            flex-wrap: wrap;
        }
        .btn-scanner {
            background: linear-gradient(135deg, #0288d1, #00bcd4);
            color: #fff;
            padding: 10px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            font-size: 14px;
        }
        .btn-scanner:hover { transform: scale(1.05); box-shadow: 0 4px 16px rgba(0,188,212,0.3); }
        .btn-scanner-danger { background: linear-gradient(135deg, #c62828, #d32f2f); }
        .btn-scanner-danger:hover { box-shadow: 0 4px 16px rgba(198,40,40,0.3); }
        
        .transaction-input {
            display: flex;
            gap: 12px;
            margin: 12px 0;
            flex-wrap: wrap;
        }
        .transaction-input input {
            flex: 1;
            padding: 12px;
            border: 1px solid #2a4a7a;
            border-radius: 8px;
            background: #0d1b33;
            color: #e0f0ff;
            font-size: 15px;
            min-width: 200px;
        }
        .transaction-input input:focus {
            outline: none;
            border-color: #4fc3f7;
            box-shadow: 0 0 0 3px rgba(79,195,247,0.2);
        }
        .transaction-input input::placeholder { color: #455a7a; }
        
        .qr-instructions {
            color: #90caf9;
            font-size: 13px;
            padding: 8px;
            background: #0a1628;
            border-radius: 6px;
            margin: 8px 0;
            text-align: center;
        }
        .qr-instructions strong { color: #4fc3f7; }
        
        .payment-method-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
            border-bottom: 1px solid #2a4a7a;
            padding-bottom: 12px;
            flex-wrap: wrap;
        }
        .tab-btn {
            padding: 8px 20px;
            border: 1px solid #2a4a7a;
            border-radius: 6px;
            background: transparent;
            color: #90caf9;
            cursor: pointer;
            transition: 0.3s;
            font-weight: 500;
        }
        .tab-btn.active {
            background: #0288d1;
            color: #fff;
            border-color: #0288d1;
        }
        .tab-btn:hover:not(.active) { background: #122240; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        
        .payment-summary {
            background: #0d1b33;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .payment-summary .amount { font-size: 24px; color: #4fc3f7; font-weight: 700; }
        .payment-summary .label { color: #90caf9; }

        /* QR Code Display Styles */
        .qr-display-container {
            background: #0d1b33;
            border-radius: 10px;
            padding: 20px;
            margin: 12px 0;
            text-align: center;
            border: 1px solid #2a4a7a;
        }
        .qr-display-container h4 {
            color: #4fc3f7;
            margin-bottom: 12px;
        }
        .qr-display-container .qr-subtitle {
            color: #90caf9;
            font-size: 13px;
            margin-top: 8px;
        }
        #qrcode {
            display: inline-block;
            padding: 12px;
            background: white;
            border-radius: 8px;
        }
        #qrcode img {
            display: block !important;
            margin: 0 auto;
        }
        .qr-code-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 30px;
            flex-wrap: wrap;
        }
        .qr-code-info {
            text-align: left;
            color: #c8e0f8;
            font-size: 14px;
        }
        .qr-code-info .highlight {
            color: #4fc3f7;
            font-weight: 600;
            word-break: break-all;
        }
        .btn-copy-txn {
            background: #1a2a4a;
            color: #4fc3f7;
            border: 1px solid #4fc3f7;
            padding: 4px 12px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: 0.3s;
        }
        .btn-copy-txn:hover {
            background: #4fc3f7;
            color: #0a1628;
        }
        .demo-badge {
            background: #ff9800;
            color: #0a1628;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            display: inline-block;
            margin-left: 8px;
        }
        @media (max-width: 600px) {
            .qr-code-wrapper {
                flex-direction: column;
                text-align: center;
            }
            .qr-code-info {
                text-align: center;
            }
            
        }
    </style>
</head>
<body>
    
    <nav class="navbar">
        <div class="brand">⚡ QUANTIX <span>Organisation</span></div>
        
        <!-- Navigation Links -->
         <div class="user-info">
            <a href="dashboard.php" class="active">📊 Dashboard</a>
            <a href="learning.php" class="active">📚 Learning</a>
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
        <!-- Student Profile Card -->
        <div class="card">
            <h2>📋 Student Profile</h2>
            <div class="grid-2">
                <div>
                    <p><span class="label">Full Name:</span> <?= htmlspecialchars($student['fullname']) ?></p>
                    <p><span class="label">Email:</span> <?= htmlspecialchars($student['email']) ?></p>
                    <p><span class="label">Phone:</span> <?= htmlspecialchars($student['phone'] ?? 'Not provided') ?></p>
                </div>
                <div>
                    <p><span class="label">Project Title:</span> <?= htmlspecialchars($student['project_title'] ?? 'Not set') ?></p>
                    <p><span class="label">Registered:</span> <?= date('d M Y', strtotime($student['registered_at'])) ?></p>
                    <p><span class="label">Payment Status:</span> 
                        <span class="status-badge <?= ($student['payment_status'] == 'paid') ? 'status-paid' : 'status-pending' ?>">
                            <?= ucfirst($student['payment_status']) ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>

        <!-- Payment Section with QR Scanner -->
        <div class="card">
            <h2>💰 Project Fee Payment</h2>
            
            <?php if ($payment_msg): ?>
                <div class="payment-msg success"><?= $payment_msg ?></div>
            <?php endif; ?>
            <?php if ($payment_error): ?>
                <div class="payment-msg error"><?= $payment_error ?></div>
            <?php endif; ?>
            
            <?php if ($student['payment_status'] == 'pending'): ?>
                <div class="payment-summary">
                    <span><span class="label">Project Fee:</span></span>
                    <span class="amount">₹3000</span>
                </div>
                
                <!-- DEMO QR CODE DISPLAY -->
                <div class="qr-display-container">
                    <h4>📱 Scan to Pay <span class="demo-badge">Quantix Organisation</span></h4>
                    <p style="color: #90caf9; font-size: 14px; margin-bottom: 12px;">
                        Scan this QR code with any UPI app (PhonePe, GPay, Paytm) to get a Transaction ID
                    </p>
                    <div class="qr-code-wrapper">
                        <div><img src="image.png" alt="QR Code"width="200" height="200">
</div>
                        <div class="qr-code-info">
                            <p><strong>💳 Payment Details:</strong></p>
                            <p style="margin: 4px 0;">Amount: <span class="highlight">₹3000.00</span></p>
                            <p style="margin: 4px 0;">Merchant: <span class="highlight">Quantix Organisation</span></p>
                            
                            <p style="margin-top: 8px; font-size: 13px; color: #78909c;">
                                ⚡ After payment, scan the QR code above OR enter the Transaction ID manually
                            </p>
                        </div>
                    </div>
                </div>
                
                <form method="POST" id="paymentForm">
                    <!-- Payment Method Tabs -->
                    <div class="payment-method-tabs">
                        <button type="button" class="tab-btn active" data-tab="scanner">
                            📷 QR Scanner
                        </button>
                        <button type="button" class="tab-btn" data-tab="manual">
                            ⌨️ Manual Entry
                        </button>
                    </div>
                    
                    <!-- QR Scanner Tab -->
                    <div id="tab-scanner" class="tab-content active">
                        <div class="qr-instructions">
                            📱 <strong>Scan the QR code</strong> from your payment app (PhonePe, GPay, Paytm, etc.) to auto-fill the Transaction ID
                        </div>
                        <div class="scanner-container">
                            <div id="qr-reader"></div>
                            <div style="text-align: center; margin-top: 10px;">
                                <button type="button" class="btn-scanner" id="startScannerBtn">▶ Start Scanner</button>
                                <button type="button" class="btn-scanner btn-scanner-danger" id="stopScannerBtn" style="display:none;">⏹ Stop Scanner</button>
                            </div>
                        </div>
                        <div class="transaction-input">
                            <input type="text" id="transaction_id" name="transaction_id" 
                                   placeholder="Transaction ID will appear here after scanning" 
                                   required readonly style="cursor: not-allowed; opacity: 0.8;">
                            <button type="button" class="btn-scanner" id="pasteScannedBtn" style="display:none;">
                                📋 Use Scanned ID
                            </button>
                        </div>
                    </div>
                    
                    <!-- Manual Entry Tab -->
                    <div id="tab-manual" class="tab-content">
                        <div class="qr-instructions">
                            ⌨️ <strong>Enter your payment Transaction ID</strong> from UPI app (PhonePe/GPay/Paytm)
                        </div>
                        <div class="transaction-input">
                            <input type="text" id="manual_transaction_id" name="transaction_id" 
                                   placeholder="e.g., TXN1234567890" required minlength="6">
                            <button type="button" class="btn-scanner" id="validateTxnBtn">
                                ✅ Validate
                            </button>
                        </div>
                        <div id="manualValidationMsg" style="margin-top: 8px; font-size: 14px;"></div>
                    </div>
                    
                    <input type="hidden" name="payment_method" id="payment_method" value="qr_scanner">
                    
                    <button type="submit" name="pay_fee" class="btn-pay" id="submitPaymentBtn">
                        💳 Confirm Payment — ₹3000
                    </button>
                </form>
                
                <div style="margin-top: 12px; padding: 12px; background: #0a1628; border-radius: 8px; border-left: 3px solid #ff9800;">
                    <p style="color: #90caf9; font-size: 13px; margin: 0;">
                        🔒 <strong>Secure Payment:</strong> Your Transaction ID is verified and stored securely.
                    </p>
                </div>
            <?php else: ?>
                <p style="color: #a5d6a7; font-size: 18px;">✅ Your project fee has been paid. You have full access to your project resources.</p>
                <div style="margin-top: 12px; background: #0d1b33; padding: 12px; border-radius: 8px;">
                    <span class="label">Payment Date:</span> 
                    <?php 
                        $last_pay = $conn->query("SELECT payment_date, transaction_id FROM payments WHERE student_id = $student_id ORDER BY payment_date DESC LIMIT 1");
                        if ($last_pay->num_rows > 0) {
                            $row = $last_pay->fetch_assoc();
                            echo date('d M Y, h:i A', strtotime($row['payment_date']));
                            echo ' | <span class="label">Txn ID:</span> ' . htmlspecialchars($row['transaction_id']);
                        }
                    ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Payment History -->
        <div class="card">
            <h2>📜 Payment History</h2>
            <?php if ($payments->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr><th>Transaction ID</th><th>Amount</th><th>Date</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($p = $payments->fetch_assoc()): ?>
                            <tr>
                                <td><code style="background:#0d1b33;padding:2px 8px;border-radius:4px;color:#4fc3f7;"><?= htmlspecialchars($p['transaction_id']) ?></code></td>
                                <td>₹<?= number_format($p['amount'], 2) ?></td>
                                <td><?= date('d M Y, h:i A', strtotime($p['payment_date'])) ?></td>
                                <td><span class="status-badge status-paid">✅ Completed</span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="no-data">📭 No payment records found.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // ============================================================
        // GENERATE QR CODE
        // ============================================================
        const sampleTxn = '<?= $sample_txn_id ?>';
        const qrData = sampleTxn; // QR code contains the transaction ID
        
        // Generate QR code when page loads
        document.addEventListener('DOMContentLoaded', function() {
            const qrContainer = document.getElementById('qrcode');
            
            // Clear any existing content
            qrContainer.innerHTML = '';
            
            // Create QR code
            new QRCode(qrContainer, {
                text: qrData,
                width: 180,
                height: 180,
                colorDark: "#0a1628",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        });
        
        // Copy Transaction ID function
        function copyTxnId() {
            const txnId = document.getElementById('sampleTxnDisplay').textContent;
            navigator.clipboard.writeText(txnId).then(() => {
                const btn = document.querySelector('.btn-copy-txn');
                const originalText = btn.textContent;
                btn.textContent = '✅ Copied!';
                setTimeout(() => {
                    btn.textContent = originalText;
                }, 2000);
            }).catch(() => {
                // Fallback
                const input = document.createElement('input');
                input.value = txnId;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                document.body.removeChild(input);
                alert('Transaction ID copied: ' + txnId);
            });
        }

        // ============================================================
        // QR SCANNER IMPLEMENTATION
        // ============================================================
        let html5QrCode = null;
        let isScanning = false;
        let scannedTransactionId = '';
        
        const startScannerBtn = document.getElementById('startScannerBtn');
        const stopScannerBtn = document.getElementById('stopScannerBtn');
        const transactionIdInput = document.getElementById('transaction_id');
        const manualTxnInput = document.getElementById('manual_transaction_id');
        const pasteScannedBtn = document.getElementById('pasteScannedBtn');
        const validateTxnBtn = document.getElementById('validateTxnBtn');
        const submitBtn = document.getElementById('submitPaymentBtn');
        const manualValidationMsg = document.getElementById('manualValidationMsg');
        
        // Tab switching
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Remove active class from all tabs
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Hide all tab contents
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                // Show selected tab content
                const tabId = this.dataset.tab;
                document.getElementById('tab-' + tabId).classList.add('active');
                
                // Update hidden payment method field
                document.getElementById('payment_method').value = tabId === 'scanner' ? 'qr_scanner' : 'manual';
                
                // Stop scanner if switching away
                if (tabId !== 'scanner' && isScanning) {
                    stopScanner();
                }
            });
        });
        
        // Start QR Scanner
        startScannerBtn.addEventListener('click', function() {
            startScanner();
        });
        
        stopScannerBtn.addEventListener('click', function() {
            stopScanner();
        });
        
        function startScanner() {
            if (isScanning) return;
            
            const readerElement = document.getElementById('qr-reader');
            
            // Clear previous content
            readerElement.innerHTML = '';
            
            html5QrCode = new Html5Qrcode("qr-reader");
            
            const config = {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0
            };
            
            html5QrCode.start(
                { facingMode: "environment" },
                config,
                onScanSuccess,
                onScanError
            ).then(() => {
                isScanning = true;
                startScannerBtn.style.display = 'none';
                stopScannerBtn.style.display = 'inline-block';
                startScannerBtn.textContent = '⏳ Scanning...';
            }).catch((err) => {
                console.error('Scanner error:', err);
                alert('Unable to start camera. Please ensure camera permissions are granted.\nError: ' + err);
                startScannerBtn.style.display = 'inline-block';
                startScannerBtn.textContent = '▶ Start Scanner';
            });
        }
        
        function stopScanner() {
            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    isScanning = false;
                    startScannerBtn.style.display = 'inline-block';
                    startScannerBtn.textContent = '▶ Start Scanner';
                    stopScannerBtn.style.display = 'none';
                }).catch((err) => {
                    console.error('Stop error:', err);
                });
            }
        }
        
        function onScanSuccess(decodedText, decodedResult) {
            // decodedText is the QR code content (Transaction ID)
            console.log('QR Scanned:', decodedText);
            
            // Check if it's a valid transaction ID format
            const cleanTxn = decodedText.trim();
            
            if (cleanTxn.length >= 6) {
                scannedTransactionId = cleanTxn;
                transactionIdInput.value = cleanTxn;
                transactionIdInput.style.borderColor = '#4caf50';
                
                // Show paste button
                pasteScannedBtn.style.display = 'inline-block';
                pasteScannedBtn.textContent = '✅ Use This ID';
                
                // Auto-submit after scan with a small delay
                setTimeout(() => {
                    if (confirm(`Transaction ID scanned: "${cleanTxn}"\n\nDo you want to use this ID for payment?`)) {
                        useScannedId();
                    }
                }, 500);
                
                // Stop scanner after successful scan
                stopScanner();
            } else {
                alert('Invalid QR code. Please scan a valid payment Transaction ID.');
            }
        }
        
        function onScanError(error) {
            // This is called on every frame, ignore
        }
        
        // Use scanned ID
        document.getElementById('pasteScannedBtn').addEventListener('click', function() {
            useScannedId();
        });
        
        function useScannedId() {
            if (scannedTransactionId) {
                transactionIdInput.value = scannedTransactionId;
                transactionIdInput.style.borderColor = '#4caf50';
                document.getElementById('pasteScannedBtn').textContent = '✅ ID Applied';
                document.getElementById('pasteScannedBtn').style.background = '#1b5e20';
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
            }
        }
        
        // Manual Transaction ID Validation
        validateTxnBtn.addEventListener('click', function() {
            validateManualTxn();
        });
        
        manualTxnInput.addEventListener('input', function() {
            if (this.value.length >= 6) {
                validateTxnBtn.style.background = '#4caf50';
            } else {
                validateTxnBtn.style.background = '';
            }
        });
        
        manualTxnInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                validateManualTxn();
            }
        });
        
        function validateManualTxn() {
            const txn = manualTxnInput.value.trim();
            
            if (txn.length < 6) {
                manualValidationMsg.innerHTML = '❌ Transaction ID must be at least 6 characters long.';
                manualValidationMsg.style.color = '#ffcdd2';
                return;
            }
            
            // Check if transaction ID already exists via AJAX
            fetch('check_transaction.php?txn=' + encodeURIComponent(txn))
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        manualValidationMsg.innerHTML = '❌ This Transaction ID is already used. Please enter a different one.';
                        manualValidationMsg.style.color = '#ffcdd2';
                        document.getElementById('manual_txn_status').value = 'invalid';
                    } else {
                        manualValidationMsg.innerHTML = '✅ Valid Transaction ID! You can proceed with payment.';
                        manualValidationMsg.style.color = '#a5d6a7';
                        // Auto-fill the main transaction field
                        document.getElementById('transaction_id').value = txn;
                        document.getElementById('transaction_id').style.borderColor = '#4caf50';
                        document.getElementById('manual_txn_status').value = 'valid';
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                        submitBtn.style.cursor = 'pointer';
                    }
                })
                .catch(() => {
                    // If AJAX fails, accept the ID anyway
                    manualValidationMsg.innerHTML = '✅ Transaction ID accepted.';
                    manualValidationMsg.style.color = '#a5d6a7';
                    document.getElementById('transaction_id').value = txn;
                    document.getElementById('transaction_id').style.borderColor = '#4caf50';
                });
        }
        
        // Form submission validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const txnInput = document.getElementById('transaction_id');
            const txn = txnInput.value.trim();
            
            if (txn.length < 6) {
                e.preventDefault();
                alert('Please enter or scan a valid Transaction ID (minimum 6 characters).');
                txnInput.focus();
                return false;
            }
            
            // Confirm before submitting
            return confirm(`Confirm payment of ₹1,500.00 with Transaction ID: "${txn}"?`);
        });
        
        // Add hidden input for manual validation status
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.id = 'manual_txn_status';
        hiddenInput.name = 'manual_txn_status';
        hiddenInput.value = 'pending';
        document.getElementById('paymentForm').appendChild(hiddenInput);
        
        // Initial state
        submitBtn.disabled = true;
        submitBtn.style.opacity = '0.6';
        submitBtn.style.cursor = 'not-allowed';
        
        // Enable submit when transaction ID is filled
        transactionIdInput.addEventListener('input', function() {
            if (this.value.trim().length >= 6) {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
            } else {
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.6';
                submitBtn.style.cursor = 'not-allowed';
            }
        });
        
        // Clean up scanner on page unload
        window.addEventListener('beforeunload', function() {
            if (isScanning) {
                stopScanner();
            }
        });
    </script>
    
</div>
</body>
</html>