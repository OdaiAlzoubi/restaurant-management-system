<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;">
    <div class="container text-center">
        <div class="card shadow-sm mx-auto" style="max-width: 480px;">
            <div class="card-body p-5">
                <h1 class="display-6 fw-bold mb-3">{{ config('app.name') }}</h1>
                <p class="text-muted mb-4">Restaurant Management System</p>
                <span class="badge text-bg-primary px-3 py-2 mb-4">Coming soon</span>
                <p class="small text-muted mb-0">
                    Login and customer ordering open in the next phase of setup.
                </p>
            </div>
        </div>
    </div>
</body>
</html>