<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ClientPasswordController extends Controller
{
    /**
     * Give a client a new temporary portal password, creating the login if the
     * client does not have one yet. Clients and logins are matched by phone.
     */
    public function store(Client $client)
    {
        $user = User::where('phone', $client->phone)->first();

        if ($user && $user->role !== 'user') {
            return redirect()->back()->with('error', 'This phone number belongs to a staff account. Change that password under Employees.');
        }

        $temporaryPassword = Str::password(10, symbols: false);

        DB::transaction(function () use (&$user, $client, $temporaryPassword) {
            $user ??= new User([
                'name' => trim($client->name . ' ' . $client->lname),
                'phone' => $client->phone,
                // An email already used by another login is left out; the client signs in by phone
                'email' => User::where('email', $client->email)->exists() ? null : $client->email,
                'role' => 'user',
            ]);

            $user->password = Hash::make($temporaryPassword);
            $user->setRememberToken(Str::random(60));
            $user->save();

            // Sign out anyone still using the old password
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
        });

        Log::info('Client portal password reset', ['client_id' => $client->id, 'user_id' => $user->id, 'by' => auth()->id()]);

        return redirect()->back()->with('success', "New portal login for {$user->name}: {$user->phone} / temporary password: {$temporaryPassword} (shown only once, give it to the client).");
    }
}
