<?php
/**
 * Booking Form - book_bed.php
 * Smart Hospital Bed & Referral Management System
 * Handles bed booking for Top-Level hospitals
 */

require_once 'config.php';

$hospital_id = $_GET['hospital_id'] ?? 0;

$conn = getDBConnection();

// Get hospital details
$hospital_sql = "SELECT * FROM hospitals WHERE hospital_id = $hospital_id AND category = 'top_level'";
$hospital_result = $conn->query($hospital_sql);

if ($hospital_result->num_rows == 0) {
    header('Location: index.php');
    exit();
}

$hospital = $hospital_result->fetch_assoc();

// Get available wards with 'bookable' beds
// Only fetch wards that are explicitly 'bookable'
$wards_sql = "SELECT * FROM wards WHERE hospital_id = $hospital_id AND available_beds > 0 AND bed_type_category = 'bookable'";
$wards_result = $conn->query($wards_sql);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_name = $conn->real_escape_string($_POST['patient_name']);
    $patient_phone = $conn->real_escape_string($_POST['patient_phone']);
    $patient_age = intval($_POST['patient_age']);
    $patient_gender = $conn->real_escape_string($_POST['patient_gender']);
    $ward_type = $conn->real_escape_string($_POST['ward_type']);
    $condition = $conn->real_escape_string($_POST['condition']);
    
    // Age validation for Pediatric ward (applies to both general and private pediatric)
    if (strpos($ward_type, 'pediatric') !== false && ($patient_age > 12 || $patient_age < 1)) {
        $error_message = "Patients for Pediatric wards must be between 1 day and 12 years old.";
    // Gender validation for Maternity ward (applies to both general and private maternity)
    } elseif (strpos($ward_type, 'maternity') !== false && $patient_gender === 'male') {
        $error_message = "Male patients cannot book Maternity wards.";
    } else {
        // Check if selected ward still has beds available and is 'bookable'
        $check_sql = "SELECT available_beds FROM wards WHERE hospital_id = $hospital_id AND ward_type = '$ward_type' AND bed_type_category = 'bookable'";
        $check_result = $conn->query($check_sql);
        $ward = $check_result->fetch_assoc();
        
        if ($ward && $ward['available_beds'] > 0) {
            // Insert booking
        $sql = "INSERT INTO booking_info (hospital_id, patient_name, patient_phone, patient_age, patient_gender, ward_type, condition_description) 
                VALUES ($hospital_id, '$patient_name', '$patient_phone', $patient_age, '$patient_gender', '$ward_type', '$condition')";
            
            if ($conn->query($sql)) {
                // Reduce available beds in the ward
                $update_sql = "UPDATE wards SET available_beds = available_beds - 1 
                              WHERE hospital_id = $hospital_id AND ward_type = '$ward_type'";
                $conn->query($update_sql);

                // Deduct from total beds in hospitals table
                $update_hospital_sql = "UPDATE hospitals SET total_beds = total_beds - 1 
                                      WHERE hospital_id = $hospital_id";
                $conn->query($update_hospital_sql);
                
                $booking_id = $conn->insert_id;
                header('Location: book_bed.php?hospital_id=' . $hospital_id . '&success=true&booking_id=' . $booking_id);
                exit();
            } else {
                $error_message = "Booking failed. Please try again.";
            }
        } else {
            $error_message = "Sorry, no bookable beds available in the selected ward.";
        }
    }
}

// Check for success message from redirect
if (isset($_GET['success']) && $_GET['success'] == 'true' && isset($_GET['booking_id'])) {
    $booking_id = intval($_GET['booking_id']);
    $success_message = "Booking successful! Booking ID: #" . str_pad($booking_id, 6, '0', STR_PAD_LEFT);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Hospital Bed - <?php echo htmlspecialchars($hospital['name']); ?></title>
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
            padding: 25px 20px; 
            text-align: center;
            box-shadow: var(--shadow-md);
        }
        .header h1 { font-size: 1.8em; margin-bottom: 5px; }
        .header p { opacity: 0.9; }
        
        .container { max-width: 700px; margin: 30px auto; padding: 20px; }
        
        .hospital-info-card {
            background: var(--surface);
            padding: 20px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            border-left: 5px solid var(--primary);
            box-shadow: var(--shadow-sm);
        }
        .hospital-info-card h3 { color: var(--text); margin-bottom: 10px; }
        .hospital-info-card p { color: var(--text-mute); margin: 5px 0; }
        
        .form-card { 
            background: var(--surface); 
            padding: 35px; 
            border-radius: var(--radius); 
            box-shadow: var(--shadow-md);
        }
        .form-card h2 { 
            color: var(--text); 
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border);
        }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            color: var(--text); 
            font-weight: 600;
        }
        .required { color: var(--danger); }
        
        .form-group input, 
        .form-group textarea,
        .form-group select { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid var(--border); 
            border-radius: 5px; 
            font-size: 16px;
            transition: border-color 0.3s;
        }
        .form-group input:focus, 
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .form-group textarea { min-height: 100px; resize: vertical; }
        
        .ward-info {
            background: var(--bg);
            padding: 10px 15px;
            border-radius: 5px;
            margin-top: 5px;
            font-size: 0.9em;
            color: var(--text-mute);
        }
        
        .submit-btn { 
            background: var(--accent-bookable); 
            color: white; 
            padding: 14px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 18px;
            font-weight: 600;
            width: 100%;
            transition: background 0.3s;
        }
        .submit-btn:hover { background: #218838; /* dark green */ }
        
        .back-link { 
            text-align: center; 
            margin-top: 20px; 
        }
        .back-link a { 
            color: var(--primary); 
            text-decoration: none;
            font-weight: 600;
        }
        .back-link a:hover { text-decoration: underline; }
        
        .message { 
            padding: 20px; 
            margin-bottom: 25px; 
            border-radius: 5px; 
            text-align: center;
            font-weight: 600;
        }
        .success { 
            background: #d4edda; 
            color: #155724; 
            border: 2px solid #c3e6cb;
        }
        .error { 
            background: #f8d7da; 
            color: #721c24; 
            border: 2px solid #f5c6cb;
        }
        
        .payment-info {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 20px;
            border-radius: 5px;
            margin-top: 20px;
        }
        .payment-info h4 { color: #856404; margin-bottom: 10px; }
        .payment-info p { color: #856404; margin: 5px 0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>📅 Book Hospital Bed</h1>
        <p>Smart Hospital Bed & Referral Management System</p>
    </div>

    <div class="container">
        <div class="hospital-info-card">
            <h3><?php echo htmlspecialchars($hospital['name']); ?></h3>
            <p>📍 <strong>Location:</strong> <?php echo htmlspecialchars($hospital['location']); ?></p>
            <p>📞 <strong>Phone:</strong> <?php echo htmlspecialchars($hospital['phone']); ?></p>
            <p>✉️ <strong>Email:</strong> <?php echo htmlspecialchars($hospital['email']); ?></p>
            <?php if (!empty($hospital['website_url'])): ?>
            <p>🌐 <strong>Website:</strong> <a href="<?php echo htmlspecialchars($hospital['website_url']); ?>" target="_blank" style="color: var(--primary);">Visit Website</a></p>
            <?php endif; ?>
        </div>

        <div class="form-card">
            <?php if (isset($success_message)): ?>
                <div class="message success">
                    ✅ <?php echo $success_message; ?>
                    <p style="margin-top: 15px; font-size: 0.95em;">The hospital will contact you shortly to confirm your booking.</p>
                </div>
                
                <?php if (!empty($hospital['bank_name']) && !empty($hospital['bank_account'])): ?>
                <div class="payment-info">
                    <h4>💳 Payment Information</h4>
                    <p><strong>Bank Name:</strong> <?php echo htmlspecialchars($hospital['bank_name']); ?></p>
                    <p><strong>Account Number:</strong> <?php echo htmlspecialchars($hospital['bank_account']); ?></p>
                    <p style="margin-top: 10px; font-size: 0.9em;">Payment will be required upon booking confirmation.</p>
                </div>
                <?php endif; ?>
                
                <div class="back-link" style="margin-top: 25px;">
                    <a href="index.php">← Back to Hospital List</a>
                </div>
                
            <?php elseif (isset($error_message)): ?>
                <div class="message error">❌ <?php echo $error_message; ?></div>
            <?php endif; ?>

            <?php if (!isset($success_message)): ?>
            <h2>Patient Booking Form</h2>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Patient Full Name <span class="required">*</span></label>
                    <input type="text" name="patient_name" required placeholder="Enter patient's full name">
                </div>

                <div class="form-group">
                    <label>Patient Phone Number <span class="required">*</span></label>
                    <input type="tel" name="patient_phone" required placeholder="e.g., 0244123456">
                </div>

                <div class="form-group">
                    <label>Patient Age <span class="required">*</span></label>
                    <input type="number" name="patient_age" min="0" max="120" required placeholder="Enter age">
                </div>

                <div class="form-group">
                    <label>Patient Gender <span class="required">*</span></label>
                    <div>
                        <input type="radio" id="gender_male" name="patient_gender" value="male" required>
                        <label for="gender_male">Male</label>
                        <input type="radio" id="gender_female" name="patient_gender" value="female" required checked>
                        <label for="gender_female">Female</label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Select Ward Type <span class="required">*</span></label>
                    <select name="ward_type" id="wardSelect" required>
                        <option value="">-- Choose Ward Type --</option>
                        <?php 
                        $wards_result->data_seek(0); // Reset pointer
                        while($ward = $wards_result->fetch_assoc()): 
                            $display_ward_name = ucwords(str_replace('_', ' ', $ward['ward_type']));
                        ?>
                            <option value="<?php echo $ward['ward_type']; ?>" data-beds="<?php echo $ward['available_beds']; ?>">
                                <?php echo $display_ward_name; ?> - <?php echo $ward['available_beds']; ?> beds available
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <div class="ward-info" id="wardInfo" style="display: none;">
                        Select a ward to see details
                    </div>
                </div>

                <div class="form-group">
                    <label>Medical Condition Description <span class="required">*</span></label>
                    <textarea name="condition" required maxlength="500" placeholder="Briefly describe symptoms, diagnosis, or reason for admission (e.g., 'Severe abdominal pain, diagnosed with appendicitis', 'Scheduled for childbirth'). Max 500 characters."></textarea>
                </div>

                <?php if (!empty($hospital['bank_name']) && !empty($hospital['bank_account'])): ?>
                <div class="payment-info">
                    <h4>💳 Payment Information</h4>
                    <p><strong>Bank Name:</strong> <?php echo htmlspecialchars($hospital['bank_name']); ?></p>
                    <p><strong>Account Number:</strong> <?php echo htmlspecialchars($hospital['bank_account']); ?></p>
                    <p style="margin-top: 10px; font-size: 0.9em;">Payment will be required upon booking confirmation.</p>
                </div>
                <?php endif; ?>

                <button type="submit" class="submit-btn" id="confirmBookingBtn">✅ Confirm Booking</button>
            </form>

            <div class="back-link">
                <a href="index.php">← Back to Hospital List</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.getElementById('wardSelect').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const wardInfo = document.getElementById('wardInfo');
            
            if (selectedOption.value) {
                const bedsAvailable = selectedOption.getAttribute('data-beds');
                wardInfo.style.display = 'block';
                wardInfo.innerHTML = `<strong>${selectedOption.text}</strong> - Available for immediate booking`;
            } else {
                wardInfo.style.display = 'none';
            }
        });

        // Disable submit button on first click to prevent double submissions
        document.getElementById('confirmBookingBtn').addEventListener('click', function() {
            this.disabled = true;
            this.form.submit();
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>