<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SystemController extends Controller
{
    /**
     * Landing page for the super_admin (IT/vendor-level) account.
     *
     * Deliberately minimal — super_admin is for backend maintenance and
     * emergency access, not day-to-day operations. Extend with actual
     * tools as needed (log viewers, cache controls, DB inspection).
     */
    public function index(): View
    {
        return view('system.index');
    }
}