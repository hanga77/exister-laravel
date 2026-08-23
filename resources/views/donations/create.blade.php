@extends('layouts.public')

@section('content')
    <section class="bg-brand-soft py-12">
        <div class="mx-auto max-w-2xl px-4">
            <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Soutenir nos actions</p>
            <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">Faire un don</h1>
            <p class="mt-3 text-gray-600">Chaque contribution aide directement les orphelinats que nous accompagnons.</p>
        </div>
    </section>

    <section class="mx-auto max-w-2xl px-4 py-12">
        <form method="POST" action="{{ route('donate.store') }}" class="space-y-6">
            @csrf

            <div>
                <label class="block text-sm font-medium text-brand-dark">Projet à soutenir (optionnel)</label>
                <select name="project_id" class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                    <option value="">Don général</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->title }}</option>
                    @endforeach
                </select>
            </div>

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
                <div id="montants-mobile-money" class="mt-2 flex flex-wrap gap-2">
                    @foreach ([1000, 5000, 10000, 25000] as $suggestion)
                        <button type="button" class="montant-suggere rounded-full border border-brand-primary px-4 py-1.5 text-sm font-medium text-brand-primary transition hover:bg-brand-primary hover:text-white" data-montant="{{ $suggestion }}">
                            {{ number_format($suggestion, 0, ',', ' ') }} XAF
                        </button>
                    @endforeach
                </div>
                <div id="montants-paypal" class="mt-2 hidden flex-wrap gap-2">
                    @foreach ([10, 20, 50] as $suggestion)
                        <button type="button" class="montant-suggere rounded-full border border-brand-primary px-4 py-1.5 text-sm font-medium text-brand-primary transition hover:bg-brand-primary hover:text-white" data-montant="{{ $suggestion }}">
                            {{ number_format($suggestion, 0, ',', ' ') }} €
                        </button>
                    @endforeach
                </div>
                <input type="number" name="amount" id="amount" min="500" value="{{ old('amount') }}"
                    class="mt-3 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                    placeholder="Montant personnalisé">
                @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <span class="block text-sm font-medium text-brand-dark">Fréquence</span>
                <div class="mt-2 grid grid-cols-2 gap-3">
                    <label class="flex cursor-pointer items-center justify-center rounded-xl border border-brand-soft bg-white px-4 py-3 text-sm font-semibold text-brand-dark shadow-sm transition has-[:checked]:border-brand-primary has-[:checked]:bg-brand-primary/5 has-[:checked]:text-brand-primary">
                        <input type="radio" name="frequency" value="once" checked class="sr-only">
                        Ponctuel
                    </label>
                    <label id="frequence-mensuelle" class="flex cursor-pointer items-center justify-center rounded-xl border border-brand-soft bg-white px-4 py-3 text-sm font-semibold text-brand-dark shadow-sm transition has-[:checked]:border-brand-primary has-[:checked]:bg-brand-primary/5 has-[:checked]:text-brand-primary has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-40">
                        <input type="radio" name="frequency" value="monthly" class="sr-only">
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
                <input type="text" name="donor_name" value="{{ old('donor_name') }}"
                    class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                @error('donor_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-brand-dark">Email</label>
                <input type="email" name="donor_email" value="{{ old('donor_email') }}"
                    class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20">
                @error('donor_email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-brand-dark">Téléphone mobile money</label>
                <input type="text" name="donor_phone" value="{{ old('donor_phone') }}"
                    class="mt-1.5 w-full rounded-xl border border-brand-soft bg-white px-4 py-2.5 text-sm text-brand-dark shadow-sm transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-primary/20"
                    placeholder="+237...">
                @error('donor_phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <button type="submit"
                    class="w-full rounded-full bg-brand-primary px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-primary/30 focus:ring-offset-2">
                    Continuer vers le paiement
                </button>
                <p class="mt-3 text-center text-xs text-gray-500">Paiement sécurisé via CamPay ou PayPal.</p>
            </div>
        </form>
    </section>

    <script>
        document.querySelectorAll('.montant-suggere').forEach(function (bouton) {
            bouton.addEventListener('click', function () {
                document.getElementById('amount').value = bouton.dataset.montant;
                bouton.parentElement.querySelectorAll('.montant-suggere').forEach(function (autre) {
                    autre.classList.remove('bg-brand-primary', 'text-white');
                });
                bouton.classList.add('bg-brand-primary', 'text-white');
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
