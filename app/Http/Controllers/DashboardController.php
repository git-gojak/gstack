<?php

namespace App\Http\Controllers;

use App\Support\DataContoh;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard.index', DataContoh::dasbor());
    }
}
