<?php
// public/logout.php

// Ensure session management and functions are loaded before auth.php
require_once __DIR__ . '/../config/database.php';             // 1. Database connection
require_once __DIR__ . '/../config/functions.php';             // 2. All general utility functions, including redirect() and set_feedback_message()
require_once __DIR__ . '/../includes/session_management.php';  // 3. Session management (starts the session)
require_once __DIR__ . '/../config/auth.php';                  // 4. Authentication functions (can now safely use redirect() and set_feedback_message())

logout(); // Call the logout function
?>