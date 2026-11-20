<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\TestMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AdminTestEmailController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:super_admin']);
    }

    public function index()
    {
        $mailConfig = [
            'default' => config('mail.default'),
            'host' => filled(config('mail.mailers.smtp.host')) ? 'Configured' : 'Not configured',
            'port' => config('mail.mailers.smtp.port'),
            'encryption' => config('mail.mailers.smtp.encryption'),
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
        ];

        return view('admin.test-email.index', compact('mailConfig'));
    }

    public function send(Request $request)
    {
        try {
            Mail::to(config('mail.from.address'))->send(new TestMail);
            $message = 'Test email sent successfully to '.config('mail.from.address');
            \Log::info('Test email sent successfully from admin panel');

            return back()->with('success', $message);
        } catch (\Throwable $e) {
            $message = 'Test email failed.';
            \Log::error('Test email failed from admin panel.');

            return back()->with('error', $message);
        }
    }
}
