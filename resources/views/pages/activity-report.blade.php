@extends('layouts.public')

@php
    $fcfa = fn (int $montant) => number_format($montant, 0, ',', ' ');

    $orphelinats = [
        ['nom' => 'Foyer École des Enfants Aveugles, Malvoyants et Abandonnés', 'fonctionnement' => 29463100, 'investissement' => 13065934],
        ['nom' => 'Orphelinat Manguier', 'fonctionnement' => 21329600, 'investissement' => 8239046],
        ['nom' => 'Orphelinat Bonne Case (Zamegoué)', 'fonctionnement' => 27398200, 'investissement' => 2359000],
        ['nom' => 'Orphelinat Darroussa Lam', 'fonctionnement' => 18494300, 'investissement' => 0],
        ['nom' => "Orphelinat d'Oveng", 'fonctionnement' => 18607700, 'investissement' => 4581200],
    ];

    $postesFonctionnement = [
        'Personnel' => 13940000,
        'Alimentation' => 56350000,
        'Scolarisation (maternelle)' => 553000,
        'Scolarisation (primaire)' => 2566600,
        'Scolarisation (secondaire)' => 6674800,
        'Scolarisation (universitaire)' => 4020000,
        'Fournitures spéciales (non-voyants)' => 1280000,
        'Transports' => 3636800,
        'Fournitures diverses (foyer)' => 3251700,
        'Habillement et hygiène' => 8050000,
        'Santé' => 10088000,
        'Électricité' => 994000,
        'Eau' => 690000,
        'Gaz' => 1460000,
        'Bois' => 1738000,
    ];

    $postesInvestissement = [
        '3 ordinateurs portables compatibles avec le logiciel JAWS' => 1050000,
        'Imprimante braille 3D TACT PLUS' => 1500000,
        'Logiciel JAWS' => 1200000,
        'Calculatrices parlantes pour les malvoyants' => 200000,
        "Travaux d'aménagement" => 19713980,
        "Constructions avec adduction d'eau potable" => 4581200,
    ];

    $depenses = [
        'Descentes et prise de contact dans les orphelinats' => 250000,
        'Dons en vêtements et chaussures' => 250000,
        'Dons en espèces' => 325000,
        'Documentation administrative' => 175000,
        'Montage du site internet' => 200000,
        'Hébergement du site' => 80000,
        "Montage de l'application web" => 250000,
        'Création du logo' => 30000,
        'Montage et impression' => 122000,
        'Achat et flocage de tee-shirts' => 55000,
        'Caisses' => 21000,
        'Frais de tenue du compte bancaire' => 121230,
        'Crédit de communication et données mobiles' => 185000,
        'Rations et rafraîchissements' => 125000,
        'Devis et plans des travaux' => 100000,
        "Travaux d'aménagement et réalisation d'un puisard" => 365000,
    ];

    // Pas de plugin typography dans le projet : on stylise le texte du rapport directement.
    $texte = 'max-w-none leading-relaxed text-gray-700 [&_p]:mt-4 [&_strong]:text-brand-dark '
        .'[&_h2]:mt-12 [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-brand-dark '
        .'[&_h3]:mt-8 [&_h3]:text-xl [&_h3]:font-semibold [&_h3]:text-brand-dark '
        .'[&_h4]:mt-6 [&_h4]:font-semibold [&_h4]:text-brand-primary '
        .'[&_ul]:mt-3 [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:pl-6 '
        .'[&_ol]:mt-3 [&_ol]:list-decimal [&_ol]:space-y-1 [&_ol]:pl-6';

    $totalFonctionnement = array_sum($postesFonctionnement);
    $totalInvestissement = array_sum($postesInvestissement);
@endphp

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12">
        <p class="text-xs font-semibold uppercase tracking-widest text-brand-primary">Transparence</p>
        <h1 class="mt-2 text-3xl font-bold text-brand-dark md:text-4xl">{{ "Rapport d'activités 2022–2025" }}</h1>

        <div class="mt-8 {{ $texte }}">
            <h2>Introduction</h2>
            <p>Depuis 2022, l'association Exister mène des actions sur le terrain afin d'améliorer les conditions de vie, la prise en charge et la santé des orphelins au Cameroun. Les travaux réalisés s'articulent autour de trois axes principaux :</p>
            <ol>
                <li>Les travaux d'aménagement des infrastructures sanitaires et de l'habitat au sein de certains orphelinats de la ville.</li>
                <li>Les enquêtes et études dans les orphelinats, destinées à identifier leurs besoins réels afin d'élaborer un programme de santé cohérent, durable et adapté au contexte camerounais.</li>
                <li>L'amélioration de la communication et de la visibilité de l'association, notamment à travers la refonte du site web.</li>
            </ol>
            <p>Ce rapport rassemble les activités réalisées entre 2022 et 2025, les difficultés rencontrées ainsi que les perspectives pour la suite.</p>

            <h2>I. Les activités</h2>

            <h3>1. Les activités de 2022–2023</h3>
            <p>Entre 2022 et 2023, nous avons d'abord effectué des descentes sur le terrain pour toucher du doigt les réalités de la vie des enfants dans les orphelinats. Quelques orphelinats de nos premières visites :</p>
            <ul>
                <li><strong>Nkoa Abang</strong> : ACENAMM et le Bon Berger</li>
                <li><strong>Essos</strong> : Orphelinat Fondation FACT</li>
                <li><strong>Nlongkak</strong> : Foyer École des Enfants Aveugles, Malvoyants et Abandonnés</li>
                <li><strong>Manguier</strong> : ALPHA (Association Life for All)</li>
            </ul>
            <p>Nos activités ont été les suivantes :</p>
            <ul>
                <li>Distribution de dons alimentaires, vestimentaires, financiers et matériels.</li>
                <li>Aménagement d'un puisard et de toilettes.</li>
                <li>Constat des conditions de vie difficiles.</li>
                <li>Retour au siège pour analyser les données recueillies et étudier les stratégies à adopter, afin d'élaborer des plans d'action menant à des solutions concrètes et durables.</li>
                <li>Rédaction du document de projet, qui définit tous les contours de nos activités, et de la fiche projet qui en est le condensé.</li>
            </ul>

            <h4>a. Enquêtes réalisées</h4>
            <p>L'association Exister a mené une première enquête en 2023 dans cinq orphelinats sélectionnés. L'objectif était d'identifier leurs besoins mensuels en alimentation, scolarisation et hygiène, afin de proposer un budget estimatif par orphelinat tenant compte de l'âge et du nombre d'enfants.</p>
            <p>En parallèle, une observation directe menée lors des descentes sur le terrain a révélé plusieurs problèmes urgents relatifs aux conditions de vie :</p>
            <ul>
                <li>l'absence de fosse septique dans un orphelinat ;</li>
                <li>le besoin d'aménager les chambres dans un autre ;</li>
                <li>la nécessité de construire un château d'eau dans un troisième ;</li>
                <li>un besoin d'assistance pour la construction d'un orphelinat supplémentaire.</li>
            </ul>
            <p>Ce travail a permis d'élaborer un budget global couvrant les besoins identifiés et les travaux d'amélioration. Grâce à lui, la construction d'une fosse septique a été lancée à l'orphelinat de Nlongkak, les plans de réaménagement des orphelinats de Nlongkak et de Manguier ont été élaborés, et nous avons participé au lancement de la construction de l'orphelinat Sainte Famille d'Oveng. Nos activités ont toutefois dû être interrompues faute de moyens.</p>

            <h4>b. Budget établi pour l'exercice 2024–2025</h4>
            <p>Montants en francs CFA.</p>
        </div>

        <div class="mt-6 overflow-x-auto rounded-2xl ring-1 ring-brand-soft">
            <table class="w-full min-w-[36rem] text-left text-sm">
                <thead class="bg-brand-soft text-brand-dark">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Orphelinat</th>
                        <th class="px-4 py-3 text-right font-semibold">Fonctionnement</th>
                        <th class="px-4 py-3 text-right font-semibold">Investissements</th>
                        <th class="px-4 py-3 text-right font-semibold">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-soft">
                    @foreach ($orphelinats as $orphelinat)
                        <tr>
                            <td class="px-4 py-3">{{ $orphelinat['nom'] }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $fcfa($orphelinat['fonctionnement']) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $fcfa($orphelinat['investissement']) }}</td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums">{{ $fcfa($orphelinat['fonctionnement'] + $orphelinat['investissement']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-brand-dark text-white">
                    <tr>
                        <td class="px-4 py-3 font-semibold">Total général</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $fcfa($totalFonctionnement) }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $fcfa($totalInvestissement) }}</td>
                        <td class="px-4 py-3 text-right font-bold whitespace-nowrap tabular-nums">{{ $fcfa($totalFonctionnement + $totalInvestissement) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-6 grid gap-6 md:grid-cols-2">
            @foreach (['Fonctionnement' => [$postesFonctionnement, $totalFonctionnement], 'Investissements' => [$postesInvestissement, $totalInvestissement]] as $rubrique => [$postes, $total])
                <div class="overflow-x-auto rounded-2xl ring-1 ring-brand-soft">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-brand-soft text-brand-dark">
                            <tr>
                                <th class="px-4 py-3 font-semibold">{{ $rubrique }}</th>
                                <th class="px-4 py-3 text-right font-semibold">Montant</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-brand-soft">
                            @foreach ($postes as $poste => $montant)
                                <tr>
                                    <td class="px-4 py-2">{{ $poste }}</td>
                                    <td class="px-4 py-2 text-right whitespace-nowrap tabular-nums">{{ $fcfa($montant) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="font-semibold text-brand-dark">
                                <td class="px-4 py-3">Sous-total</td>
                                <td class="px-4 py-3 text-right whitespace-nowrap tabular-nums">{{ $fcfa($total) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endforeach
        </div>

        <div class="mt-10 {{ $texte }}">
            <h3>2. Les activités de 2024–2025</h3>
            <p>Nous avons participé à la construction de l'orphelinat d'Oveng.</p>

            <h4>a. Enquêtes réalisées dans les orphelinats</h4>
            <p>En 2024, une deuxième enquête a été lancée, cette fois centrée sur les problèmes de santé des orphelins et des enfants indigents dans les orphelinats de Yaoundé. L'objectif était d'obtenir :</p>
            <ul>
                <li>une vision générale des besoins en alimentation, hygiène, conditions de vie et santé ;</li>
                <li>une compréhension approfondie des défis sanitaires.</li>
            </ul>
            <p>L'équipe a cependant rencontré un problème majeur : la difficulté à localiser certains orphelinats, faute d'informations fiables, et l'indisponibilité de certains de leurs dirigeants et responsables.</p>

            <h4>b. Reprise complète et approfondie de l'enquête (début 2025)</h4>
            <p>Pour mener une enquête exhaustive et fiable, nous avons décidé de recommencer le processus en partant cette fois des centres sociaux de chaque arrondissement (Yaoundé I à VII), afin d'obtenir la liste officielle des orphelinats, légalement reconnus et actifs.</p>
            <p>À partir de ces informations, nous avons organisé des descentes dans chaque orphelinat pour mener des entretiens avec les responsables et collecter les données à l'aide d'un nouvel outil de collecte, élaboré sur la base de références internationales comme celles de l'UNICEF. Cette démarche méthodologique renforcée nous a permis de :</p>
            <ul>
                <li>recueillir des données fiables et comparables ;</li>
                <li>analyser la situation globale des orphelinats ;</li>
                <li>poser les bases d'un programme de santé visant la couverture sanitaire des orphelins de Yaoundé, avec une perspective d'extension au niveau national ;</li>
                <li>mettre sur pied un programme de santé pouvant assurer la couverture santé des enfants vivant en institution.</li>
            </ul>
            <p>Nous devrions désormais entrer dans la phase de mise en œuvre de ce programme.</p>

            <h2>II. Amélioration du site web de l'association</h2>
            <h3>Contexte</h3>
            <p>En 2023, le site web présentait plusieurs insuffisances : ergonomie limitée, faible visibilité des actions, absence de système de paiement. L'objectif était donc de repenser la plateforme afin d'améliorer la communication externe, la transparence, la valorisation des actions menées et la mobilisation des partenaires et donateurs.</p>
            <h3>Analyse et difficultés rencontrées</h3>
            <p>L'analyse du site existant a révélé une navigation peu intuitive, une faible mise en avant des actions et de leur impact, une présentation incomplète des partenaires et donateurs, et l'absence de paiement en ligne comme de moyen de contact efficace. Malgré la volonté d'une refonte complète, l'association a rencontré des contraintes financières et techniques qui en ont limité l'ampleur.</p>
            <h3>Travaux réalisés</h3>
            <ul>
                <li>Amélioration de la page d'accueil pour refléter la mission de l'association.</li>
                <li>Création d'une galerie multimédia (photos des descentes, vidéos des partenaires).</li>
                <li>Mise en avant des donateurs dans une galerie dédiée.</li>
                <li>Optimisation des systèmes de contact et de paiement.</li>
                <li>Divers ajustements ergonomiques et techniques.</li>
            </ul>
            <h3>Résultats et perspectives</h3>
            <p>Le site web est désormais pleinement fonctionnel, plus clair, plus attractif et mieux structuré. Il offre une meilleure visibilité de nos activités, une communication plus professionnelle et une meilleure capacité à attirer de nouveaux membres. Les perspectives incluent une plateforme de dons plus interactive, un espace membre pour les bénévoles et partenaires, et un blog ou une newsletter pour renforcer la communication.</p>

            <h2>III. Défis actuels</h2>
            <ul>
                <li>Le manque de financement pour achever les travaux commencés dans les orphelinats.</li>
                <li>Le besoin de ressources financières et logistiques pour mettre en œuvre le programme de santé en cours d'élaboration.</li>
                <li>La nécessité de renforcer la communication et la mobilisation des partenaires.</li>
            </ul>

            <h2>IV. Dépenses liées à la mise sur pied des activités</h2>
        </div>

        <div class="mt-6 overflow-x-auto rounded-2xl ring-1 ring-brand-soft">
            <table class="w-full text-left text-sm">
                <thead class="bg-brand-soft text-brand-dark">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Désignation</th>
                        <th class="px-4 py-3 text-right font-semibold">Montant (FCFA)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-brand-soft">
                    @foreach ($depenses as $designation => $montant)
                        <tr>
                            <td class="px-4 py-2">{{ $designation }}</td>
                            <td class="px-4 py-2 text-right whitespace-nowrap tabular-nums">{{ $fcfa($montant) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-brand-dark text-white">
                    <tr>
                        <td class="px-4 py-3 font-semibold">Total</td>
                        <td class="px-4 py-3 text-right font-bold whitespace-nowrap tabular-nums">{{ $fcfa(array_sum($depenses)) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-10 {{ $texte }}">
            <h2>Conclusion</h2>
            <p>Les activités menées de 2022 à 2025 nous ont permis de mieux comprendre les besoins réels des orphelinats de Yaoundé, sur le plan sanitaire comme structurel. Elles ont également amélioré de manière significative la visibilité et l'image de l'association Exister.</p>
            <p>Pour poursuivre efficacement notre mission, un soutien accru en ressources humaines, en accompagnement technique et en financement est nécessaire afin de :</p>
            <ul>
                <li>achever les projets entamés ;</li>
                <li>mettre en œuvre le programme de santé ;</li>
                <li>renforcer et professionnaliser notre plateforme numérique.</li>
            </ul>
            <p>L'association Exister reste engagée à offrir aux enfants orphelins et indigents un meilleur cadre de vie, un accès à la santé et des perspectives d'avenir plus solides.</p>
        </div>

        <div class="mt-10 flex flex-wrap gap-3">
            <a href="{{ route('donate.show') }}" class="rounded-full bg-brand-primary px-6 py-3 text-sm font-semibold text-white hover:bg-brand-dark">Soutenir nos actions</a>
            <a href="{{ route('centers.index') }}" class="rounded-full px-6 py-3 text-sm font-semibold text-brand-primary ring-1 ring-brand-primary hover:bg-brand-soft">Voir les orphelinats</a>
        </div>
    </section>
@endsection
