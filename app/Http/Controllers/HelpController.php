<?php

namespace App\Http\Controllers;

use Inertia\Response;

/**
 * Page d'aide : gestes, raccourcis clavier et accessibilité.
 */
class HelpController extends Controller
{
    public function __invoke(): Response
    {
        return inertia('help');
    }
}
