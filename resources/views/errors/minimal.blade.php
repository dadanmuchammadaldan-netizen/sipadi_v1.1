<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title')</title>

    <style>
        html,
        body {
            height: 100%;
            margin: 0;
        }

        body {
            background: #f7fafc;
            color: #a0aec0;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        .error-minimal-page {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }

        .error-minimal-content {
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }

        .error-minimal-code {
            padding: 0 1rem;
            border-right: 1px solid #cbd5e0;
            color: #a0aec0;
            font-size: 1.125rem;
            letter-spacing: .05em;
        }

        .error-minimal-message {
            margin-left: 1rem;
            color: #a0aec0;
            font-size: 1.125rem;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .sipadi-helpdesk-float {
            z-index: 99999 !important;
        }

        .sipadi-helpdesk-panel {
            z-index: 100000 !important;
        }

        @media (prefers-color-scheme: dark) {
            body {
                background: #1a202c;
            }
        }
    </style>
</head>

<body>
    <div class="error-minimal-page">
        <div class="error-minimal-content">
            <div class="error-minimal-code">
                @yield('code')
            </div>

            <div class="error-minimal-message">
                @yield('message')
            </div>
        </div>
    </div>

    <!-- DEBUG HELPDESK ERROR INCLUDE START -->

    @include('partials.helpdesk-floating', [
        'forceHelpdesk' => true,
        'errorMode' => true,
    ])

    <!-- DEBUG HELPDESK ERROR INCLUDE END -->
</body>

</html>
