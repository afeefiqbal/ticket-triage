<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(): View
    {
        return view('tickets.index', [
            'tickets' => Ticket::latest('id')->simplePaginate(25),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Ticket::create($request->validate([
            'customer_email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
        ]));

        return to_route('tickets.index')
            ->with('status', 'Ticket submitted. Refresh in a few seconds to see its triage.');
    }
}
