@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-16">
        <h1 class="text-3xl font-bold text-brand-dark">Payer ma cotisation</h1>
        <p class="mt-2 text-gray-600">Votre cotisation soutient directement les actions d'Exister pour l'année à venir.</p>

        <form method="POST" action="{{ route('membership.pay.store') }}" class="mt-8 space-y-6">
            @csrf

            <div>
                <span class="block text-sm font-medium text-brand-dark">Canal de paiement</span>
                <div class="mt-2 flex gap-4">
                    <label class="flex items-center gap-2">
                        <input type="radio" name="channel" value="mobile_money" checked>
                        Mobile Money
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="radio" name="channel" value="paypal">
                        PayPal
                    </label>
                </div>
            </div>

            <div>
                <span id="montant-label" class="block text-sm font-medium text-brand-dark">Montant (XAF)</span>
                <input type="number" name="amount" id="amount" min="500" value="{{ old('amount') }}" class="mt-3 w-full rounded-lg border-gray-300" placeholder="Montant de la cotisation">
                @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                Continuer vers le paiement
            </button>
        </form>
    </section>

    <script>
        var montantInput = document.getElementById('amount');
        var montantLabel = document.getElementById('montant-label');

        function ajusterMontantSelonCanal() {
            var canalPaypal = document.querySelector('input[name="channel"]:checked').value === 'paypal';

            if (canalPaypal) {
                montantLabel.textContent = 'Montant (EUR)';
                montantInput.min = '1';
            } else {
                montantLabel.textContent = 'Montant (XAF)';
                montantInput.min = '500';
            }
        }

        document.querySelectorAll('input[name="channel"]').forEach(function (radio) {
            radio.addEventListener('change', ajusterMontantSelonCanal);
        });

        ajusterMontantSelonCanal();
    </script>
@endsection
