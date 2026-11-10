<?php

namespace App\Http\Controllers;

/** The user guide; each section shows only to people whose role uses it. */
class HelpController extends Controller
{
    public function __invoke()
    {
        return view('help');
    }
}
