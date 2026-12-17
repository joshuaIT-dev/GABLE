
<?php

require_once __DIR__ . '/../../gable-private/config.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    exit("Database connection failed.");
}

$conn->set_charset('utf8mb4');

$password = password_hash('Demo@12345', PASSWORD_DEFAULT);

try {
    $conn->begin_transaction();

    // ADMIN
    $stmt = $conn->prepare("
        INSERT INTO admin
        (admin_number, institutional_email, first_name, last_name, college, password)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "isssss",
        $adminId,
        $adminEmail,
        $adminFirst,
        $adminLast,
        $college,
        $password
    );

    $stmt->execute();
    $stmt->close();

    // INSTRUCTOR
    $stmt = $conn->prepare("
        INSERT INTO instructor
        (instructor_number, institutional_email, first_name,
         last_name, college, program, password, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')
    ");

    $stmt->bind_param(
        "issssss",
        $instructorId,
        $instructorEmail,
        $instructorFirst,
        $instructorLast,
        $college,
        $program,
        $password
    );

    $stmt->execute();
    $stmt->close();

    // STUDENT
    $stmt = $conn->prepare("
        INSERT INTO student
        (student_number, institutional_email, first_name,
         last_name, college, program, year_level, block,
         password, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')
    ");

    $studentId = 90000003;
    $studentEmail = 'demo.student@gable.local';
    $studentFirst = 'Demo';
    $studentLast = 'Student';
    $yearLevel = 4;
    $block = 'Z';

    $stmt->bind_param(
        "isssssiss",
        $studentId,
        $studentEmail,
        $studentFirst,
        $studentLast,
        $college,
        $program,
        $yearLevel,
        $block,
        $password
    );

    $stmt->execute();
    $stmt->close();

    $conn->commit();

    echo "SUCCESS: All three demo accounts were created.";

} catch (Throwable $e) {

    $conn->rollback();

    echo "ERROR: " . htmlspecialchars($e->getMessage());

}

$conn->close();

?>
