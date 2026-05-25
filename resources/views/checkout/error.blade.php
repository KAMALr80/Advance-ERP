<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Session Error | Secure Portal</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
        }
    </style>
</head>
<body class="min-h-screen text-slate-200 antialiased flex flex-col justify-between py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md mx-auto w-full my-auto text-center">
        <!-- Error Animation Icon -->
        <div class="mb-6 inline-flex items-center justify-center w-20 h-20 bg-rose-500/10 text-rose-400 rounded-full border border-rose-500/20 shadow-2xl shadow-rose-500/10">
            <i class="fa-solid fa-triangle-exclamation text-4xl animate-pulse"></i>
        </div>

        <!-- Error Message Header -->
        <h1 class="text-3xl font-extrabold text-white tracking-tight mb-2">Session Error</h1>
        <p class="text-slate-400 text-sm mb-8 leading-relaxed">
            {{ $message ?? 'The request you performed is invalid or expired.' }}
        </p>

        <!-- Dynamic Action or Warning Box -->
        <div class="bg-rose-500/10 border border-rose-500/20 rounded-2xl p-6 text-left shadow-2xl mb-8 flex items-start space-x-3.5">
            <i class="fa-solid fa-circle-info text-rose-400 text-lg mt-0.5"></i>
            <div>
                <h3 class="text-sm font-bold text-white mb-1">What should I do?</h3>
                <p class="text-xs text-rose-300 leading-relaxed">
                    Please contact the administrator or sales representative who generated this link to issue a new secure payment session.
                </p>
            </div>
        </div>
    </div>

    <!-- Copyright -->
    <footer class="text-center text-slate-600 text-xs">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'ERP Wholesale') }}. All rights reserved.</p>
    </footer>
</body>
</html>
