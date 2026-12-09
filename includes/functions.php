<?php
// includes/functions.php

// Start session if not started
function start_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Check if user is logged in, otherwise redirect
function require_login()
{
    start_session();
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Generate CSRF Token
function generate_csrf()
{
    start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF Token (call this on POST requests)
function verify_csrf($token)
{
    start_session();
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        die("CSRF validation failed. Unauthorized request.");
    }
}

// Flash Messages (Professional alerts)
function set_flash($type, $message)
{
    start_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function display_flash()
{
    start_session();
    if (isset($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'];
        $msg = $_SESSION['flash']['message'];
        echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                {$msg}
                <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
              </div>";
        unset($_SESSION['flash']);
    }
}
