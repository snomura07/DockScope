<?php

namespace App\Http\Controllers;

use App\Services\DockerTopologyService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DockerTopologyService $dockerTopologyService): View
    {
        return view('dashboard.index', [
            'snapshot' => $dockerTopologyService->snapshot(),
        ]);
    }
}
