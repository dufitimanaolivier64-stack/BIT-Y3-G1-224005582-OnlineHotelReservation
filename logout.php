<?php

session_start();

// Destroy all session data
session_unset();
session_destroy();

// Return to the public home page
header("Location: index.php");
exit();

?>