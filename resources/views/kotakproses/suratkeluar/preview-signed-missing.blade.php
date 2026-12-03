<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Preview File TTD Basah</title>
    <style>
        :root {
            color-scheme: light;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f7f9fc;
            color: #1f2d3d;
        }

        .shell {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            box-sizing: border-box;
        }

        .card {
            width: 100%;
            max-width: 520px;
            background: #fff;
            border: 1px solid #dfe5ec;
            border-radius: 12px;
            box-shadow: 0 10px 24px rgba(16, 24, 40, 0.08);
            padding: 24px;
        }

        .title {
            margin: 0 0 8px;
            font-size: 18px;
            font-weight: 700;
            color: #1e5aa8;
        }

        .message {
            margin: 0 0 16px;
            line-height: 1.6;
            color: #495057;
        }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 10px 14px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .btn-primary {
            background: #1e5aa8;
            color: #fff;
        }

        .btn-secondary {
            background: #e9ecef;
            color: #1f2d3d;
        }
    </style>
</head>

<body>
    <div class="shell">
        <div class="card">
            <h1 class="title">Preview File TTD Basah</h1>
            <p class="message">{{ $message ?? 'File arsip TTD basah belum tersedia.' }}</p>
            <div class="actions">
                <a href="{{ route('kotakproses.suratkeluar.show', $surat->id_surat_keluar) }}"
                    class="btn btn-primary">Kembali ke Detail</a>
                <a href="{{ route('suratkeluar.upload.signed.form', $surat->id_surat_keluar) }}"
                    class="btn btn-secondary">Buka Form Upload</a>
            </div>
        </div>
    </div>
</body>

</html>
