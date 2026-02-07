<?php
/**
 * Hospital Dashboard - hospital_dashboard.php
 * Smart Hospital Bed & Referral Management System
 * Implements MVC Pattern - Controller logic for hospital management
 */

require_once 'config.php';

// Check if hospital staff is logged in
if (!isset($_SESSION['hospital_id'])) {
    header('Location: hospital_login.php');
    exit();
}

$hospital_id = $_SESSION['hospital_id'];
$conn = getDBConnection();

// Handle ward bed availability update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_ward'])) {
    $ward_id = intval($_POST['ward_id']);
    $available_beds = intval($_POST['available_beds']);
    $total_beds = intval($_POST['total_beds']);
    
    if ($available_beds <= $total_beds) {
        // Fetch current total_beds for the ward before update to correctly adjust hospital's total_beds
        $current_ward_beds_sql = "SELECT total_beds FROM wards WHERE ward_id = $ward_id";
        $current_ward_beds_result = $conn->query($current_ward_beds_sql);
        $current_ward_beds = $current_ward_beds_result->fetch_assoc();
        $old_total_ward_beds = $current_ward_beds['total_beds'];

        $sql = "UPDATE wards SET available_beds = $available_beds, total_beds = $total_beds 
                WHERE ward_id = $ward_id AND hospital_id = $hospital_id";
        if ($conn->query($sql)) {
            // Recalculate and update hospitals.total_beds
            $diff = $total_beds - $old_total_ward_beds;
            $update_hospital_total_beds_sql = "UPDATE hospitals SET total_beds = total_beds + ($diff) WHERE hospital_id = $hospital_id";
            $conn->query($update_hospital_total_beds_sql);

            $update_message = "Ward availability updated successfully!";
            // Redirect to prevent form re-submission and clear POST data
            header('Location: hospital_dashboard.php?update_success=true');
            exit();
        } else {
            $error_message = "Error updating ward: " . $conn->error;
        }
    } else {
        $error_message = "Available beds cannot exceed total beds!";
    }
}

// Handle booking status update (existing logic, retained)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_booking'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = $conn->real_escape_string($_POST['booking_status']);
    $payment_status = $conn->real_escape_string($_POST['payment_status']);
    
    // Get old status to check if we need to adjust beds
    $check_sql = "SELECT booking_status, ward_type FROM booking_info WHERE booking_id = $booking_id";
    $check_result = $conn->query($check_sql);
    $old_booking = $check_result->fetch_assoc();
    
    $sql = "UPDATE booking_info SET booking_status = '$new_status', payment_status = '$payment_status' 
            WHERE booking_id = $booking_id AND hospital_id = $hospital_id";
    
    if ($conn->query($sql)) {
        // If booking is cancelled, add bed back
        if ($new_status == 'cancelled' && $old_booking['booking_status'] != 'cancelled') {
            $ward_type = $old_booking['ward_type'];
            $update_beds = "UPDATE wards SET available_beds = available_beds + 1 
                           WHERE hospital_id = $hospital_id AND ward_type = '$ward_type'";
            $conn->query($update_beds);

            // Add bed back to total beds in hospitals table
            $update_hospital_beds = "UPDATE hospitals SET total_beds = total_beds + 1 
                                    WHERE hospital_id = $hospital_id";
            $conn->query($update_hospital_beds);
        }
        
        $update_message = "Booking updated successfully!";
        // Redirect to prevent form re-submission and clear POST data
        header('Location: hospital_dashboard.php?update_success=true');
        exit();
    } else {
        $error_message = "Error updating booking: " . $conn->error;
    }
}

// Check for success message from redirect
if (isset($_GET['update_success']) && $_GET['update_success'] == 'true') {
    $update_message = "Operation completed successfully!";
}

// Get hospital details
$hospital_sql = "SELECT * FROM hospitals WHERE hospital_id = $hospital_id";
$hospital_result = $conn->query($hospital_sql);
$hospital = $hospital_result->fetch_assoc();

// Get all wards for this hospital, ordered for better display
$wards_sql = "SELECT * FROM wards WHERE hospital_id = $hospital_id ORDER BY CASE 
                WHEN ward_type LIKE 'private_%' THEN 0 
                ELSE 1 
              END, ward_type";
$wards_result = $conn->query($wards_sql);

// Get statistics
$total_beds_sql = "SELECT SUM(total_beds) as total, SUM(available_beds) as available FROM wards WHERE hospital_id = $hospital_id";
$stats = $conn->query($total_beds_sql)->fetch_assoc();

// Get recent bookings
$bookings_sql = "SELECT * FROM booking_info WHERE hospital_id = $hospital_id ORDER BY booking_date DESC LIMIT 10";
$bookings_result = $conn->query($bookings_sql);

// Get booking counts by status
$pending_count = $conn->query("SELECT COUNT(*) as count FROM booking_info WHERE hospital_id = $hospital_id AND booking_status = 'pending'")->fetch_assoc()['count'];
$confirmed_count = $conn->query("SELECT COUNT(*) as count FROM booking_info WHERE hospital_id = $hospital_id AND booking_status = 'confirmed'")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Dashboard - <?php echo htmlspecialchars($hospital['name']); ?></title>
    <style>
        :root {
            --bg:        #f8fafc;
            --surface:   #ffffff;
            --border:    #e2e8f0;
            --text:      #0f172a;
            --text-mute: #475569;
            --primary:   #3b82f6;     /* calm, trustworthy blue */
            --primary-d: #2563eb;
            --accent-bookable: #28a745; /* A more subdued green for bookable */
            --accent-general:  #ffc107; /* A more subdued amber for general public */
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
            --radius:    10px;
        }

        * { box-sizing: border-box; margin:0; padding:0; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
        }

        .header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-d) 100%); 
            color: white; 
            padding: 20px;
            box-shadow: var(--shadow-md);
        }
        .header-content { 
            max-width: 1400px; 
            margin: 0 auto; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
        }
        .hospital-info h1 { font-size: 1.6em; margin-bottom: 5px; }
        .hospital-info p { opacity: 0.9; }
        .category-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: bold;
            margin-left: 10px;
            background: #6c757d; /* Neutral gray for hospital type */
        }
        
        .logout-btn { 
            background: #e74c3c; 
            color: white; 
            padding: 10px 20px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            text-decoration: none; 
            display: inline-block;
            font-weight: 600;
            transition: background 0.2s;
        }
        .logout-btn:hover { background: #c0392b; }
        
        .container { max-width: 1400px; margin: 20px auto; padding: 20px; }
        
        .message { 
            padding: 15px; 
            margin-bottom: 20px; 
            border-radius: 5px; 
            text-align: center;
            font-weight: 600;
        }
        .success { background: #d4edda; color: #155724; border: 2px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 2px solid #f5c6cb; }
        
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; 
            margin-bottom: 30px;
        }
        .stat-card { 
            background: var(--surface); 
            padding: 25px; 
            border-radius: 8px;
            box-shadow: var(--shadow-sm);
            text-align: center;
        }
        .stat-number { 
            font-size: 2.5em; 
            font-weight: bold; 
            color: var(--text);
            margin-bottom: 5px;
        }
        .stat-label { color: var(--text-mute); font-size: 0.95em; }
        .stat-card.primary .stat-number { color: var(--primary); }
        .stat-card.success .stat-number { color: var(--accent-bookable); }
        .stat-card.danger .stat-number { color: #e74c3c; }
        .stat-card.warning .stat-number { color: var(--accent-general); }
        
        .section-card { 
            background: var(--surface); 
            padding: 25px; 
            border-radius: 8px; 
            margin-bottom: 25px;
            box-shadow: var(--shadow-sm);
        }
        .section-card h2 { 
            color: var(--text); 
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .ward-item { 
            border: 1px solid var(--border); 
            padding: 20px; 
            border-radius: 5px;
            margin-bottom: 15px;
            background: var(--bg);
        }
        .ward-header { 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            margin-bottom: 15px;
        }
        .ward-header h3 { color: var(--text); }
        .ward-info-badges {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .ward-type-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85em;
            font-weight: bold;
            color: white;
        }
        .ward-type-badge.general { background: #3b82f6; /* primary blue */ }
        .ward-type-badge.maternity { background: #d946ef; /* light purple */ }
        .ward-type-badge.icu { background: #ef4444; /* danger red */ }
        .ward-type-badge.pediatric { background: #f97316; /* orange */ }
        .ward-type-badge.emergency { background: #eab308; /* yellow */ }
        .ward-type-badge.private_general { background: #16a34a; /* dark green */ }
        .ward-type-badge.private_maternity { background: #db2777; /* pink */ }
        .ward-type-badge.private_pediatric { background: #4f46e5; /* indigo */ }
        .ward-type-badge.private_surgical { background: #a855f7; /* violet */ }
        
        .bed-category-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.85em;
            font-weight: bold;
            color: white;
        }
        .bed-category-badge.bookable { background: var(--accent-bookable); }
        .bed-category-badge.general_public { background: var(--accent-general); }
        
        .ward-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 15px;
        }
        .ward-stat { 
            background: var(--surface);
            padding: 12px;
            border-radius: 5px;
            box-shadow: var(--shadow-sm);
            text-align: center;
        }
        .ward-stat-number { font-size: 1.8em; font-weight: bold; color: var(--text); }
        .ward-stat-label { color: var(--text-mute); font-size: 0.9em; margin-top: 5px; }
        .ward-stat-number.available { color: var(--accent-bookable); }
        
        .update-form {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 10px;
            align-items: end;
        }
        .update-form label {
            display: block;
            margin-bottom: 5px;
            color: var(--text-mute);
            font-weight: 600;
        }
        .update-form input[type="number"] { 
            width: 100%;
            padding: 10px; 
            border: 1px solid var(--border); 
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.2s;
        }
        .update-form input[type="number"]:focus {
            outline: none;
            border-color: var(--primary);
        }
        .update-btn { 
            background: var(--primary); 
            color: white; 
            padding: 10px 20px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer;
            font-weight: 600;
            transition: background 0.2s;
        }
        .update-btn:hover { background: var(--primary-d); }
        
        .booking-item { 
            border-bottom: 1px solid var(--border); 
            padding: 20px 0;
        }
        .booking-item:last-child { border-bottom: none; }
        
        .booking-header { 
            display: flex; 
            justify-content: space-between;
            align-items: start;
            margin-bottom: 12px;
        }
        .patient-name { 
            font-weight: bold; 
            color: var(--text); 
            font-size: 1.1em;
        }
        .booking-id { 
            color: var(--text-mute); 
            font-size: 0.9em;
        }
        .booking-details { 
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin: 10px 0;
            color: var(--text-mute);
        }
        
        .status-badge { 
            display: inline-block; 
            padding: 5px 12px; 
            border-radius: 12px; 
            font-size: 0.85em;
            font-weight: bold;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        
        .payment-unpaid { background: #f8d7da; color: #721c24; }
        .payment-paid { background: #d4edda; color: #155724; }
        .payment-partial { background: #fff3cd; color: #856404; }
        
        .booking-actions {
            display: grid;
            grid-template-columns: 1fr 1fr auto;
            gap: 10px;
            margin-top: 15px;
            align-items: end;
        }
        .booking-actions select {
            padding: 8px;
            border: 1px solid var(--border);
            border-radius: 5px;
            font-size: 1em;
        }
        .booking-actions label {
            display: block;
            margin-bottom: 5px;
            color: var(--text-mute);
            font-weight: 600;
            font-size: 0.9em;
        }
        
        .no-data { 
            text-align: center; 
            padding: 40px; 
            color: var(--text-mute);
        }
        
        @media (max-width: 768px) {
            .header-content { flex-direction: column; text-align: center; }
            .logout-btn { margin-top: 15px; }
            .update-form,
            .booking-actions { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="hospital-info">
                <h1>
                    🏥 <?php echo htmlspecialchars($hospital['name']); ?>
                    <span class="category-badge">
                        <?php echo $hospital['category'] == 'top_level' ? 'Top-Level Hospital' : 'General Hospital'; ?>
                    </span>
                </h1>
                <p>📍 <?php echo htmlspecialchars($hospital['location']); ?> | 👤 <?php echo htmlspecialchars($_SESSION['username']); ?></p>
            </div>
            <a href="hospital_logout.php" class="logout-btn">🚪 Logout</a>
        </div>
    </div>

    <div class="container">
        <?php if (isset($update_message)): ?>
            <div class="message success">✅ <?php echo $update_message; ?></div>
        <?php endif; ?>
        <?php if (isset($error_message)): ?>
            <div class="message error">❌ <?php echo $error_message; ?></div>
        <?php endif; ?>

        <!-- Statistics Overview -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
                <div class="stat-label">Total Beds</div>
            </div>
            <div class="stat-card success">
                <div class="stat-number"><?php echo $stats['available'] ?? 0; ?></div>
                <div class="stat-label">Available Beds</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-number"><?php echo ($stats['total'] - $stats['available']) ?? 0; ?></div>
                <div class="stat-label">Occupied Beds</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-number"><?php echo $pending_count; ?></div>
                <div class="stat-label">Pending Bookings</div>
            </div>
        </div>

        <!-- Ward Management -->
        <div class="section-card">
            <h2>🛏️ Ward & Bed Management</h2>
            
            <?php if ($wards_result->num_rows > 0): ?>
                <?php while($ward = $wards_result->fetch_assoc()): 
                    $display_ward_name = ucwords(str_replace('_', ' ', $ward['ward_type']));
                ?>
                    <div class="ward-item">
                        <div class="ward-header">
                            <h3><?php echo htmlspecialchars($ward['ward_name']); ?></h3>
                            <div class="ward-info-badges">
                                <span class="ward-type-badge ward-type-badge-<?php echo $ward['ward_type']; ?>">
                                    <?php echo $display_ward_name; ?>
                                </span>
                                <span class="bed-category-badge <?php echo htmlspecialchars($ward['bed_type_category']); ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $ward['bed_type_category'])); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="ward-stats">
                            <div class="ward-stat">
                                <div class="ward-stat-number"><?php echo $ward['total_beds']; ?></div>
                                <div class="ward-stat-label">Total Beds</div>
                            </div>
                            <div class="ward-stat">
                                <div class="ward-stat-number available"><?php echo $ward['available_beds']; ?></div>
                                <div class="ward-stat-label">Available Beds</div>
                            </div>
                        </div>
                        
                        <form method="POST" class="update-form">
                            <input type="hidden" name="ward_id" value="<?php echo $ward['ward_id']; ?>">
                            <div>
                                <label for="total_beds_<?php echo $ward['ward_id']; ?>">Total Beds</label>
                                <input type="number" id="total_beds_<?php echo $ward['ward_id']; ?>" name="total_beds" min="0" value="<?php echo $ward['total_beds']; ?>" required>
                            </div>
                            <div>
                                <label for="available_beds_<?php echo $ward['ward_id']; ?>">Available Beds</label>
                                <input type="number" id="available_beds_<?php echo $ward['ward_id']; ?>" name="available_beds" min="0" max="<?php echo $ward['total_beds']; ?>" value="<?php echo $ward['available_beds']; ?>" required>
                            </div>
                            <button type="submit" name="update_ward" class="update-btn">Update</button>
                        </form>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-data">No wards configured yet. Please contact support to add wards.</div>
            <?php endif; ?>
        </div>

        <!-- Booking Management (Only for Top-Level hospitals) -->
        <?php if ($hospital['category'] == 'top_level'): ?>
        <div class="section-card">
            <h2>📋 Recent Bookings (<?php echo $bookings_result->num_rows; ?>)</h2>
            
            <?php if ($bookings_result->num_rows > 0): ?>
                <?php while($booking = $bookings_result->fetch_assoc()): 
                    $display_booking_ward_name = ucwords(str_replace('_', ' ', $booking['ward_type']));
                ?>
                    <div class="booking-item">
                        <div class="booking-header">
                            <div>
                                <div class="patient-name"><?php echo htmlspecialchars($booking['patient_name']); ?></div>
                                <div class="booking-id">Booking #<?php echo str_pad($booking['booking_id'], 6, '0', STR_PAD_LEFT); ?></div>
                            </div>
                            <div style="text-align: right; font-size: 0.9em; color: var(--text-mute);">
                                <?php echo date('M d, Y - H:i', strtotime($booking['booking_date'])); ?>
                            </div>
                        </div>
                        
                        <div class="booking-details">
                            <div>📞 <strong>Phone:</strong> <?php echo htmlspecialchars($booking['patient_phone']); ?></div>
                            <div>👤 <strong>Age:</strong> <?php echo $booking['patient_age']; ?> years</div>
                            <div>🏥 <strong>Ward:</strong> <?php echo $display_booking_ward_name; ?></div>
                        </div>
                        
                        <div class="booking-details">
                            <div><strong>Condition:</strong> <?php echo htmlspecialchars($booking['condition_description']); ?></div>
                        </div>
                        
                        <div style="margin: 10px 0;">
                            <span class="status-badge status-<?php echo $booking['booking_status']; ?>">
                                <?php echo strtoupper($booking['booking_status']); ?>
                            </span>
                            <span class="status-badge payment-<?php echo $booking['payment_status']; ?>">
                                Payment: <?php echo strtoupper($booking['payment_status']); ?>
                            </span>
                        </div>
                        
                        <form method="POST" class="booking-actions">
                            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                            <div>
                                <label>Booking Status</label>
                                <select name="booking_status">
                                    <option value="pending" <?php echo $booking['booking_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo $booking['booking_status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="cancelled" <?php echo $booking['booking_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div>
                                <label>Payment Status</label>
                                <select name="payment_status">
                                    <option value="unpaid" <?php echo $booking['payment_status'] == 'unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                                    <option value="partial" <?php echo $booking['payment_status'] == 'partial' ? 'selected' : ''; ?>>Partial</option>
                                    <option value="paid" <?php echo $booking['payment_status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                </select>
                            </div>
                            <button type="submit" name="update_booking" class="update-btn">Update</button>
                        </form>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-data">No bookings yet. Patients will see your hospital in the booking system.</div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>

<?php $conn->close(); ?>