@extends('layouts.admin')
@section('title', 'Enquiry #'.$enquiry->id)
@section('content')
<div class="page-head"><h1>Enquiry #{{ $enquiry->id }}</h1>
    <a class="btn btn-light" href="{{ route('admin.enquiries.index') }}"><x-icon name="arrow-left" size="16"/> All enquiries</a></div>

<div class="grid" style="grid-template-columns:minmax(0,3fr) minmax(260px,2fr);align-items:start">
    <div>
        <div class="card mb">
            <div class="card-head"><h3><x-icon name="user" size="18"/> Customer details</h3><span class="badge badge-{{ $enquiry->status }}">{{ \App\Models\Enquiry::STATUSES[$enquiry->status] ?? $enquiry->status }}</span></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>Name</dt><dd>{{ $enquiry->name }}</dd>
                    <dt>Email</dt><dd><a href="mailto:{{ $enquiry->email }}?subject={{ rawurlencode('Re: your enquiry for '.$enquiry->product_name) }}">{{ $enquiry->email }}</a></dd>
                    <dt>Phone</dt><dd><a href="tel:{{ $enquiry->phone }}">{{ $enquiry->phone }}</a></dd>
                    <dt>Quantity</dt><dd>{{ $enquiry->quantity }}</dd>
                    <dt>Received</dt><dd>{{ $enquiry->created_at->format('d M Y, h:i A') }} <span class="muted small">({{ $enquiry->created_at->diffForHumans() }})</span></dd>
                    <dt>Message</dt><dd class="prose">{{ $enquiry->message ?: '—' }}</dd>
                </dl>
                <div class="contact-btns">
                    <a class="btn btn-sm" href="tel:{{ $enquiry->phone }}"><x-icon name="phone" size="15"/> Call customer</a>
                    <a class="btn btn-light btn-sm" href="mailto:{{ $enquiry->email }}?subject={{ rawurlencode('Re: your enquiry for '.$enquiry->product_name) }}"><x-icon name="mail" size="15"/> Send email</a>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-head"><h3><x-icon name="package" size="18"/> Product</h3></div>
            <div class="card-body flex">
                @if ($enquiry->product)
                    @if ($enquiry->product->image)<img class="thumb" src="{{ $enquiry->product->imageUrl() }}" alt="">@else @include('partials.placeholder', ['text' => $enquiry->product->name, 'class' => 'thumb']) @endif
                    <div>
                        <strong>{{ $enquiry->product->name }}</strong>
                        <div class="muted small">{{ $enquiry->product->category?->name }} · @if ($enquiry->product->price !== null){{ money($enquiry->product->displayPrice()) }}@else Price on request @endif</div>
                        <div class="small"><a href="{{ route('product.show', $enquiry->product) }}" target="_blank">View on store</a> · <a href="{{ route('admin.products.edit', $enquiry->product) }}"><x-icon name="edit" size="14"/> Edit</a></div>
                    </div>
                @else
                    <div><strong>{{ $enquiry->product_name }}</strong><div class="muted small">This product has since been deleted.</div></div>
                @endif
            </div>
            @if (auth()->user()->isAdmin() && $enquiry->vendor)
                <div class="card-body" style="border-top:1px solid var(--line)">
                    <dl class="dl"><dt>Vendor</dt><dd>{{ $enquiry->vendor->displayName() }}<div class="muted small">{{ $enquiry->vendor->email }} · {{ $enquiry->vendor->phone }}</div></dd></dl>
                </div>
            @endif
        </div>
    </div>

    <div>
        <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}" class="card mb">
            @csrf @method('PUT')
            <div class="card-head"><h3><x-icon name="check" size="18"/> Follow-up</h3></div>
            <div class="card-body">
                <div class="field"><label>Status</label>
                    <select name="status">
                        @foreach (\App\Models\Enquiry::STATUSES as $key => $label)<option value="{{ $key }}" @selected($enquiry->status === $key)>{{ $label }}</option>@endforeach
                    </select></div>
                <div class="field"><label>Internal note</label>
                    <textarea name="admin_note" placeholder="Called customer, sent quote…">{{ old('admin_note', $enquiry->admin_note) }}</textarea></div>
                <button class="btn btn-block"><x-icon name="check" size="16"/> Save follow-up</button>
            </div>
        </form>
        <form method="POST" action="{{ route('admin.enquiries.destroy', $enquiry) }}" onsubmit="return confirm('Delete this enquiry?')">
            @csrf @method('DELETE')
            <button class="btn btn-danger btn-block"><x-icon name="trash" size="16"/> Delete enquiry</button>
        </form>
    </div>
</div>
@endsection
