<?php

namespace App\Http\Controllers;

use App\Models\BloodRequest;
use App\Models\Donor;
use App\Support\Shortages;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $requests = BloodRequest::listed()->open()->get()->sortBy(fn ($r) => [BloodRequest::WHEN[$r->needed][1], -$r->units])->values();

        return view('dashboard', [
            'shortages' => $table = Shortages::table(),
            'short' => collect($table)->flatMap(fn ($row) => collect($row['cells'])->filter(fn ($c) => $c['status'] === 'short')->map(fn ($c, $g) => ['region' => $row['region'], 'group' => $g, ...$c])->values()),
            'returning' => Shortages::returning(),
            'ready' => Donor::listed()->ready()->count(),
            'resting' => Donor::listed()->resting()->count(),
            'requests' => $requests,
        ]);
    }
}
