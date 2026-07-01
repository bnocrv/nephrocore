<?php

namespace App\Modules\InsuranceBilling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\InsuranceBilling\Models\TissVersion;

class TissVersionController extends Controller
{
    public function index()
    {
        return view('pages.insurance-billing.tiss-versions.index', ['versions' => TissVersion::query()->latest()->get()]);
    }
}
