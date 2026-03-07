<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Tasker</title>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <style>
        body {
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #fff;
        }
        .loader {
            text-align: center;
        }
        .spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #e0e0e0;
            border-top-color: #00AAFF;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin: 0 auto 16px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .error { color: #c62828; display: none; margin-top: 12px; }
    </style>
</head>
<body>
    <div class="loader">
        <div class="spinner"></div>
        <p>Авторизация...</p>
        <p class="error" id="error-msg"></p>
    </div>

    <script>
        (function() {
            var tg = window.Telegram && window.Telegram.WebApp;
            if (!tg || !tg.initData) {
                document.getElementById('error-msg').textContent = 'Откройте приложение через Telegram';
                document.getElementById('error-msg').style.display = 'block';
                return;
            }

            tg.ready();
            tg.expand();

            fetch('{{ route("tma.auth") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ initData: tg.initData }),
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success && data.redirect) {
                    window.location.href = data.redirect;
                } else {
                    var msg = data.error || 'Ошибка авторизации';
                    if (msg === 'Authentication failed') {
                        msg = 'Ваш Telegram не привязан к аккаунту Tasker. Привяжите его в профиле.';
                    }
                    document.getElementById('error-msg').textContent = msg;
                    document.getElementById('error-msg').style.display = 'block';
                }
            })
            .catch(function() {
                document.getElementById('error-msg').textContent = 'Ошибка соединения';
                document.getElementById('error-msg').style.display = 'block';
            });
        })();
    </script>
</body>
</html>
