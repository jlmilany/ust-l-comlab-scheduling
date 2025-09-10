<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();

// Allow access for ADMIN, DEAN, and PROGRAM_CHAIRPERSON roles
$allowedRoles = ['ADMIN', 'DEAN', 'PROGRAM_CHAIRPERSON'];
if (!in_array($_SESSION['role'], $allowedRoles)) {
    header("Location: ../unauthorized.php");
    exit();
}

// Check if action and ID are provided
if (!isset($_GET['action']) || !isset($_GET['id'])) {
    $_SESSION['error'] = "Invalid request. Missing parameters.";
    header("Location: lab_reservations.php");
    exit();
}

$action = $_GET['action'];
$reservationId = intval($_GET['id']);

// Validate action
if (!in_array($action, ['approve', 'reject'])) {
    $_SESSION['error'] = "Invalid action specified.";
    header("Location: lab_reservations.php");
    exit();
}

// Verify reservation exists and is pending
try {
    $stmt = $pdo->prepare("SELECT * FROM lab_reservations WHERE id = ? AND status = 'Pending'");
    $stmt->execute([$reservationId]);
    $reservation = $stmt->fetch();
    
    if (!$reservation) {
        $_SESSION['error'] = "Reservation not found or already processed.";
        header("Location: lab_reservations.php");
        exit();
    }
    
    // Process the action
    $newStatus = ($action === 'approve') ? 'Approved' : 'Rejected';
    
    // Update reservation status
    $stmt = $pdo->prepare("UPDATE lab_reservations SET status = ? WHERE id = ?");
    $stmt->execute([$newStatus, $reservationId]);
    
    // Set success message
    $actionText = ($action === 'approve') ? 'approved' : 'rejected';
    $_SESSION['success'] = "Reservation successfully {$actionText}.";
    
    // Log the action
    $logAction = ($action === 'approve') ? 'APPROVE_RESERVATION' : 'REJECT_RESERVATION';
    $stmt = $pdo->prepare("INSERT INTO system_logs (user_id, action, description, created_at) 
                          VALUES (?, ?, ?, NOW())");
    $stmt->execute([
        $_SESSION['user_id'],
        $logAction,
        "Reservation ID {$reservationId} was {$actionText} by {$_SESSION['username']}"
    ]);
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

// Redirect back to reservations page
header("Location: lab_reservations.php?status=Pending");
exit();
?>