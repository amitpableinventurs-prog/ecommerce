@extends('layouts.front')
@section('title', $product->name)
@section('meta_description', $product->short_description ?: Str::limit(strip_tags($product->description), 155))
@section('content')
<div class="container">
    <div class="breadcrumbs">
        <a href="{{ route('home') }}">Home</a> /
        @if ($product->category->parent)<a href="{{ route('category.show', $product->category->parent) }}">{{ $product->category->parent->name }}</a> /@endif
        <a href="{{ route('category.show', $product->category) }}">{{ $product->category->name }}</a> /
        {{ $product->name }}
    </div>

    <div class="product-detail">
        <div>
            @php $images = array_values(array_filter(array_merge([$product->imageUrl()], $product->galleryUrls()))); @endphp
            <div class="main-img">
                @if ($images)<img id="mainImage" src="{{ $images[0] }}" alt="{{ $product->name }}">
                @else @include('partials.placeholder', ['text' => $product->name]) @endif
            </div>
            @if (count($images) > 1)
                <div class="thumbs">
                    @foreach ($images as $i => $url)
                        <button type="button" class="{{ $i === 0 ? 'active' : '' }}" data-src="{{ $url }}"><img src="{{ $url }}" alt=""></button>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <a class="muted small" href="{{ route('category.show', $product->category) }}">{{ $product->category->name }}</a>
            <h1>{{ $product->name }}</h1>
            <div class="price mb">
                @if ($product->price !== null)
                    {{ money($product->displayPrice()) }}
                    @if ($product->hasDiscount())<del>{{ money($product->price) }}</del>@endif
                @else
                    <span class="muted" style="font-size:1rem">Price on request</span>
                @endif
            </div>
            @if ($product->short_description)<p>{{ $product->short_description }}</p>@endif
            <div class="small muted">
                @if ($product->sku)SKU: {{ $product->sku }} · @endif
                {{ $product->stock > 0 ? 'In stock' : 'Available on order' }}
            </div>

            <a href="{{ route('vendor.show', $product->vendor) }}" class="vendor-box" style="color:inherit;text-decoration:none">
                @if ($product->vendor->logo)<img src="{{ Storage::url($product->vendor->logo) }}" alt="">@else @include('partials.placeholder', ['text' => $product->vendor->displayName()]) @endif
                <div><div class="muted small">Sold by</div><strong>{{ $product->vendor->displayName() }}</strong></div>
            </a>

            <div class="enquiry-box" id="enquiry">
                @if (session('enquiry_sent'))
                    <div class="alert alert-success mb0"><strong>Thank you!</strong> Your enquiry has been sent. The seller will contact you shortly.</div>
                @else
                    <h3>Interested? Send an enquiry</h3>
                    <p class="muted small">Leave your details and the seller will get back to you with price & availability.</p>
                    @php $err = $errors->enquiry; @endphp
                    <form method="POST" action="{{ route('enquiry.store', $product) }}#enquiry">
                        @csrf
                        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                        <div class="form-grid">
                            <div class="field full"><label for="eq-name">Your name <span class="req">*</span></label>
                                <input id="eq-name" type="text" name="name" value="{{ old('name') }}" required maxlength="255">
                                @if ($err->has('name'))<div class="error">{{ $err->first('name') }}</div>@endif</div>
                            <div class="field"><label for="eq-email">Email <span class="req">*</span></label>
                                <input id="eq-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255">
                                @if ($err->has('email'))<div class="error">{{ $err->first('email') }}</div>@endif</div>
                            <div class="field"><label for="eq-phone">Phone number <span class="req">*</span></label>
                                <input id="eq-phone" type="tel" name="phone" value="{{ old('phone') }}" required maxlength="20" pattern="[0-9\s\-\+\(\)]{7,20}">
                                @if ($err->has('phone'))<div class="error">{{ $err->first('phone') }}</div>@endif</div>
                            <div class="field"><label for="eq-qty">Quantity</label>
                                <input id="eq-qty" type="number" name="quantity" min="1" value="{{ old('quantity', 1) }}">
                                @if ($err->has('quantity'))<div class="error">{{ $err->first('quantity') }}</div>@endif</div>
                            <div class="field full"><label for="eq-msg">Message</label>
                                <textarea id="eq-msg" name="message" maxlength="2000" placeholder="Any questions about this product?">{{ old('message') }}</textarea></div>
                        </div>
                        <button class="btn btn-lg btn-block">Send Enquiry</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if ($product->description)
        <div class="card mb"><div class="card-head"><h3>Product description</h3></div>
            <div class="card-body prose">{{ $product->description }}</div></div>
    @endif

    @if ($related->isNotEmpty())
        <section class="section" style="padding-top:20px">
            <div class="section-head"><h2>Related products</h2></div>
            <div class="product-grid">@foreach ($related as $item)@include('front._card', ['product' => $item])@endforeach</div>
        </section>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.thumbs button').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('mainImage').src = btn.dataset.src;
        document.querySelectorAll('.thumbs button').forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
    });
});
</script>
@endpush
