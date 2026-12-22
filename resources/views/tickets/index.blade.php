<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light; --line: #d9dee5; --muted: #566273; --accent: #0050d0; }
        * { box-sizing: border-box; }
        body { margin: 0 auto; max-width: 1100px; padding: 2rem 1rem; font: 16px/1.5 system-ui, sans-serif; color: #17202c; background: #fff; }
        h1 { margin: 0 0 1.5rem; font-size: 1.6rem; }
        h2 { margin: 2.5rem 0 .75rem; font-size: 1.15rem; }
        form { display: grid; gap: 1rem; max-width: 36rem; }
        label { display: grid; gap: .25rem; font-weight: 600; }
        input, textarea { width: 100%; padding: .5rem .65rem; font: inherit; border: 1px solid #8a95a5; border-radius: 4px; }
        button { justify-self: start; padding: .55rem 1.1rem; font: inherit; font-weight: 600; color: #fff; background: var(--accent); border: 0; border-radius: 4px; cursor: pointer; }
        :focus-visible { outline: 3px solid #7fb0ff; outline-offset: 1px; }
        .error { font-weight: 400; color: #b3261e; }
        .status { padding: .65rem .9rem; background: #e7f4ea; border-radius: 4px; }
        .scroll { overflow-x: auto; }
        table { width: 100%; min-width: 720px; border-collapse: collapse; }
        th, td { padding: .65rem .75rem .65rem 0; text-align: left; vertical-align: top; border-bottom: 1px solid var(--line); }
        th { font-size: .875rem; color: var(--muted); }
        .nowrap { white-space: nowrap; }
        .muted { color: var(--muted); }
        .email { font-size: .875rem; color: var(--muted); }
        .high, .urgent, .review { font-weight: 600; color: #b3261e; }
        nav { display: flex; gap: 1rem; margin-top: 1rem; }
        a { color: var(--accent); }
    </style>
</head>
<body>
    <h1>{{ config('app.name') }}</h1>

    @if (session('status'))
        <p class="status" role="status">{{ session('status') }}</p>
    @endif

    <h2>Submit a test ticket</h2>
    <form method="POST" action="{{ route('tickets.store') }}">
        @csrf
        <label>
            Customer email
            <input type="email" name="customer_email" value="{{ old('customer_email') }}" maxlength="255" required>
            @error('customer_email') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label>
            Subject
            <input name="subject" value="{{ old('subject') }}" maxlength="255" required>
            @error('subject') <span class="error">{{ $message }}</span> @enderror
        </label>
        <label>
            Message
            <textarea name="body" rows="5" maxlength="10000" required>{{ old('body') }}</textarea>
            @error('body') <span class="error">{{ $message }}</span> @enderror
        </label>
        <button>Submit ticket</button>
    </form>

    <h2>Tickets</h2>
    @if ($tickets->isEmpty())
        <p class="muted">No tickets yet. Submit one above, or run <code>php artisan tickets:seed-samples</code>.</p>
    @else
        <div class="scroll">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Ticket</th>
                        <th scope="col">Category</th>
                        <th scope="col">Priority</th>
                        <th scope="col">AI summary</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tickets as $ticket)
                        <tr>
                            <td>
                                {{ $ticket->subject }}
                                <div class="email">{{ $ticket->customer_email }}</div>
                            </td>
                            @if ($ticket->triaged_at)
                                <td class="nowrap">{{ $ticket->category->label() }}</td>
                                <td class="{{ $ticket->priority->value }}">{{ $ticket->priority->value }}</td>
                                <td>{{ $ticket->ai_summary }}</td>
                            @elseif ($ticket->needs_review)
                                <td colspan="3" class="review">Needs manual review</td>
                            @else
                                <td colspan="3" class="muted">Waiting for triage</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <nav aria-label="Pages">
                @if ($tickets->previousPageUrl()) <a href="{{ $tickets->previousPageUrl() }}">Newer</a> @endif
                @if ($tickets->nextPageUrl()) <a href="{{ $tickets->nextPageUrl() }}">Older</a> @endif
            </nav>
        @endif
    @endif
</body>
</html>
