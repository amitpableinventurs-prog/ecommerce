@extends('layouts.front')
@section('title', 'Vendors')
@section('content')
<div class="container section">
    <h1>Our vendors</h1>
    <p class="muted">Every product on {{ config('shop.name') }} is listed by one of these sellers.</p>
    @if ($vendors->isEmpty())
        <div class="card empty">No vendors yet.</div>
    @else
        <div class="vendor-grid">@foreach ($vendors as $vendor)@include('front._vendor-card')@endforeach</div>
        {{ $vendors->links() }}
    @endif
</div>
@endsection
