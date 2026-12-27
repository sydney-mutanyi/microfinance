<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;
use Illuminate\Support\Facades\Auth;

class UserDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $client = $user->phone
            ? Client::with(['loans', 'deposits'])->where('phone', $user->phone)->first()
            : null;

        if (!$client) {
            return view('portal.no_record', compact('user'));
        }

        return view('portal.dashboard', compact('client'));
    }
}
