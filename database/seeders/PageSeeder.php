<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::updateOrCreate(
            ['slug' => 'accueil'],
            [
                'title' => 'Accueil',
                'body' => '<p>Exister est une association de bienfaisance et humanitaire qui accompagne au quotidien des orphelinats et foyers sélectionnés au Cameroun : personnel qualifié en santé, éducation et restauration, et aménagement des centres d\'hébergement.</p>',
            ],
        );

        Page::updateOrCreate(
            ['slug' => 'a-propos'],
            [
                'title' => 'À propos',
                'body' => '<p>EXISTER a été créé pour soutenir les orphelinats et favoriser la valorisation, l\'intégration et l\'autonomisation des orphelins et des enfants défavorisés.</p>'
                    .'<p>Tout est parti d\'un constat de son fondateur, M. Biloa Ludovic : reverser 10% de ses revenus mensuels à des orphelinats ne suffisait pas. Les dons ponctuels, aussi généreux soient-ils, ne répondaient pas aux besoins réels et quotidiens de ces établissements. C\'est ce constat qui a conduit à la création d\'EXISTER, un système d\'accompagnement permanent plutôt qu\'un geste occasionnel.</p>'
                    .'<p>Notre mission repose sur quatre piliers : un accompagnement continu et un suivi quotidien des orphelinats sélectionnés ; le placement de personnel qualifié en santé, en éducation et en restauration ; la mise en place de conditions favorables à l\'épanouissement des enfants ; et la réhabilitation des centres d\'hébergement pour des environnements sûrs et dignes.</p>'
                    .'<p>Notre objectif : transformer la vie des orphelins et des enfants défavorisés en leur offrant non seulement un soutien matériel, mais aussi les outils et l\'environnement nécessaires pour construire un avenir meilleur.</p>',
            ],
        );

        Page::updateOrCreate(
            ['slug' => 'confidentialite'],
            [
                'title' => 'Politique de confidentialité',
                'body' => '<h2>Quelles données nous collectons</h2>'
                    .'<p>Lorsque vous créez un compte, faites un don, adhérez à l\'association, postulez comme bénévole, vous inscrivez à la newsletter ou nous contactez, nous collectons uniquement les informations nécessaires : nom, adresse email, téléphone, et selon le cas, les informations liées au paiement (montant, référence de transaction).</p>'
                    .'<h2>Pourquoi nous les collectons</h2>'
                    .'<p>Ces données servent exclusivement à gérer votre compte, traiter vos dons et adhésions, étudier votre candidature bénévole, vous envoyer la newsletter si vous y êtes inscrit, ou répondre à votre message.</p>'
                    .'<h2>Combien de temps nous les conservons</h2>'
                    .'<p>Les messages de contact traités sont supprimés après 12 mois. Les candidatures bénévoles refusées sont supprimées après 24 mois. Les inscriptions à la newsletter jamais confirmées sont supprimées après 30 jours. Les données liées à un compte sont conservées tant que le compte existe.</p>'
                    .'<h2>Cookies</h2>'
                    .'<p>Notre site utilise uniquement un cookie de session technique, strictement nécessaire à son fonctionnement (par exemple pour vous garder connecté à votre compte). Nous n\'utilisons aucun cookie publicitaire ni traceur tiers. Ce type de cookie, indispensable au fonctionnement du site, est dispensé de consentement.</p>'
                    .'<h2>Vos droits</h2>'
                    .'<p>Si vous avez un compte, vous pouvez à tout moment télécharger une copie de vos données ou supprimer définitivement votre compte depuis la page <a href="/mon-compte">Mon compte</a>. La suppression de votre compte anonymise votre historique de dons et de candidature bénévole : nous conservons les montants et références à des fins comptables, mais plus vos coordonnées.</p>'
                    .'<p>Pour toute question sur vos données, contactez-nous via la page <a href="/contact">Contact</a>.</p>',
            ],
        );
    }
}
