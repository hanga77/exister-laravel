@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-2xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Espace membre</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Payer ma cotisation</h1>
            <p class="mt-3 text-gray-600">Votre cotisation soutient directement les actions d'Exister pour l'année à venir.</p>
        </div>
    </section>

    <section class="mx-auto max-w-2xl px-4 py-12">
        <form method="POST" action="{{ route('membership.pay.store') }}" class="space-y-6">
            @csrf

            <div>
                <span class="block text-sm font-medium text-brand-dark">Canal de paiement</span>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    <label class="flex cursor-pointer items-center justify-center rounded-xl border border-brand-soft bg-white px-4 py-3 text-sm font-semibold text-brand-dark shadow-sm transition has-[:checked]:border-brand-primary has-[:checked]:bg-brand-primary/5 has-[:checked]:text-brand-primary">
                        <input type="radio" name="channel" value="mobile_money" checked class="sr-only">
                        Mobile Money
                    </label>
                    <label class="flex cursor-pointer items-center justify-center rounded-xl border border-brand-soft bg-white px-4 py-3 text-sm font-semibold text-brand-dark shadow-sm transition has-[:checked]:border-brand-primary has-[:checked]:bg-brand-primary/5 has-[:checked]:text-brand-primary">
                        <input type="radio" name="channel" value="paypal" class="sr-only">
                        PayPal
                    </label>
                </div>
            </div>

            <div>
                <span id="montant-label" class="block text-sm font-medium text-brand-dark">Montant (XAF)</span>
                <input type="number" name="amount" id="amount" min="500" value="{{ old('amount') }}"
                    class="mt-3 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                    placeholder="Montant de la cotisation">
                @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit"
                class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-primary/30 focus:ring-offset-2">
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
