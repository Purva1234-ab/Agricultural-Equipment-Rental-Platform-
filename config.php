<?php
// --- CONFIGURATION AND SESSION START ---

// Set the session lifetime to 24 hours
ini_set('session.gc_maxlifetime', 86400);
session_set_cookie_params(86400);

// Start the session
session_start();

// Include the database connection
require 'db.php';
?>