<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? config('product.community.name') }}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        /* Base styles matching your forum design */
        :root {
            --accent: #f97316;
            --accent-600: #13be56;
            --accent-700: #10a54a;
            --bg-950: #181411;
            --bg-900: #1c1917;
            --bg-800: #292524;
            --bg-700: #1f2937;
            --text-100: #f4f4f5;
            --text-200: #e4e4e7;
            --text-400: #a1a1aa;
            --border: #374151;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: var(--bg-950);
            color: var(--text-100);
            line-height: 1.6;
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        
        .email-wrapper {
            width: 100%;
            background-color: var(--bg-950);
            padding: 20px 0;
        }
        
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: var(--bg-900);
            border-radius: 12px;
            border: 1px solid var(--border);
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
        }
        
        .email-header {
            background: linear-gradient(135deg, var(--accent), var(--accent-600));
            padding: 30px;
            text-align: center;
        }
        
        .logo {
            font-size: 28px;
            font-weight: 700;
            color: white;
            text-decoration: none;
            letter-spacing: -0.5px;
        }
        
        .tagline {
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            margin-top: 5px;
            font-weight: 300;
        }
        
        .email-body {
            padding: 40px 30px;
        }
        
        .greeting {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-100);
        }
        
        .content {
            font-size: 16px;
            color: var(--text-200);
            margin-bottom: 20px;
        }
        
        .content strong {
            color: var(--accent);
            font-weight: 600;
        }
        
        .highlight-box {
            background-color: var(--bg-800);
            border-left: 4px solid var(--accent);
            padding: 20px;
            margin: 25px 0;
            border-radius: 0 8px 8px 0;
        }
        
        .highlight-box h3 {
            color: var(--accent);
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .feature-list {
            list-style: none;
            margin: 20px 0;
        }
        
        .feature-list li {
            padding: 8px 0;
            color: var(--text-200);
            position: relative;
            padding-left: 25px;
        }
        
        .feature-list li:before {
            content: "•";
            color: var(--accent);
            font-size: 20px;
            position: absolute;
            left: 0;
            top: 5px;
        }
        
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, var(--accent), var(--accent-600));
            color: white;
            text-decoration: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            margin: 20px 0;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .btn:hover {
            background: linear-gradient(135deg, var(--accent-600), var(--accent-700));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(22, 216, 98, 0.3);
        }
        
        .btn-secondary {
            background: var(--bg-800);
            color: var(--text-200);
            border: 1px solid var(--border);
        }
        
        .btn-secondary:hover {
            background: var(--bg-700);
            color: var(--text-100);
        }
        
        .divider {
            height: 1px;
            background-color: var(--border);
            margin: 30px 0;
        }
        
        .email-footer {
            background-color: var(--bg-800);
            padding: 30px;
            text-align: center;
            border-top: 1px solid var(--border);
        }
        
        .footer-text {
            color: var(--text-400);
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .social-links {
            margin: 20px 0;
        }
        
        .social-links a {
            display: inline-block;
            margin: 0 10px;
            color: var(--text-400);
            text-decoration: none;
            font-size: 14px;
        }
        
        .social-links a:hover {
            color: var(--accent);
        }
        
        .unsubscribe {
            color: var(--text-400);
            font-size: 12px;
            margin-top: 20px;
        }
        
        .unsubscribe a {
            color: var(--text-400);
            text-decoration: underline;
        }
        
        /* Status indicators */
        .status-success {
            color: var(--accent);
            background-color: rgba(22, 216, 98, 0.1);
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .status-error {
            color: #ef4444;
            background-color: rgba(239, 68, 68, 0.1);
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .status-warning {
            color: #f59e0b;
            background-color: rgba(245, 158, 11, 0.1);
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
        }
        
        /* Responsive design */
        @media (max-width: 640px) {
            .email-container {
                margin: 0 10px;
                border-radius: 8px;
            }
            
            .email-header {
                padding: 20px;
            }
            
            .email-body {
                padding: 30px 20px;
            }
            
            .email-footer {
                padding: 20px;
            }
            
            .greeting {
                font-size: 20px;
            }
            
            .content {
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="email-wrapper">
        <div class="email-container">
            <!-- Header -->
            <div class="email-header">
                <a href="{{ config('app.url') }}" class="logo">{{ config('product.community.name') }}</a>
                <div class="tagline">Gaming Community & Network</div>
            </div>
            
            <!-- Body -->
            <div class="email-body">
                @yield('content')
            </div>
            
            <!-- Footer -->
            <div class="email-footer">
                <div class="footer-text">
                    You're receiving this email because you're a valued member of the {{ config('product.community.name') }} community.
                </div>
                
                <div class="social-links">
                    <a href="{{ config('app.url') }}">Visit Website</a>
                    <a href="{{ config('app.url') }}/forum">Community Forum</a>
                    <a href="{{ config('app.url') }}/servers">Game Servers</a>
                </div>
                
                <div class="unsubscribe">
                    <a href="{{ config('app.url') }}/profile/notifications">Manage Email Preferences</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>