<?php
/**
 * Hospital Details Page - hospital_details.php
 * Smart Hospital Bed & Referral Management System
 * Displays comprehensive details for a selected hospital.
 */

require_once 'config.php';

$hospital_id = $_GET['id'] ?? 0;
$conn = getDBConnection();

$hospital = null;
$wards = [];

if ($hospital_id > 0) {
    // Get hospital details
    $hospital_sql = "SELECT * FROM hospitals WHERE hospital_id = ?";
    $stmt = $conn->prepare($hospital_sql);
    $stmt->bind_param("i", $hospital_id);
    $stmt->execute();
    $hospital_result = $stmt->get_result();
    
    if ($hospital_result->num_rows > 0) {
        $hospital = $hospital_result->fetch_assoc();

        // Get all wards for this hospital
        $wards_sql = "SELECT * FROM wards WHERE hospital_id = ? ORDER BY ward_type";
        $stmt = $conn->prepare($wards_sql);
        $stmt->bind_param("i", $hospital_id);
        $stmt->execute();
        $wards_result = $stmt->get_result();
        while ($row = $wards_result->fetch_assoc()) {
            $wards[] = $row;
        }
    }
    $stmt->close();
}

$conn->close();

// Redirect if hospital not found
if ($hospital === null) {
    header('Location: index.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($hospital['name']); ?> Details - Smart Hospital System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
            background: linear-gradient(135deg, #3b82f6 0%, #60a5fa 100%);
            color: white;
            padding: 2.5rem 1.5rem;
            text-align: center;
            box-shadow: var(--shadow-md);
        }
        .header h1 { font-size: 2.1rem; font-weight: 700; margin-bottom: 0.5rem; }
        .header p  { font-size: 1.1rem; opacity: 0.95; max-width: 680px; margin: 0 auto; }

        .container { max-width: 900px; margin: 30px auto; padding: 0 1.25rem; }

        .card {
            background: var(--surface);
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
            padding: 2rem;
            margin-bottom: 2rem;
        }

        .card-header {
            border-bottom: 1px solid var(--border);
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .card-header h2 { font-size: 1.8rem; color: var(--primary); }
        .hospital-type-badge {
            padding: 0.4rem 1rem;
            border-radius: 999px;
            font-size: 0.9rem;
            font-weight: 600;
            color: white;
            background: #6c757d; /* Neutral gray for hospital type */
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1rem 1.5rem;
            margin-bottom: 2rem;
        }
        .info-item strong { display: block; color: var(--text-mute); font-size: 0.9rem; margin-bottom: 0.25rem; }
        .info-item span { font-size: 1rem; color: var(--text); }
        .info-item a { color: var(--primary); text-decoration: none; }
        .info-item a:hover { text-decoration: underline; }

        .section-title {
            font-size: 1.5rem;
            color: var(--text);
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid var(--border);
        }

        .ward-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        .ward-card {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .ward-card h3 { font-size: 1.25rem; color: var(--primary-d); margin-bottom: 0.75rem; }
        .ward-card p { margin-bottom: 0.5rem; color: var(--text-mute); }
        .ward-card strong { color: var(--text); }

        .beds-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px dashed var(--border);
        }
        .beds-info .total { font-weight: 600; color: var(--text); }
        .beds-info .available { font-weight: 600; color: var(--primary); font-size: 1.1em; }
        .bed-type-label {
            font-size: 0.85em;
            color: var(--text-mute);
            margin-left: 0.5em;
        }
        .bed-type-label.bookable { color: var(--accent-bookable); font-weight: 600; }
        .bed-type-label.general_public { color: var(--accent-general); font-weight: 600; }

        .description-text { color: var(--text-mute); line-height: 1.6; margin-top: 1rem; }

        .back-link {
            text-align: center;
            margin-top: 2rem;
            margin-bottom: 3rem;
        }
        .back-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border: 1px solid var(--primary);
            border-radius: var(--radius);
            transition: all 0.2s;
        }
        .back-link a:hover {
            background: var(--primary);
            color: white;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Hospital Details</h1>
        <p>Comprehensive information about <?php echo htmlspecialchars($hospital['name']); ?></p>
    </div>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2><?php echo htmlspecialchars($hospital['name']); ?></h2>
                <span class="hospital-type-badge">
                    <?php echo $hospital['category'] == 'top_level' ? 'Top-Level Hospital' : 'General Hospital'; ?>
                </span>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <strong>Location</strong>
                    <span><?php echo htmlspecialchars($hospital['location']); ?></span>
                </div>
                <div class="info-item">
                    <strong>City</strong>
                    <span><?php echo htmlspecialchars($hospital['city']); ?></span>
                </div>
                <div class="info-item">
                    <strong>Region</strong>
                    <span><?php echo htmlspecialchars($hospital['region']); ?></span>
                </div>
                <div class="info-item">
                    <strong>Phone</strong>
                    <span><?php echo htmlspecialchars($hospital['phone']); ?></span>
                </div>
                <div class="info-item">
                    <strong>Email</strong>
                    <span><?php echo htmlspecialchars($hospital['email']); ?></span>
                </div>
                <?php if (!empty($hospital['website_url'])): ?>
                <div class="info-item">
                    <strong>Website</strong>
                    <span><a href="<?php echo htmlspecialchars($hospital['website_url']); ?>" target="_blank">Visit Website</a></span>
                </div>
                <?php endif; ?>
                <?php if ($hospital['category'] == 'top_level' && !empty($hospital['bank_name'])): ?>
                <div class="info-item">
                    <strong>Bank Name</strong>
                    <span><?php echo htmlspecialchars($hospital['bank_name']); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($hospital['category'] == 'top_level' && !empty($hospital['bank_account'])): ?>
                <div class="info-item">
                    <strong>Account Number</strong>
                    <span><?php echo htmlspecialchars($hospital['bank_account']); ?></span>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <strong>Total Beds</strong>
                    <span><?php echo htmlspecialchars($hospital['total_beds']); ?></span>
                </div>
            </div>

            <?php if (!empty($hospital['description'])): ?>
                <h3 class="section-title">About Us</h3>
                <p class="description-text"><?php echo nl2br(htmlspecialchars($hospital['description'])); ?></p>
            <?php endif; ?>

            <h3 class="section-title">Available Wards</h3>
            <?php if (!empty($wards)): ?>
                <div class="ward-list">
                    <?php foreach ($wards as $ward): 
                        $display_ward_name = ucwords(str_replace('_', ' ', $ward['ward_type']));
                    ?>
                        <div class="ward-card">
                            <div>
                                <h3><?php echo $display_ward_name; ?></h3>
                                <p><strong>Ward Name:</strong> <?php echo htmlspecialchars($ward['ward_name']); ?></p>
                            </div>
                            <div class="beds-info">
                                <span class="total">Total: <?php echo htmlspecialchars($ward['total_beds']); ?></span>
                                <span class="available">
                                    Available: <?php echo htmlspecialchars($ward['available_beds']); ?>
                                </span>
                                <span class="bed-type-label <?php echo htmlspecialchars($ward['bed_type_category']); ?>">
                                    (<?php echo ucfirst(str_replace('_', ' ', $ward['bed_type_category'])); ?>)
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No ward information available for this hospital.</p>
            <?php endif; ?>
        </div>

        <div class="back-link">
            <a href="index.php">← Back to Hospital List</a>
        </div>
    </div>
</body>
</html>