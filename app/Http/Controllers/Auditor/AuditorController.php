<?php

namespace App\Http\Controllers\Auditor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AuditorController extends Controller
{
    public function index(){
        return Inertia::render('Auditor/Dashboard');
    }
}
