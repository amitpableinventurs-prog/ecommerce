@extends('layouts.admin')
@section('title', 'Contact messages')
@section('content')
<div class="page-head"><div><h1>Contact messages</h1><p>Messages sent from the storefront's Contact Us page.</p></div></div>

<form class="filters" method="GET">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email, phone, subject…">
    <select name="status"><option value="">All messages</option><option value="unread" @selected(request('status') === 'unread')>Unread</option></select>
    <button class="btn btn-light"><x-icon name="filter" size="16"/> Filter</button>
    @if (request()->hasAny(['q', 'status']))<a class="btn btn-light" href="{{ route('admin.messages.index') }}">Reset</a>@endif
</form>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date</th><th>From</th><th>Phone</th><th>Subject</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($messages as $m)
                <tr>
                    <td class="small nowrap">{{ $m->created_at->format('d M Y') }}<div class="muted">{{ $m->created_at->format('h:i A') }}</div></td>
                    <td><div class="customer"><span class="avatar">{{ mb_strtoupper(mb_substr($m->name, 0, 1)) }}</span><div><strong>{{ $m->name }}</strong><div class="small"><a href="mailto:{{ $m->email }}">{{ $m->email }}</a></div></div></div></td>
                    <td class="nowrap">@if ($m->phone)<a href="tel:{{ $m->phone }}">{{ $m->phone }}</a>@else<span class="muted">—</span>@endif</td>
                    <td style="min-width:200px">@if ($m->subject)<strong>{{ $m->subject }}</strong>@endif<div class="muted small">{{ Str::limit($m->message, 90) }}</div></td>
                    <td>@if ($m->read_at)<span class="badge badge-closed">Read</span>@else<span class="badge badge-new">New</span>@endif</td>
                    <td class="text-right"><a class="btn btn-light btn-sm" href="{{ route('admin.messages.show', $m) }}"><x-icon name="eye" size="14"/> Open</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty"><x-icon name="mail" size="40"/>No messages yet. They'll appear here when customers use the Contact Us page.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
{{ $messages->links() }}
@endsection
