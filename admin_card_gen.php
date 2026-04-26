<?php
session_start();  // Start the session

// Check if the admin is logged in
if (!isset($_SESSION['admin_logged_in']) || !$_SESSION['admin_logged_in']) {
    header("Location: login.php");  // Redirect to login page if not logged in
    exit();
}

// Your card generation code goes here
// Example: The form to generate card codes
echo '<h2>Card Code Generation</h2>';
echo '<form method="POST" action="admin_card_gen.php">';
echo 'Value: <input type="number" name="value" required>';
echo 'Number of codes: <input type="number" name="num_codes" required>';
echo '<input type="submit" value="Generate">';
echo '</form>';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $value = $_POST['value'];
    $num_codes = $_POST['num_codes'];

    // Here, you'd generate the card codes and save them to the database
    // Assuming you have database logic here
    echo "Generated $num_codes card codes with value $value.";
}
?>
