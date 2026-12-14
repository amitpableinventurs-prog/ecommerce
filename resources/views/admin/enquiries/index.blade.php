@extends('layouts.admin')
@section('title', 'Enquiries')
@section('content')
<div class="page-head"><h1>Enquiries</h1>
    <a class="btn btn-light" href="{{ route('admin.enquiries.export', request()->query()) }}">⬇ Export CSV</a></div>

<form class="filters" method="GET">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email, phone, product…">
    <select name="status"><option value="">All statuses</option>
        @foreach (\App\Models\Enquiry::STATUSES as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach
    </select>
    @if ($vendors->isNotEmpty())
        <select name="vendor"><option value="">All vendors</option>
            @foreach ($vendors as $v)<option value="{{ $v->id }}" @selected(request('vendor') == $v->id)>{{ $v->displayName() }}</option>@endforeach
        </select>
    @endif
    <button class="btn btn-light">Filter</button>
    @if (request()->hasAny(['q', 'status', 'vendor']))<a class="btn btn-light" href="{{ route('admin.enquiries.index') }}">Reset</a>@endif
</form>

<div class="card">@include('admin.enquiries._table')</div>
{{ $enquiries->links() }}
@endsection
