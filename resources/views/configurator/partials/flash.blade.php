@if ($errors->any())
    <div class="mt-6 border border-danger/30 bg-danger-wash px-4 py-3" role="alert">
        <ul class="list-inside list-disc space-y-1 text-xs leading-6 text-danger">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if (session('status'))
    <div class="mt-6 border border-success/30 bg-success-wash px-4 py-3 text-xs text-success" role="status">
        {{ session('status') }}
    </div>
@endif
