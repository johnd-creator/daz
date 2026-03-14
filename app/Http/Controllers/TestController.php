<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class TestController extends Controller
{
    public function parameters()
    {
        return Inertia::render('Parameters');
    }

    public function testInertia()
    {
        return Inertia::render('Parameters', [
            'test' => 'data',
        ]);
    }

    public function testPlain()
    {
        return response()->json([
            'message' => 'Test OK',
            'parameters' => \App\Models\Parameter::count(),
        ]);
    }
}
