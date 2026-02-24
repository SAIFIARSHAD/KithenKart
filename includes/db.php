<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'kitchenkart_db');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("
    <div style='font-family:sans-serif;padding:40px;text-align:center;
                background:#fef2f2;color:#dc2626;min-height:100vh'>
        <h2 style='margin-top:20vh'>❌ Database Connection Failed</h2>
        <p style='color:#64748b;margin-top:10px'>" 
        . mysqli_connect_error() . 
        "</p>
    </div>");
}
mysqli_set_charset($conn, 'utf8');
