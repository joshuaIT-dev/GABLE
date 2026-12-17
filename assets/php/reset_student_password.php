
<?php

require_once __DIR__ . '/../../gable-private/config.php';

$newPassword = 'demo123';
$studentNumber = 20230001;

$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

// Direct database connection; does not invoke the application session guard.
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    exit("Database connection failed.");
}

$conn->set_charset('utf8mb4');

$stmt = $conn->prepare(
    "UPDATE student SET password = ? WHERE student_number = ?"
);

$stmt->bind_param("si", $hashedPassword, $studentNumber);

if (!$stmt->execute()) {
    echo "Database update failed.";
} elseif ($stmt->affected_rows > 0) {
    echo "Student password successfully updated!";
} else {
    echo "No record changed. Check whether the student exists or already has this password.";
}

$stmt->close();
$conn->close();

?>
