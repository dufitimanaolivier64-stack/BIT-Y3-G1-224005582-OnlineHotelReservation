<?php

header("Content-Type: text/plain");

$host = "smtp.gmail.com";
$port = 465;
$timeout = 10;

echo "Testing Gmail SMTP port 465...\n";
echo "Host: " . $host . "\n";
echo "Port: " . $port . "\n\n";

$ip = gethostbyname($host);

echo "Gmail IPv4 address: " . $ip . "\n\n";

$connection = fsockopen(
    $ip,
    $port,
    $errno,
    $errstr,
    $timeout
);

if ($connection) {

    echo "TCP CONNECTION SUCCESS.\n\n";

    stream_set_timeout($connection, 10);

    $response = fgets($connection, 2048);

    if ($response !== false) {

        echo "Server response:\n";
        echo $response;

    } else {

        echo "No server response received.\n";
    }

    fclose($connection);

} else {

    echo "TCP CONNECTION FAILED.\n";
    echo "Error number: " . $errno . "\n";
    echo "Error message: " . $errstr . "\n";
}

echo "\nTest completed.\n";

?>