<?php

namespace App\Http\Controllers\Memorandum;

use App\Http\Controllers\Controller;

class DisposisiController extends Controller
{
    public function masuk()
    {
        return view('memorandum.disposisi.masuk.index');
    }

    public function keluar()
    {
        return view('memorandum.disposisi.keluar.index');
    }
}
