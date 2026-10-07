<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; color: #032e42; }
        h1 { color: #4064c2; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        td { padding: 8px 0; border-bottom: 1px solid #dce3f5; }
    </style>
</head>
<body>
    <h1>Reçu de don</h1>
    <p>{{ config('app.name') }}</p>

    <table>
        <tr><td>Référence</td><td>{{ $donation->reference }}</td></tr>
        <tr><td>Donateur</td><td>{{ $donation->donor_name }}</td></tr>
        <tr><td>Montant</td><td>{{ number_format((float) $donation->amount, 0, ',', ' ') }} {{ $donation->currency }}</td></tr>
        <tr><td>Date</td><td>{{ $donation->paid_at?->format('d/m/Y') }}</td></tr>
    </table>
</body>
</html>
