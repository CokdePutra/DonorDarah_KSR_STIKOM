<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class QrController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('user.qr', ['user' => $request->user()]);
    }
}
