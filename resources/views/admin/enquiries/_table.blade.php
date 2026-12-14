<div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th>Customer</th><th>Phone</th><th>Product</th>@if (auth()->user()->isAdmin())<th>Vendor</th>@endif<th>Qty</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($enquiries as $enquiry)
            <tr>
                <td class="small nowrap">{{ $enquiry->created_at->format('d M Y') }}<div class="muted">{{ $enquiry->created_at->format('h:i A') }}</div></td>
                <td><strong>{{ $enquiry->name }}</strong><div class="small"><a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a></div></td>
                <td><a href="tel:{{ $enquiry->phone }}">{{ $enquiry->phone }}</a></td>
                <td>{{ $enquiry->product_name }}@unless ($enquiry->product)<div class="muted small">(product deleted)</div>@endunless</td>
                @if (auth()->user()->isAdmin())<td>{{ $enquiry->vendor?->displayName() ?? '—' }}</td>@endif
                <td>{{ $enquiry->quantity }}</td>
                <td><span class="badge badge-{{ $enquiry->status }}">{{ \App\Models\Enquiry::STATUSES[$enquiry->status] ?? $enquiry->status }}</span></td>
                <td class="text-right"><a class="btn btn-light btn-sm" href="{{ route('admin.enquiries.show', $enquiry) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">No enquiries yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
