<?php
/**
 * Patient Homepage - index.php
 * Smart Hospital Bed & Referral Management System
 * Clean, professional, calm UI/UX version
 */

require_once 'config.php';

// Get search parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$region_filter = isset($_GET['region_filter']) ? trim($_GET['region_filter']) : '';
$city_filter = isset($_GET['city_filter']) ? trim($_GET['city_filter']) : '';
$ward_filter = isset($_GET['ward_type']) ? trim($_GET['ward_type']) : '';

$conn = getDBConnection();

// Build queries to fetch all hospitals, and check for bookable wards
$all_hospitals_sql = "SELECT h.*, 
    (SELECT SUM(w.available_beds) FROM wards w WHERE w.hospital_id = h.hospital_id) as total_available_beds,
    (SELECT COUNT(*) FROM wards w WHERE w.hospital_id = h.hospital_id AND w.bed_type_category = 'bookable') as bookable_wards_count
    FROM hospitals h ";

$conditions = [];
if ($search !== '') {
    $term = $conn->real_escape_string($search);
    $conditions[] = "(h.name LIKE '%$term%' OR h.location LIKE '%$term%' OR h.city LIKE '%$term%' OR h.region LIKE '%$term%')";
}

if ($region_filter !== '') {
    $reg = $conn->real_escape_string($region_filter);
    $conditions[] = "h.region = '$reg'";
}

if ($city_filter !== '') {
    $cty = $conn->real_escape_string($city_filter);
    $conditions[] = "h.city = '$cty'";
}

if ($ward_filter !== '') {
    $wf = $conn->real_escape_string($ward_filter);
    $conditions[] = "h.hospital_id IN (SELECT DISTINCT hospital_id FROM wards WHERE ward_type = '$wf')";
}

if (count($conditions) > 0) {
    $all_hospitals_sql .= " WHERE " . implode(" AND ", $conditions);
}

$all_hospitals_sql .= " ORDER BY h.name ASC";

$all_hospitals_result = $conn->query($all_hospitals_sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Hospital Bed Finder – Ghana</title>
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
            padding: 3.5rem 1.5rem 2.5rem;
            text-align: center;
        }
        .header h1 { font-size: 2.1rem; font-weight: 700; margin-bottom: 0.5rem; }
        .header p  { font-size: 1.1rem; opacity: 0.95; max-width: 680px; margin: 0 auto; }

        .container { max-width: 1200px; margin: 0 auto; padding: 0 1.25rem; }

        .filter-section {
            background: var(--surface);
            border-radius: var(--radius);
            box-shadow: var(--shadow-md);
            padding: 1.75rem;
            margin: 2.5rem 0 2rem;
        }
        .filter-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 1.25rem;
            align-items: flex-end;
        }
        .filter-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-mute);
        }
        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59,130,246,0.15);
        }
        .search-btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.8rem 1.8rem;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .search-btn:hover { background: var(--primary-d); }

        .hospitals-list-section { margin-bottom: 3.5rem; }

        .section-header {
            background: var(--surface);
            padding: 1.25rem 1.5rem;
            border-radius: var(--radius) var(--radius) 0 0;
            box-shadow: var(--shadow-sm);
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .section-header h2 { font-size: 1.4rem; font-weight: 600; }
        .section-header p  { color: var(--text-mute); font-size: 0.95rem; margin-top: 0.25rem; }
        .result-count { font-weight: 600; color: var(--text-mute); }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
            gap: 1.5rem;
            background: var(--surface);
            padding: 1.5rem;
            border-radius: 0 0 var(--radius) var(--radius);
            box-shadow: var(--shadow-sm);
        }

        .hospital-card {
            border: 1px solid var(--border);
            border-radius: var(--radius);
            overflow: hidden;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
            background: white;
        }
        .hospital-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-md);
        }

        .card-header {
            padding: 1.25rem 1.5rem;
            background: #f8fafc;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1rem;
        }
        .card-header h3 { font-size: 1.25rem; font-weight: 600; margin: 0; }
        .hospital-status-badge {
            padding: 0.35rem 0.9rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
            white-space: nowrap;
        }
        .status-bookable      { background: var(--accent-bookable); }
        .status-walkin        { background: var(--accent-general); }

        .beds-pill {
            background: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.95rem;
        }

        .card-body { padding: 1.25rem 1.5rem; }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0.9rem 1.5rem;
            margin-bottom: 1.25rem;
            color: var(--text-mute);
            font-size: 0.97rem;
        }
        .info-item strong { color: var(--text); font-weight: 600; display: inline-block; min-width: 110px; }

        .ward-summary {
            background: #f1f5f9;
            padding: 1rem;
            border-radius: 8px;
            margin: 1.25rem 0;
        }
        .ward-item { margin: 0.6rem 0; font-size: 0.98rem; }
        .bed-type-label {
            font-size: 0.85em;
            color: var(--text-mute);
            margin-left: 0.5em;
        }
        .bed-type-label.bookable { color: var(--accent-bookable); font-weight: 600; }
        .bed-type-label.general_public { color: var(--accent-general); font-weight: 600; }

        .card-actions {
            padding: 0 1.5rem 1.5rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
        }
        .btn-book   { background: var(--accent-bookable); color: white; }
        .btn-book:hover   { background: #218838; /* dark green */ }
        .btn-details { background: var(--primary); color: white; }
        .btn-details:hover { background: var(--primary-d); }

        .no-results {
            background: var(--surface);
            padding: 3.5rem 1.5rem;
            text-align: center;
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            color: var(--text-mute);
            margin-top: 2rem;
        }

        .footer-links {
            text-align: center;
            padding: 2.5rem 0 3rem;
            color: var(--text-mute);
            font-size: 0.95rem;
        }
        .footer-links a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
            margin: 0 1.2rem;
        }

        @media (max-width: 960px) {
            .filter-grid { grid-template-columns: 1fr 1fr; }
            .search-btn { width: 100%; }
        }
        @media (max-width: 640px) {
            .filter-grid { grid-template-columns: 1fr; }
            .header h1 { font-size: 1.8rem; }
        }
    </style>
</head>
<body>

    <header class="header">
        <h1>Smart Hospital Bed Finder</h1>
        <p>Real-time bed availability across Ghana – Find and book the care you need</p>
    </header>

    <div class="container">

        <!-- Filters -->
        <section class="filter-section">
            <form method="GET" action="">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="search">Hospital Name or Keyword</label>
                        <input id="search" type="text" name="search" placeholder="e.g. Korle Bu, Emergency" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="filter-group">
                        <label for="region_filter">Region</label>
                        <select id="region_filter" name="region_filter">
                            <option value="">All Regions</option>
                            <?php 
                            $regions_sql = "SELECT DISTINCT region FROM hospitals WHERE region IS NOT NULL AND region != '' ORDER BY region";
                            $regions_result = $conn->query($regions_sql);
                            while($reg = $regions_result->fetch_assoc()): 
                            ?>
                                <option value="<?= htmlspecialchars($reg['region']) ?>" <?= ($region_filter === $reg['region']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($reg['region']) ?>
                                </option>
                            <?php endwhile; $regions_result->free(); ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="city_filter">City</label>
                        <select id="city_filter" name="city_filter">
                            <option value="">All Cities</option>
                            <?php 
                            $cities_sql = "SELECT DISTINCT city FROM hospitals WHERE city IS NOT NULL AND city != '' ORDER BY city";
                            $cities_result = $conn->query($cities_sql);
                            while($cty = $cities_result->fetch_assoc()): 
                            ?>
                                <option value="<?= htmlspecialchars($cty['city']) ?>" <?= ($city_filter === $cty['city']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cty['city']) ?>
                                </option>
                            <?php endwhile; $cities_result->free(); ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="ward_type">Ward Type</label>
                        <select id="ward_type" name="ward_type">
                            <option value="">Any Ward</option>
                            <option value="general"    <?= $ward_filter==='general'    ? 'selected':'' ?>>General</option>
                            <option value="maternity"  <?= $ward_filter==='maternity'  ? 'selected':'' ?>>Maternity</option>
                            <option value="icu"        <?= $ward_filter==='icu'        ? 'selected':'' ?>>ICU</option>
                            <option value="pediatric"  <?= $ward_filter==='pediatric'  ? 'selected':'' ?>>Pediatric</option>
                            <option value="emergency"  <?= $ward_filter==='emergency'  ? 'selected':'' ?>>Emergency</option>
                            <option value="private_general" <?= $ward_filter==='private_general' ? 'selected':'' ?>>Private General</option>
                            <option value="private_maternity" <?= $ward_filter==='private_maternity' ? 'selected':'' ?>>Private Maternity</option>
                            <option value="private_pediatric" <?= $ward_filter==='private_pediatric' ? 'selected':'' ?>>Private Pediatric</option>
                            <option value="private_surgical" <?= $ward_filter==='private_surgical' ? 'selected':'' ?>>Private Surgical</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="search-btn">Find Hospitals</button>
                    </div>
                </div>
            </form>
        </section>

        <!-- Unified Hospitals List -->
        <section class="hospitals-list-section">
            <div class="section-header">
                <div>
                    <h2>All Hospitals</h2>
                    <p>Discover hospitals and their bed availability</p>
                </div>
                <div class="result-count" id="hospitalCount"></div>
            </div>

            <?php if ($all_hospitals_result->num_rows > 0): ?>
                <div class="cards-grid">
                <?php while($h = $all_hospitals_result->fetch_assoc()): ?>
                    <?php
                    // Check if this hospital has any bookable wards
                    $has_bookable_wards = ($h['bookable_wards_count'] > 0);

                    $w_sql = "SELECT * FROM wards WHERE hospital_id = " . (int)$h['hospital_id'];
                    if ($ward_filter !== '') {
                        $w_sql .= " AND ward_type = '" . $conn->real_escape_string($ward_filter) . "'";
                    }
                    $wards = $conn->query($w_sql);
                    ?>
                    <div class="hospital-card">
                        <div class="card-header">
                            <div>
                                <h3><?= htmlspecialchars($h['name']) ?></h3>
                                <div class="hospital-status-badge <?= $has_bookable_wards ? 'status-bookable' : 'status-walkin' ?>">
                                    <?= $has_bookable_wards ? 'Online Booking Available' : 'Walk-in Only' ?>
                                </div>
                            </div>
                            <div class="beds-pill">
                                <?= (int)($h['total_available_beds'] ?? 0) ?> Beds Available
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="info-grid">
                                <div class="info-item"><strong>Location:</strong> <?= htmlspecialchars($h['location']) ?></div>
                                <div class="info-item"><strong>Phone:</strong> <?= htmlspecialchars($h['phone'] ?? '—') ?></div>
                                <div class="info-item"><strong>Email:</strong> <?= htmlspecialchars($h['email'] ?? '—') ?></div>
                                <?php if (!empty($h['website_url'])): ?>
                                <div class="info-item"><strong>Website:</strong> <a href="<?= htmlspecialchars($h['website_url']) ?>" target="_blank">Visit</a></div>
                                <?php endif; ?>
                            </div>

                            <?php if ($wards->num_rows > 0): ?>
                            <div class="ward-summary">
                                <strong>Available Wards:</strong>
                                <?php while($w = $wards->fetch_assoc()): 
                                    $display_ward_name = ucwords(str_replace('_', ' ', $w['ward_type']));
                                ?>
                                    <div class="ward-item">
                                        <?= $display_ward_name ?> → 
                                        <strong><?= $w['available_beds'] ?>/<?= $w['total_beds'] ?></strong> beds free
                                        <span class="bed-type-label <?= htmlspecialchars($w['bed_type_category']) ?>">
                                            (<?= ucfirst(str_replace('_', ' ', $w['bed_type_category'])) ?>)
                                        </span>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-actions">
                            <?php if ($has_bookable_wards): ?>
                                <a href="book_bed.php?hospital_id=<?= $h['hospital_id'] ?>" class="btn btn-book">Book Bed Now</a>
                            <?php endif; ?>
                            <a href="hospital_details.php?id=<?= $h['hospital_id'] ?>" class="btn btn-details">View Details</a>
                        </div>
                    </div>
                <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <h3>No hospitals match your criteria</h3>
                    <p>Try changing the filters or search term</p>
                </div>
            <?php endif; ?>
        </section>

        <div class="footer-links">
            <a href="hospital_register.php">Register Your Hospital</a> • 
            <a href="hospital_login.php">Hospital Staff Login</a>
        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const hospitalCards  = document.querySelectorAll('.hospitals-list-section .hospital-card').length;
            document.getElementById('hospitalCount').textContent = hospitalCards  + ` result${hospitalCards  !== 1 ? 's' : ''}`;
        });
    </script>
</body>
</html>

<?php $conn->close(); ?>