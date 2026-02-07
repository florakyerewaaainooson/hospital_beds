<?php
/**
 * Hospital Registration - hospital_register.php
 * Smart Hospital Bed & Referral Management System
 * Implements Factory Pattern for creating hospital accounts
 */

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    
    // Create user account first
    $username = $conn->real_escape_string($_POST['username']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Insert user
    $user_sql = "INSERT INTO users (username, email, password, role) 
                 VALUES ('$username', '$email', '$password', 'hospital_staff')";
    
    if ($conn->query($user_sql)) {
        $user_id = $conn->insert_id;
        
        // Hospital details
        $name = $conn->real_escape_string($_POST['name']);
        $category = $conn->real_escape_string($_POST['category']);
        $location = $conn->real_escape_string($_POST['location']); // This is now street address/locality
        $city = $conn->real_escape_string($_POST['city']);
        $region = $conn->real_escape_string($_POST['region']);
        $phone = $conn->real_escape_string($_POST['phone']);
        $website_url = $conn->real_escape_string($_POST['website_url']);
        $bank_name = $conn->real_escape_string($_POST['bank_name']);
        $bank_account = $conn->real_escape_string($_POST['bank_account']);
        $description = $conn->real_escape_string($_POST['description']);
        
        // Insert hospital
        $hospital_sql = "INSERT INTO hospitals (user_id, name, category, location, city, region, phone, email, website_url, bank_name, bank_account, description) 
                        VALUES ($user_id, '$name', '$category', '$location', '$city', '$region', '$phone', '$email', '$website_url', '$bank_name', '$bank_account', '$description')";
        
        if ($conn->query($hospital_sql)) {
            $hospital_id = $conn->insert_id;
            
            // Add wards
            $hospital_total_beds = 0;
            $ward_configs = [
                'general' => ['name' => 'General Ward', 'category' => 'general_public'],
                'maternity' => ['name' => 'Maternity Ward', 'category' => 'general_public'],
                'icu' => ['name' => 'ICU Ward', 'category' => 'general_public'],
                'pediatric' => ['name' => 'Pediatric Ward', 'category' => 'general_public'],
                'emergency' => ['name' => 'Emergency Ward', 'category' => 'general_public'],
                'private_general' => ['name' => 'Private General Ward', 'category' => 'bookable'],
                'private_maternity' => ['name' => 'Private Maternity Ward', 'category' => 'bookable'],
                'private_pediatric' => ['name' => 'Private Pediatric Ward', 'category' => 'bookable'],
                'private_surgical' => ['name' => 'Private Surgical Ward', 'category' => 'bookable']
            ];

            foreach ($ward_configs as $type => $config) {
                if (isset($_POST["total_beds_$type"]) && $_POST["total_beds_$type"] > 0) {
                    $total_beds = intval($_POST["total_beds_$type"]);
                    $available_beds = intval($_POST["available_beds_$type"]);
                    $bed_type_category = $config['category']; // Use predefined category
                    $ward_name = $config['name'];
                    
                    $ward_sql = "INSERT INTO wards (hospital_id, ward_type, ward_name, total_beds, available_beds, bed_type_category) 
                                VALUES ($hospital_id, '$type', '$ward_name', $total_beds, $available_beds, '$bed_type_category')";
                    $conn->query($ward_sql);
                    $hospital_total_beds += $total_beds;
                }
            }
            
            // Update hospitals.total_beds after adding wards
            $update_hospital_total_beds_sql = "UPDATE hospitals SET total_beds = $hospital_total_beds WHERE hospital_id = $hospital_id";
            $conn->query($update_hospital_total_beds_sql);
            
            $success_message = "Hospital registered successfully! You can now login.";
        } else {
            $error_message = "Hospital registration failed. Please try again.";
        }
    } else {
        $error_message = "Username or email already exists.";
    }
    
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Registration - Smart Hospital System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f4f4; }
        
        .header { 
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); 
            color: white; 
            padding: 25px 20px; 
            text-align: center;
        }
        .header h1 { font-size: 1.8em; margin-bottom: 5px; }
        
        .container { max-width: 800px; margin: 30px auto; padding: 20px; }
        
        .form-card { 
            background: white; 
            padding: 35px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .section-header {
            color: #2c3e50;
            font-size: 1.3em;
            margin: 25px 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }
        .section-header:first-child { margin-top: 0; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            color: #2c3e50; 
            font-weight: 600;
        }
        .required { color: #e74c3c; }
        
        .form-group input,
        .form-group select,
        .form-group textarea { 
            width: 100%; 
            padding: 12px; 
            border: 2px solid #ddd; 
            border-radius: 5px; 
            font-size: 16px;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .form-group textarea { min-height: 80px; resize: vertical; }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .category-info {
            background: #e8f5e9;
            border-left: 4px solid #27ae60;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .category-info.warning {
            background: #fff3cd;
            border-left-color: #f39c12;
        }
        .category-info h4 { color: #2c3e50; margin-bottom: 8px; }
        .category-info p { color: #555; font-size: 0.95em; line-height: 1.5; }
        
        .ward-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .ward-section h4 { color: #2c3e50; margin-bottom: 15px; }
        .bed-type-category-display {
            background-color: #e2e8f0;
            padding: 8px 12px;
            border-radius: 5px;
            font-size: 0.9em;
            font-weight: 600;
            color: #475569;
            display: inline-block;
            margin-top: 10px;
        }
        
        .submit-btn { 
            background: #3498db; 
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
        .submit-btn:hover { background: #2980b9; }
        
        .links { 
            text-align: center; 
            margin-top: 20px; 
        }
        .links a { 
            color: #3498db; 
            text-decoration: none;
            font-weight: 600;
            margin: 0 10px;
        }
        .links a:hover { text-decoration: underline; }
        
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
        
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏥 Hospital Registration</h1>
        <p>Join the Smart Hospital Bed & Referral Management System</p>
    </div>

    <div class="container">
        <div class="form-card">
            <?php if (isset($success_message)): ?>
                <div class="message success">✅ <?php echo $success_message; ?></div>
                <div class="links">
                    <a href="hospital_login.php">Login Now →</a>
                </div>
            <?php elseif (isset($error_message)): ?>
                <div class="message error">❌ <?php echo $error_message; ?></div>
            <?php endif; ?>

            <?php if (!isset($success_message)): ?>
            <form method="POST" action="">
                <div class="section-header">🔐 Account Information</div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Username <span class="required">*</span></label>
                        <input type="text" name="username" required placeholder="Choose a username">
                    </div>
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" required placeholder="hospital@example.com">
                    </div>
                </div>

                <div class="form-group">
                    <label>Password <span class="required">*</span></label>
                    <input type="password" name="password" required minlength="6" placeholder="Minimum 6 characters">
                </div>

                <div class="section-header">🏥 Hospital Information</div>

                <div class="form-group">
                    <label>Hospital Name <span class="required">*</span></label>
                    <input type="text" name="name" required placeholder="e.g., Korle Bu Teaching Hospital">
                </div>

                <div class="form-group">
                    <label>Hospital Category <span class="required">*</span></label>
                    <select name="category" id="categorySelect" required>
                        <option value="">-- Select Category --</option>
                        <option value="top_level">Top-Level (Bookable Hospital)</option>
                        <option value="low_level">Low-Level (General Public Hospital)</option>
                    </select>
                </div>

                <div id="topLevelInfo" class="category-info" style="display: none;">
                    <h4>🌟 Top-Level Hospital</h4>
                    <p>Your hospital will appear first in search results with online booking capabilities. Patients can book beds directly through the system and make payments.</p>
                </div>

                <div id="lowLevelInfo" class="category-info warning" style="display: none;">
                    <h4>🏥 Low-Level Hospital</h4>
                    <p>Your hospital will display bed availability for walk-in patients. No online booking, but real-time bed information will be visible to the public.</p>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Street Address / Locality <span class="required">*</span></label>
                        <input type="text" name="location" required placeholder="e.g., Osu, Labone">
                    </div>
                    <div class="form-group">
                        <label>City <span class="required">*</span></label>
                        <input type="text" name="city" required placeholder="e.g., Accra">
                    </div>
                </div>

                <div class="form-group">
                    <label>Region <span class="required">*</span></label>
                    <input type="text" name="region" required placeholder="e.g., Greater Accra">
                </div>

                <div class="form-group">
                    <label>Phone Number <span class="required">*</span></label>
                    <input type="tel" name="phone" required placeholder="e.g., 0302123456">
                </div>

                <div class="form-group">
                    <label>Hospital Website URL</label>
                    <input type="url" name="website_url" placeholder="https://www.yourhospital.com">
                </div>

                <div class="form-group">
                    <label>Hospital Description</label>
                    <textarea name="description" placeholder="Brief description of your hospital, services, and specializations..."></textarea>
                </div>

                <div id="bankingSection" style="display: none;">
                    <div class="section-header">💳 Banking Information (For Top-Level Hospitals)</div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Bank Name</label>
                            <input type="text" name="bank_name" placeholder="e.g., GCB Bank">
                        </div>
                        <div class="form-group">
                            <label>Account Number</label>
                            <input type="text" name="bank_account" placeholder="Bank account number">
                        </div>
                    </div>
                </div>

                <div class="section-header">🛏️ Ward & Bed Information</div>
                
                <div class="ward-section">
                    <h4>General Ward</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Beds</label>
                            <input type="number" name="total_beds_general" min="0" value="0" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Currently Available</label>
                            <input type="number" name="available_beds_general" min="0" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="bed-type-category-display">General Public</div>
                </div>

                <div class="ward-section">
                    <h4>Maternity Ward</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Beds</label>
                            <input type="number" name="total_beds_maternity" min="0" value="0" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Currently Available</label>
                            <input type="number" name="available_beds_maternity" min="0" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="bed-type-category-display">General Public</div>
                </div>

                <div class="ward-section">
                    <h4>ICU (Intensive Care Unit)</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Beds</label>
                            <input type="number" name="total_beds_icu" min="0" value="0" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Currently Available</label>
                            <input type="number" name="available_beds_icu" min="0" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="bed-type-category-display">General Public</div>
                </div>

                <div class="ward-section">
                    <h4>Pediatric Ward</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Beds</label>
                            <input type="number" name="total_beds_pediatric" min="0" value="0" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Currently Available</label>
                            <input type="number" name="available_beds_pediatric" min="0" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="bed-type-category-display">General Public</div>
                </div>

                <div class="ward-section">
                    <h4>Emergency Ward</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Beds</label>
                            <input type="number" name="total_beds_emergency" min="0" value="0" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Currently Available</label>
                            <input type="number" name="available_beds_emergency" min="0" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="bed-type-category-display">General Public</div>
                </div>

                <div class="ward-section">
                    <h4>Private General Ward</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Beds</label>
                            <input type="number" name="total_beds_private_general" min="0" value="0" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Currently Available</label>
                            <input type="number" name="available_beds_private_general" min="0" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="bed-type-category-display">Bookable</div>
                </div>

                <div class="ward-section">
                    <h4>Private Maternity Ward</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Beds</label>
                            <input type="number" name="total_beds_private_maternity" min="0" value="0" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Currently Available</label>
                            <input type="number" name="available_beds_private_maternity" min="0" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="bed-type-category-display">Bookable</div>
                </div>

                <div class="ward-section">
                    <h4>Private Pediatric Ward</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Beds</label>
                            <input type="number" name="total_beds_private_pediatric" min="0" value="0" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Currently Available</label>
                            <input type="number" name="available_beds_private_pediatric" min="0" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="bed-type-category-display">Bookable</div>
                </div>

                <div class="ward-section">
                    <h4>Private Surgical Ward</h4>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Beds</label>
                            <input type="number" name="total_beds_private_surgical" min="0" value="0" placeholder="0">
                        </div>
                        <div class="form-group">
                            <label>Currently Available</label>
                            <input type="number" name="available_beds_private_surgical" min="0" value="0" placeholder="0">
                        </div>
                    </div>
                    <div class="bed-type-category-display">Bookable</div>
                </div>

                <button type="submit" class="submit-btn">✅ Register Hospital</button>
            </form>

            <div class="links">
                <a href="hospital_login.php">Already registered? Login here</a> | 
                <a href="index.php">← Back to Home</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const categorySelect = document.getElementById('categorySelect');
        const topLevelInfo = document.getElementById('topLevelInfo');
        const lowLevelInfo = document.getElementById('lowLevelInfo');
        const bankingSection = document.getElementById('bankingSection');

        categorySelect.addEventListener('change', function() {
            if (this.value === 'top_level') {
                topLevelInfo.style.display = 'block';
                lowLevelInfo.style.display = 'none';
                bankingSection.style.display = 'block';
            } else if (this.value === 'low_level') {
                topLevelInfo.style.display = 'none';
                lowLevelInfo.style.display = 'block';
                bankingSection.style.display = 'none';
            } else {
                topLevelInfo.style.display = 'none';
                lowLevelInfo.style.display = 'none';
                bankingSection.style.display = 'none';
            }
        });
    </script>
</body>
</html>