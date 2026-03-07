<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Организационная структура</title>
    <style>
        @media print {
            body { margin: 0; }
            .no-print { display: none !important; }
            .page-break { page-break-before: always; }
        }
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #333; padding: 20px; }
        h1 { text-align: center; margin-bottom: 30px; color: #2c3e50; }
        .subdivision { margin-left: 24px; margin-bottom: 8px; }
        .subdivision-name {
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 6px;
            display: inline-block;
            margin-bottom: 4px;
        }
        .level-1 .subdivision-name { font-size: 1.3em; background: #ffeaa7; }
        .level-2 .subdivision-name { font-size: 1.1em; background: #81ecec; }
        .level-3 .subdivision-name { font-size: 1em; background: #dfe6e9; }
        .level-4 .subdivision-name { font-size: 0.95em; background: #f5f6fa; }
        .users-list { margin: 4px 0 8px 16px; font-size: 0.9em; }
        .users-list li { padding: 2px 0; }
        .users-list .position { color: #888; font-size: 0.85em; }
        .print-btn {
            position: fixed; top: 20px; right: 20px; z-index: 999;
            padding: 10px 24px; background: #4f84c4; color: #fff;
            border: none; border-radius: 8px; cursor: pointer; font-size: 1rem;
        }
        .print-btn:hover { background: #3a6da8; }
    </style>
</head>
<body>
    <button class="print-btn no-print" onclick="window.print()">Печать / Сохранить PDF</button>
    <h1>Организационная структура</h1>

    @foreach($rootNodes as $root)
        @include('subdivisions.partials.pdf-tree-node', ['node' => $root, 'level' => 1])
    @endforeach
</body>
</html>
