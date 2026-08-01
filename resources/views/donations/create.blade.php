@extends('layouts.public')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-16">
        <h1 class="text-3xl font-bold text-brand-dark">Faire un don</h1>
        <p class="mt-2 text-gray-600">Chaque contribution aide directement les orphelinats que nous accompagnons.</p>

        <form method="POST" action="{{ route('donate.store') }}" class="mt-8 space-y-6">
            @csrf

            <div>
                <label class="block text-sm font-medium text-brand-dark">Projet à soutenir (optionnel)</label>
                <select name="project_id" class="mt-1 w-full rounded-lg border-gray-300">
                    <option value="">Don général</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->title }}</option>
                    @endforeach
                </select>
            </div>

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
                <div id="montants-mobile-money" class="mt-2 flex flex-wrap gap-2">
                    @foreach ([1000, 5000, 10000, 25000] as $suggestion)
                        <button type="button" class="montant-suggere rounded-full border border-brand-primary px-4 py-1 text-sm text-brand-primary" data-montant="{{ $suggestion }}">
                            {{ number_format($suggestion, 0, ',', ' ') }} XAF
                        </button>
                    @endforeach
                </div>
                <div id="montants-paypal" class="mt-2 hidden flex-wrap gap-2">
                    @foreach ([10, 20, 50] as $suggestion)
                        <button type="button" class="montant-suggere rounded-full border border-brand-primary px-4 py-1 text-sm text-brand-primary" data-montant="{{ $suggestion }}">
                            {{ number_format($suggestion, 0, ',', ' ') }} €
                        </button>
                    @endforeach
                </div>
                <input type="number" name="amount" id="amount" min="500" value="{{ old('amount') }}" class="mt-3 w-full rounded-lg border-gray-300" placeholder="Montant personnalisé">
                @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <span class="block text-sm font-medium text-brand-dark">Fréquence</span>
                <div class="mt-2 flex gap-4">
                    <label class="flex items-center gap-2">
                        <input type="radio" name="frequency" value="once" checked>
                        Ponctuel
                    </label>
                    <label id="frequence-mensuelle" class="flex items-center gap-2">
                        <input type="radio" name="frequency" value="monthly">
                        Tous les mois
                    </label>
                </div>
                <p id="mensuel-indisponible-paypal" class="mt-1 hidden text-sm text-gray-500">
                    Le don mensuel n'est pas encore disponible via PayPal — choisissez Mobile Money pour un don récurrent.
                </p>
                @error('frequency') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-brand-dark">Nom complet</label>
                <input type="text" name="donor_name" value="{{ old('donor_name') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('donor_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-brand-dark">Email</label>
                <input type="email" name="donor_email" value="{{ old('donor_email') }}" class="mt-1 w-full rounded-lg border-gray-300">
                @error('donor_email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-brand-dark">Téléphone mobile money</label>
                <input type="text" name="donor_phone" value="{{ old('donor_phone') }}" class="mt-1 w-full rounded-lg border-gray-300" placeholder="+237...">
                @error('donor_phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="rounded-full bg-brand-primary px-6 py-3 font-semibold text-white hover:bg-brand-dark">
                Continuer vers le paiement
            </button>
        </form>
    </section>

    <script>
        document.querySelectorAll('.montant-suggere').forEach(function (bouton) {
            bouton.addEventListener('click', function () {
                document.getElementById('amount').value = bouton.dataset.montant;
            });
        });

        var montantInput = document.getElementById('amount');
        var montantLabel = document.getElementById('montant-label');
        var montantsMobileMoney = document.getElementById('montants-mobile-money');
        var montantsPaypal = document.getElementById('montants-paypal');
        var frequenceMensuelleRadio = document.querySelector('input[name="frequency"][value="monthly"]');
        var frequenceUneFoisRadio = document.querySelector('input[name="frequency"][value="once"]');
        var mensuelIndisponiblePaypal = document.getElementById('mensuel-indisponible-paypal');

        function ajusterMontantSelonCanal() {
            var canalPaypal = document.querySelector('input[name="channel"]:checked').value === 'paypal';

            montantsMobileMoney.classList.toggle('hidden', canalPaypal);
            montantsMobileMoney.classList.toggle('flex', !canalPaypal);
            montantsPaypal.classList.toggle('hidden', !canalPaypal);
            montantsPaypal.classList.toggle('flex', canalPaypal);

            if (canalPaypal) {
                montantLabel.textContent = 'Montant (EUR)';
                montantInput.min = '1';
            } else {
                montantLabel.textContent = 'Montant (XAF)';
                montantInput.min = '500';
            }

            // Le don mensuel n'est pas encore pris en charge par PayPal dans cette phase
            // (voir la contrainte technique actée dans la spec) : on désactive l'option
            // plutôt que d'accepter silencieusement une intention qui ne sera pas honorée.
            frequenceMensuelleRadio.disabled = canalPaypal;
            mensuelIndisponiblePaypal.classList.toggle('hidden', !canalPaypal);
            if (canalPaypal && frequenceMensuelleRadio.checked) {
                frequenceUneFoisRadio.checked = true;
            }
        }

        document.querySelectorAll('input[name="channel"]').forEach(function (radio) {
            radio.addEventListener('change', ajusterMontantSelonCanal);
        });

        ajusterMontantSelonCanal();
    </script>
@endsection
