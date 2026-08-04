@extends('layouts.app')

@section('title', 'Session Expired')

@section('content')
    <div class="text-center py-5">
        <i class="bi bi-clock-history display-3 text-warning"></i>
        <h1 class="h3 mt-3">Session Expired or Invalid</h1>
        <p class="text-muted mx-auto" style="max-width: 520px">
            Your dining session is no longer valid. This can happen when the session
            expired, was closed after payment, or the QR code belongs to a different table.
        </p>
        <p class="text-muted">Please scan the QR code on your table again to continue.</p>
        <a href="{{ route('root') }}" class="btn btn-primary mt-2">
            <i class="bi bi-house me-1"></i>Back to Home
        </a>
    </div>
@endsection