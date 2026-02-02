<?php
declare(strict_types=1);

require __DIR__ . "/../config/db.php";

if (session_status() === PHP_SESSION_NONE) session_start();

/* ===================== ADMIN ONLY ===================== */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

/* ===================== UPLOAD DIRECTORY ===================== */
$uploadDir = __DIR__ . "/uploads/"; // ensure folder exists
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

try {
    $conn->beginTransaction();

    /* ===================== HANDLE USD → LD RATE ===================== */
    if (isset($_POST['usd_to_ld'])) {
        $newRate = (float)$_POST['usd_to_ld'];

        // Fetch current rate to store as old rate if not already stored
        $stmt = $conn->prepare("SELECT value FROM settings WHERE key_name='usd_to_ld'");
        $stmt->execute();
        $currentRate = (float)($stmt->fetchColumn() ?: 185);

        // Save old rate only if it doesn't exist
        $stmt = $conn->prepare("SELECT COUNT(*) FROM settings WHERE key_name='old_usd_to_ld'");
        $stmt->execute();
        $oldRateExists = (int)$stmt->fetchColumn() > 0;

        if (!$oldRateExists) {
            $stmt = $conn->prepare("
                INSERT INTO settings (key_name, value) VALUES ('old_usd_to_ld', :value)
                ON DUPLICATE KEY UPDATE value=value
            ");
            $stmt->execute([':value' => $currentRate]);
        }

        // Update the current rate
        $stmt = $conn->prepare("
            INSERT INTO settings (key_name, value) VALUES ('usd_to_ld', :value)
            ON DUPLICATE KEY UPDATE value = :value
        ");
        $stmt->execute([':value' => $newRate]);
    }

    /* ===================== TEXT SETTINGS ===================== */
    $allowedSettings = [
        'system_name',
        'store_tagline',
        'store_address',
        'store_whatsapp',
        'store_cell_numbers',
        'developed_by'
    ];

    foreach ($allowedSettings as $key) {
        if (isset($_POST[$key])) {
            $value = trim($_POST[$key]);
            $stmt = $conn->prepare("
                INSERT INTO settings (key_name, value) 
                VALUES (:key_name, :value)
                ON DUPLICATE KEY UPDATE value = :value
            ");
            $stmt->execute([':key_name' => $key, ':value' => $value]);
        }
    }

    /* ===================== FILE UPLOADS ===================== */
    $uploadFields = [
        'logo' => 'store_logo',
        'signature' => 'authorized_signature'
    ];

    foreach ($uploadFields as $inputName => $dbKey) {
        if (!empty($_FILES[$inputName]['name']) && $_FILES[$inputName]['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES[$inputName];
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = $dbKey . '_' . time() . '.' . $ext;
            $target = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $target)) {
                $stmt = $conn->prepare("
                    INSERT INTO settings (key_name, value) 
                    VALUES (:key_name, :value)
                    ON DUPLICATE KEY UPDATE value = :value
                ");
                $stmt->execute([
                    ':key_name' => $dbKey,
                    ':value' => 'admin/uploads/' . $filename
                ]);
            }
        }
    }

    $conn->commit();

    $_SESSION['flash_success'] = "Settings updated successfully!";
    header("Location: settings.php");
    exit;

} catch (PDOException $e) {
    $conn->rollBack();
    die("Error updating settings: " . $e->getMessage());
}
