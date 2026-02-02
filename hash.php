<?php
// Replace "NewStrongPassword123" with the password you want for admin
$password = "NewStrongPassword123";

// Generate hash
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Use this hash to update your admin password:<br>";
echo "<strong>$hash</strong>";
