@extends('layouts.front')
@section('title', 'Vendors')
@section('content')
<section class="page-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> <x-icon name="chevron-right" size="14"/> <span>Vendors</span></div>
        <h1>Our verified vendors</h1>
        <p class="muted" style="margin:0;max-width:620px">Every product on {{ config('shop.name') }} is listed by one of these trusted sellers. Visit a store to see everything they offer.</p>
    </div>
</section>
<div class="container section" style="padding-top:44px">
    @if ($vendors->isEmpty())
        <div class="empty"><x-icon name="store" size="48"/><p>No vendors yet.</p></div>
    @else
        <div class="vendor-grid">@foreach ($vendors as $vendor)@include('front._vendor-card')@endforeach</div>
        {{ $vendors->links() }}
    @endif
</div>
@endsection
