<?php

namespace App\Http\Controllers;

use App\Services\OperationsOverview;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    public function __invoke(OperationsOverview $overview): Response
    {
        return Inertia::render('dashboard', $overview->metrics());
    }
}
