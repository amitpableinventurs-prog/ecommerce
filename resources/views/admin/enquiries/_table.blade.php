<div class="table-wrap">
    <table>
        <thead><tr><th>Date</th><th>Customer</th><th>Phone</th><th>Product</th>@if (auth()->user()->isAdmin() && empty($compact))<th>Vendor</th>@endif @if (empty($compact))<th>Qty</th>@endif<th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($enquiries as $enquiry)
            <tr>
                <td class="small nowrap">{{ $enquiry->created_at->format('d M Y') }}<div class="muted">{{ $enquiry->created_at->format('h:i A') }}</div></td>
                <td><div class="customer"><span class="avatar">{{ mb_strtoupper(mb_substr($enquiry->name, 0, 1)) }}</span><div><strong>{{ $enquiry->name }}</strong><div class="small"><a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a></div></div></div></td>
                <td class="nowrap"><a href="tel:{{ $enquiry->phone }}">{{ $enquiry->phone }}</a></td>
                <td style="min-width:160px">{{ $enquiry->product_name }}@unless ($enquiry->product)<div class="muted small">(product deleted)</div>@endunless</td>
                @if (auth()->user()->isAdmin() && empty($compact))<td>{{ $enquiry->vendor?->displayName() ?? '—' }}</td>@endif
                @if (empty($compact))<td>{{ $enquiry->quantity }}</td>@endif
                <td><span class="badge badge-{{ $enquiry->status }}">{{ \App\Models\Enquiry::STATUSES[$enquiry->status] ?? $enquiry->status }}</span></td>
                <td class="text-right"><a class="btn btn-light btn-sm" href="{{ route('admin.enquiries.show', $enquiry) }}"><x-icon name="eye" size="14"/> Open</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty"><x-icon name="inbox" size="40"/>No enquiries yet. They'll appear here when customers ask about a product.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
