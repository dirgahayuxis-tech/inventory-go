
<?php

$host = 'sql306.infinityfree.com';

$ip = gethostbyname($host);

if ($ip === $host) {
    exit("GAGAL: Hostname MySQL tidak ditemukan.");
}

$connection = @fsockopen($host, 3306, $errno, $errstr, 10);

if (!$connection) {
    exit("GAGAL: Server MySQL tidak dapat dijangkau.");
}

fclose($connection);

echo "BERHASIL: Server MySQL dapat dijangkau.";
