@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
@php $me = auth()->user(); @endphp
<div class="welcome">
    <div>
        <h1>Hello, {{ $me->name }} 👋</h1>
        <p>@if ($stats['new_enquiries'])You have <strong style="color:#fff">{{ $stats['new_enquiries'] }} new {{ Str::plural('enquiry', $stats['new_enquiries']) }}</strong> waiting for a reply.@else You're all caught up — no new enquiries right now.@endif</p>
    </div>
    <div class="flex wrap">
        <a class="btn btn-light" href="{{ route('admin.enquiries.index', ['status' => 'new']) }}"><x-icon name="inbox" size="16"/> View new enquiries</a>
        <a class="btn" href="{{ route('admin.products.create') }}"><x-icon name="plus" size="16"/> Add product</a>
    </div>
</div>

<div class="stats">
    <a href="{{ route('admin.products.index') }}" class="card stat"><span class="ic ic-violet"><x-icon name="package" size="24"/></span>
        <div><div class="num">{{ $stats['products'] }}</div><div class="label">Products · {{ $stats['active_products'] }} active</div></div></a>
    <a href="{{ route('admin.enquiries.index') }}" class="card stat"><span class="ic ic-sky"><x-icon name="inbox" size="24"/></span>
        <div><div class="num">{{ $stats['enquiries'] }}</div><div class="label">Total enquiries</div></div></a>
    <a href="{{ route('admin.enquiries.index', ['status' => 'new']) }}" class="card stat"><span class="ic ic-pink"><x-icon name="message" size="24"/></span>
        <div><div class="num">{{ $stats['new_enquiries'] }}</div><div class="label">New enquiries</div></div></a>
    @isset($stats['vendors'])
        <a href="{{ route('admin.vendors.index') }}" class="card stat"><span class="ic ic-teal"><x-icon name="users" size="24"/></span>
            <div><div class="num">{{ $stats['vendors'] }}</div><div class="label">Vendors</div></div></a>
        <a href="{{ route('admin.categories.index') }}" class="card stat"><span class="ic ic-amber"><x-icon name="layers" size="24"/></span>
            <div><div class="num">{{ $stats['categories'] }}</div><div class="label">Categories</div></div></a>
    @endisset
</div>

<div class="card">
        <div class="card-head"><h3><x-icon name="inbox" size="18"/> Latest enquiries</h3><a href="{{ route('admin.enquiries.index') }}" class="small">View all →</a></div>
        @include('admin.enquiries._table', ['enquiries' => $latestEnquiries])
    </div>
<div class="dash-grid">
        <div class="card">
            <div class="card-head"><h3><x-icon name="filter" size="18"/> Enquiries by status</h3></div>
            <div class="status-list">
                @foreach (\App\Models\Enquiry::STATUSES as $key => $label)
                    <a href="{{ route('admin.enquiries.index', ['status' => $key]) }}" class="status-row"><span class="badge badge-{{ $key }}">{{ $label }}</span><strong>{{ $statusCounts[$key] ?? 0 }}</strong></a>
                @endforeach
            </div>
        </div>
        <div class="card">
            <div class="card-head"><h3><x-icon name="trending" size="18"/> Most enquired products</h3></div>
            @if ($topProducts->isEmpty())
                <div class="empty small">No enquiries yet.</div>
            @else
                <ol class="rank">
                    @foreach ($topProducts as $i => $p)
                        <li>
                            <span class="n">{{ $i + 1 }}</span>
                            @if ($p->image)<img class="thumb" style="width:40px;height:40px" src="{{ $p->imageUrl() }}" alt="">@endif
                            <span class="grow"><strong>{{ $p->name }}</strong><span class="muted small">{{ $p->enquiries_count }} {{ Str::plural('enquiry', $p->enquiries_count) }}</span></span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
</div>
@endsection
