@extends('layouts.admin')
@section('title', 'Message #'.$message->id)
@section('content')
<div class="page-head"><h1>Message #{{ $message->id }}</h1>
    <a class="btn btn-light" href="{{ route('admin.messages.index') }}"><x-icon name="arrow-left" size="16"/> All messages</a></div>

<div class="grid" style="grid-template-columns:minmax(0,3fr) minmax(260px,2fr);align-items:start">
    <div class="card">
        <div class="card-head"><h3><x-icon name="mail" size="18"/> {{ $message->subject ?: 'No subject' }}</h3></div>
        <div class="card-body">
            <dl class="dl">
                <dt>Name</dt><dd>{{ $message->name }}</dd>
                <dt>Email</dt><dd><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd>
                <dt>Phone</dt><dd>@if ($message->phone)<a href="tel:{{ $message->phone }}">{{ $message->phone }}</a>@else — @endif</dd>
                <dt>Received</dt><dd>{{ $message->created_at->format('d M Y, h:i A') }} <span class="muted small">({{ $message->created_at->diffForHumans() }})</span></dd>
                <dt>Message</dt><dd class="prose" style="white-space:pre-line">{{ $message->message }}</dd>
            </dl>
            <div class="contact-btns">
                <a class="btn btn-sm" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'your message to '.config('shop.name'))) }}"><x-icon name="mail" size="15"/> Reply by email</a>
                @if ($message->phone)<a class="btn btn-light btn-sm" href="tel:{{ $message->phone }}"><x-icon name="phone" size="15"/> Call</a>@endif
            </div>
        </div>
    </div>
    <div>
        <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" onsubmit="return confirm('Delete this message?')">
            @csrf @method('DELETE')
            <button class="btn btn-danger btn-block"><x-icon name="trash" size="16"/> Delete message</button>
        </form>
    </div>
</div>
@endsection
