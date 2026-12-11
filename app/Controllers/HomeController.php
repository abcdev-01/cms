<?php

namespace App\Controllers;

use App\Core\Controller;

class HomeController extends Controller
{
    public function index()
    {
        // If logged in, send to dashboard. If not, show landing page.
        if (isset($_SESSION['user_id'])) {
            $this->redirect('dashboard');
        }
        $this->view('home/index');
    }
}
