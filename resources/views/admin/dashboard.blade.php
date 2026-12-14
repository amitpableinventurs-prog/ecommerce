@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="page-head"><h1>Dashboard</h1>
    <a class="btn" href="{{ route('admin.products.create') }}">+ Add Product</a></div>

<div class="stats">
    <div class="card stat"><div class="num">{{ $stats['products'] }}</div><div class="label">Products ({{ $stats['active_products'] }} active)</div></div>
    <div class="card stat"><div class="num">{{ $stats['enquiries'] }}</div><div class="label">Total enquiries</div></div>
    <div class="card stat"><div class="num" style="color:var(--brand)">{{ $stats['new_enquiries'] }}</div><div class="label">New enquiries</div></div>
    @isset($stats['vendors'])
        <div class="card stat"><div class="num">{{ $stats['vendors'] }}</div><div class="label">Vendors</div></div>
        <div class="card stat"><div class="num">{{ $stats['categories'] }}</div><div class="label">Categories</div></div>
    @endisset
</div>

<div class="card">
    <div class="card-head"><h3>Latest enquiries</h3><a href="{{ route('admin.enquiries.index') }}" class="small">View all →</a></div>
    @include('admin.enquiries._table', ['enquiries' => $latestEnquiries])
</div>
@endsection
