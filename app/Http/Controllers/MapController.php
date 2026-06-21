<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MapController extends Controller
{
    public function index()
    {
        // Mengembalikan tampilan halaman peta
        return view('map');
    }
}