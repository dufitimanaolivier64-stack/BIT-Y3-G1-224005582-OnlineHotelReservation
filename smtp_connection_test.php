<?php

header("Content-Type: text/plain");

$host = "smtp.gmail.com";
$port = 587;
$timeout = 10;

echo "Testing connection to Gmail SMTP...\n";
echo "Host: " . $host . "\n";
echo "Port: " . $port . "\n\n";

$connection = fsockopen(
    $host,
    $port,
    $errno,
    $errstr,
    $timeout
);

if ($connection) {

    echo "SUCCESS\n";
    echo "PHP can connect to Gmail SMTP on port 587.\n";

    fclose($connection);

} else {

    echo "FAILED\n";
    echo "Error number: " . $errno . "\n";
    echo "Error message: " . $errstr . "\n";

}