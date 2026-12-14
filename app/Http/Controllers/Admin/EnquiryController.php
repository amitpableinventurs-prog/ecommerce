<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EnquiryController extends Controller
{
    public function index(Request $request)
    {
        $enquiries = $this->filtered($request)->with(['product', 'vendor'])->latest()->paginate(20)->withQueryString();

        return view('admin.enquiries.index', [
            'enquiries' => $enquiries,
            'vendors' => $request->user()->isAdmin() ? User::vendors()->orderBy('name')->get() : collect(),
        ]);
    }

    public function show(Request $request, Enquiry $enquiry)
    {
        $this->authorizeEnquiry($request, $enquiry);
        $enquiry->load(['product.category', 'vendor']);

        return view('admin.enquiries.show', compact('enquiry'));
    }

    public function update(Request $request, Enquiry $enquiry)
    {
        $this->authorizeEnquiry($request, $enquiry);

        $enquiry->update($request->validate([
            'status' => ['required', Rule::in(array_keys(Enquiry::STATUSES))],
            'admin_note' => ['nullable', 'string', 'max:5000'],
        ]));

        return back()->with('success', 'Enquiry updated.');
    }

    public function destroy(Request $request, Enquiry $enquiry)
    {
        $this->authorizeEnquiry($request, $enquiry);
        $enquiry->delete();

        return redirect()->route('admin.enquiries.index')->with('success', 'Enquiry deleted.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with(['vendor'])->latest();

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Date', 'Name', 'Email', 'Phone', 'Product', 'Vendor', 'Quantity', 'Message', 'Status', 'Note']);
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $e) {
                    fputcsv($out, array_map([$this, 'csvSafe'], [
                        $e->id, $e->created_at->format('Y-m-d H:i'), $e->name, $e->email, $e->phone,
                        $e->product_name, $e->vendor?->displayName(), $e->quantity, $e->message,
                        Enquiry::STATUSES[$e->status] ?? $e->status, $e->admin_note,
                    ]));
                }
            });
            fclose($out);
        }, 'enquiries-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /** Neutralise spreadsheet formula injection from customer-supplied text. */
    public function csvSafe($value)
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function filtered(Request $request): Builder
    {
        $user = $request->user();

        return Enquiry::query()
            ->when($user->isVendor(), fn ($q) => $q->where('vendor_id', $user->id))
            ->when($user->isAdmin() && $request->filled('vendor'), fn ($q) => $q->where('vendor_id', $request->vendor))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.$request->q.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('product_name', 'like', $term));
            });
    }

    private function authorizeEnquiry(Request $request, Enquiry $enquiry): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $enquiry->vendor_id === $user->id, 403);
    }
}
