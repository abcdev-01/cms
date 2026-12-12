<?php

namespace App\Config;

// Copy this file to MailConfig.php and fill in your real values
class MailConfig
{
    public const HOST = 'smtp.gmail.com';
    public const PORT = 587;
    public const USERNAME = 'your-email@gmail.com';
    public const PASSWORD = 'your-gmail-app-password';
    public const FROM_NAME = 'TaskFlow';
    public const ENCRYPTION = 'tls';
}
