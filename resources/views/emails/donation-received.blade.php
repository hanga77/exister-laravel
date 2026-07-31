<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body>
    <h1>Merci pour votre don, {{ $donation->donor_name }} !</h1>

    <p>Nous avons bien reçu votre don de <strong>{{ number_format((float) $donation->amount, 0, ',', ' ') }} {{ $donation->currency }}</strong>.</p>

    <p>Votre soutien aide directement les orphelinats que nous accompagnons au quotidien.</p>

    <p>Vous trouverez votre reçu en pièce jointe.</p>

    <p>
        Merci,<br>
        {{ config('app.name') }}
    </p>
</body>
</html>
