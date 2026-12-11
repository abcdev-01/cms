<?php

namespace App\Controllers;

use App\Core\Controller;

class PageController extends Controller
{
    public function privacy()
    {
        $this->view('pages/privacy', [
            'page_title' => 'Privacy Policy',
            'active_page' => 'privacy'
        ]);
    }

    public function terms()
    {
        $this->view('pages/terms', [
            'page_title' => 'Terms of Service',
            'active_page' => 'terms'
        ]);
    }

    public function support()
    {
        $this->view('pages/support', [
            'page_title' => 'Support',
            'active_page' => 'support'
        ]);
    }
}
