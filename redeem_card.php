
<?php
session_start();

if (!isset($_SESSION['user_logged_in']) || !$_SESSION['user_logged_in']) {
    header("Location: login.php");
    exit();
}

include("configuration.php");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $card_code = trim($_POST['card_code']);
    
    $conn = mysqli_connect($_config['db_host'], $_config['db_user'], $_config['db_pass'], $_config['db_name'], $_config['db_port']);
    if (!$conn) {
        die("Database connection failed: " . mysqli_connect_error());
    }
    
    // Check if the card is valid and active
    $stmt = $conn->prepare("SELECT `value`, `status`, `expiration_date` FROM `card_codes` WHERE `code` = ? AND `status` = 'active'");
    $stmt->bind_param("s", $card_code);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($value, $status, $expiration_date);
        $stmt->fetch();
        
        // Check expiration date
        if ($expiration_date && strtotime($expiration_date) < time()) {
            echo "This card code has expired.";
        } else {
            // Update the user's balance and mark the card as used
            $stmt_update = $conn->prepare("UPDATE `users` SET `balance` = `balance` + ? WHERE `id` = ?");
            $stmt_update->bind_param("di", $value, $_SESSION['user_id']);
            $stmt_update->execute();
            $stmt_update->close();
            
            // Mark the card as used
            $stmt_mark_used = $conn->prepare("UPDATE `card_codes` SET `status` = 'used' WHERE `code` = ?");
            $stmt_mark_used->bind_param("s", $card_code);
            $stmt_mark_used->execute();
            $stmt_mark_used->close();
            
            echo "Recharge successful! Your balance has been updated.";
        }
    } else {
        echo "Invalid or already used card code.";
    }
    $stmt->close();
    mysqli_close($conn);
} else {
    echo '<form method="POST" action="">
            <label for="card_code">Enter card code:</label>
            <input type="text" id="card_code" name="card_code" required>
            <br>
            <input type="submit" value="Redeem Code">
          </form>';
}
?>
