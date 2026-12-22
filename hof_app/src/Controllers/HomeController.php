<?php
declare(strict_types=1);

namespace Hof\Controllers;

use Hof\Core\Request;
use Hof\Core\Response;
use Hof\Core\View;
use Hof\Services\Period;
use Hof\Services\Settings;

final class HomeController
{
    public function index(Request $req): Response
    {
        return Response::html(View::render('public/home', [
            'title'  => 'Home of FIESTA',
            'state'  => Period::state(),
            'openAt' => Period::openAt(),
            'closeAt'=> Period::closeAt(),
        ]));
    }

    public function privacy(Request $req): Response
    {
        return Response::html(View::render('public/privacy', [
            'title'   => 'Polisi Privasi',
            'version' => Settings::get('privacy_version', 'v1'),
            'contact' => Settings::get('contact_email', ''),
        ]));
    }
}
