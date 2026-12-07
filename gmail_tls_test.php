<?php

header("Content-Type: text/plain");

$host = "smtp.gmail.com";
$port = 587;

echo "Testing Gmail SMTP connection...\n";
echo "Host: " . $host . "\n";
echo "Port: " . $port . "\n\n";

$socket = fsockopen(
    $host,
    $port,
    $errno,
    $errstr,
    15
);

if (!$socket) {

    echo "CONNECTION FAILED\n";
    echo "Error number: " . $errno . "\n";
    echo "Error message: " . $errstr . "\n";

    exit;
}

echo "TCP connection SUCCESS.\n\n";

/*
|--------------------------------------------------------------------------
| Read Gmail's greeting
|--------------------------------------------------------------------------
*/

$greeting = fgets($socket, 1024);

echo "Gmail greeting:\n";
echo $greeting . "\n";

/*
|--------------------------------------------------------------------------
| Send EHLO
|--------------------------------------------------------------------------
*/

$result = fwrite(
    $socket,
    "EHLO localhost\r\n"
);

if ($result === false) {

    echo "EHLO SEND FAILED.\n";

    fclose($socket);

    exit;
}

echo "EHLO sent successfully.\n\n";

/*
|--------------------------------------------------------------------------
| Read Gmail response
|--------------------------------------------------------------------------
*/

$response = "";

while (!feof($socket)) {

    $line = fgets($socket, 1024);

    if ($line === false) {
        break;
    }

    $response .= $line;

    if (
        strlen($line) >= 4 &&
        $line[3] === " "
    ) {
        break;
    }
}

echo "Gmail EHLO response:\n";
echo $response . "\n";

/*
|--------------------------------------------------------------------------
| Close
|--------------------------------------------------------------------------
*/

fwrite(
    $socket,
    "QUIT\r\n"
);

fclose($socket);

echo "Test completed.\n";