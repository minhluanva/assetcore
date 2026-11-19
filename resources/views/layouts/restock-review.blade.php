<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Review Restock Request') }} - {{ config('app.name') }}</title>
    @livewireStyles
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f3f4f6;
            color: #111827;
            line-height: 1.5;
        }
        .wrap { max-width: 960px; margin: 0 auto; padding: 24px 16px 48px; }
        .card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0,0,0,.08);
            overflow: hidden;
        }
        .card-body { padding: 16px; }
        h1 { font-size: 1.5rem; margin: 0 0 4px; }
        .muted { color: #6b7280; font-size: .875rem; }
        .alert {
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: .875rem;
        }
        .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #f3f4f6; }
        th { background: #f9fafb; font-size: .75rem; text-transform: uppercase; color: #6b7280; }
        input[type=text],
        input[type=number],
        input[type=email],
        select,
        textarea {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 9px 12px;
            font-size: .875rem;
            color: #111827;
            background-color: #fff;
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }
        input[type=text]:focus,
        input[type=number]:focus,
        input[type=email]:focus,
        select:focus,
        textarea:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }
        select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%6B7280'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 16px;
            padding-right: 32px;
        }
        input.qty { width: 110px; }
        textarea { min-height: 88px; resize: vertical; }
        .actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            flex-wrap: wrap;
            margin-top: 16px;
        }
        .btn {
            border: 0;
            border-radius: 8px;
            padding: 10px 16px;
            font-size: .875rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn:disabled { opacity: .6; cursor: not-allowed; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-secondary { background: #e5e7eb; color: #111827; }
        .btn-success { background: #059669; color: #fff; }
        .note-box {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
            padding: 12px 14px;
            margin-bottom: 16px;
            border-radius: 0 8px 8px 0;
            font-size: .875rem;
        }
        .error-text { color: #dc2626; font-size: .75rem; margin-top: 4px; }
        .center-card { max-width: 520px; margin: 80px auto; text-align: center; padding: 32px 24px; }
        .icon-circle {
            width: 56px; height: 56px; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 1.5rem; margin-bottom: 12px;
        }
        .icon-success { background: #d1fae5; color: #059669; }
        .icon-warning { background: #fef3c7; color: #d97706; }

        /* ── Modal ── */
        .modal-overlay {
            position: fixed; inset: 0;
            background: rgba(0,0,0,.45);
            display: flex; align-items: center; justify-content: center;
            z-index: 9999; padding: 16px;
        }
        .modal-box {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 8px 40px rgba(0,0,0,.18);
            width: 100%; max-width: 560px;
            padding: 24px;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-header {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 16px;
        }
        .modal-header h2 { margin: 0; font-size: 1.15rem; color: #111827; }
        .modal-close {
            background: none; border: none; font-size: 1.1rem;
            cursor: pointer; color: #6b7280; padding: 4px 8px;
            border-radius: 6px;
        }
        .modal-close:hover { background: #f3f4f6; }
        .field-group { margin-bottom: 14px; }
        .field-label { display: block; font-weight: 600; font-size: .8125rem; margin-bottom: 5px; color: #374151; }
        .summary-table-wrap {
            background: #f9fafb; border: 1px solid #e5e7eb;
            border-radius: 8px; overflow: hidden; margin-bottom: 4px;
        }
        .summary-table-wrap table { margin: 0; }
        .summary-table-wrap th { background: #f3f4f6; font-size: .7rem; }
        .summary-table-wrap td { font-size: .85rem; }
        .vendor-chip {
            border: 1px solid #d1d5db; background: #f9fafb;
            border-radius: 20px; padding: 4px 12px;
            font-size: .8125rem; cursor: pointer; transition: all .15s;
        }
        .vendor-chip:hover { background: #dbeafe; border-color: #93c5fd; color: #1d4ed8; }
        .vendor-chip-active { background: #2563eb; color: #fff; border-color: #2563eb; }
    </style>
</head>
<body>
    {{ $slot }}
    @livewireScripts
</body>
</html>
