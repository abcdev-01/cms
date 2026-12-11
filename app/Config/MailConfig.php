<?php

namespace App\Config;

class MailConfig
{
    public const HOST = 'smtp.gmail.com';
    public const PORT = 587;
    public const USERNAME = 'your-email@gmail.com';     // <-- change this
    public const PASSWORD = 'your-app-password';        // <-- change this
    public const FROM_NAME = 'TaskFlow';
    public const ENCRYPTION = 'tls';
}
