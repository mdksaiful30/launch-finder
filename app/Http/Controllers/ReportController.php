<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
            'reporter_name' => ['nullable', 'string', 'max:120'],
            'reporter_phone' => ['nullable', 'string', 'max:40'],
            'page_url' => ['nullable', 'string', 'max:255'],
            'website' => ['prohibited'], // honeypot
        ], [], ['subject' => 'বিষয়', 'message' => 'বিস্তারিত']);

        unset($data['website']);
        Report::create($data + ['status' => 'new']);

        return back()->with('status', 'ধন্যবাদ! আপনার তথ্য অ্যাডমিনের কাছে পাঠানো হয়েছে।');
    }
}
