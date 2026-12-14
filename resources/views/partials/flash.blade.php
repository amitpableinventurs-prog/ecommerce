@if (session('success'))
    <div class="alert alert-success"><x-icon name="check" size="18"/> {{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-error"><x-icon name="x" size="18"/> {{ session('error') }}</div>
@endif
