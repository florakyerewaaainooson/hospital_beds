<?php
include 'config.php';

$conn = DatabaseConnection::getInstance()->getConnection();

$sql = "ALTER TABLE wards ADD COLUMN bed_type_category ENUM('bookable', 'general_public') DEFAULT 'general_public';";

if ($conn->query($sql) === TRUE) {
    echo "Column 'bed_type_category' added to 'wards' table successfully.<br>";

    // Set existing wards to 'general_public' as default or based on some logic if available
    // For now, we'll assume existing beds are for the general public unless explicitly set otherwise.
    $update_sql = "UPDATE wards SET bed_type_category = 'general_public' WHERE bed_type_category IS NULL;";
    if ($conn->query($update_sql) === TRUE) {
        echo "Existing wards updated to 'general_public' bed type category.";
    } else {
        echo "Error updating existing wards: " . $conn->error;
    }

} else {
    echo "Error adding column 'bed_type_category': " . $conn->error;
}

$conn->close();
?>