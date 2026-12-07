<?php

header("Content-Type: text/plain");

echo "PHP VERSION\n";
echo "------------\n";
echo PHP_VERSION . "\n\n";

echo "PHP INI FILE\n";
echo "------------\n";
echo php_ini_loaded_file() . "\n\n";

echo "SERVER API\n";
echo "----------\n";
echo php_sapi_name() . "\n\n";

echo "OPENSSL CONFIG\n";
echo "--------------\n";
echo getenv("OPENSSL_CONF") . "\n\n";

echo "OPENSSL VERSION\n";
echo "---------------\n";

if (defined("OPENSSL_VERSION_TEXT")) {
    echo OPENSSL_VERSION_TEXT . "\n";
} else {
    echo "Not available\n";
}

echo "\nOPENSSL SUPPORT\n";
echo "---------------\n";

echo extension_loaded("openssl")
    ? "Enabled\n"
    : "Disabled\n";

?>