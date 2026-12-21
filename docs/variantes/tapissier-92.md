# KV2 Portfolio Studio pour Tapissier 92

La branche `site/tapissier-92` sert de référence pour une étude de cas de tapissier avec comparaison de photos, vidéo, témoignage et devis rattaché à la réalisation. La version **1.5.0-t92.1** a été livrée pour essai le 21 décembre 2026. [Source exacte de la version](https://github.com/mrkv2/KV2-Portfolio-Studio/tree/4ce381ea249a9de56f4fa6ad347377ff8c313290) · [Résultats de la recette automatisée](https://github.com/mrkv2/KV2-Portfolio-Studio/actions/runs/50809602176)

## Ce que voit le visiteur

| Parcours | Comportement de la version livrée |
| --- | --- |
| Comparer | Les photos avant et après occupent le même cadre. « Comparer en grand » conserve le réglage du curseur. Les commandes Avant, Comparer et Après fonctionnent au clavier. La fermeture ramène le focus au bouton d’ouverture. La vidéo du projet peut être ajoutée depuis la médiathèque. |
| Lire l’avis | Sous l’introduction, un bandeau mène au témoignage complet ou à sa source publique. La note et le logo dépendent des données du témoignage individuel. En mode anonyme, seule une capture anonymisée distincte peut être affichée. La date, le nom du client et le lien externe sont masqués. |
| Explorer | Les liens reprennent les services, meubles, styles, techniques et lieux renseignés. Ils conduisent à la page éditoriale associée au terme, à son archive ou à la galerie filtrée selon le routage. Le panneau natif des lieux permet de rattacher ville et département à la même fiche. |
| Poursuivre la visite | Jusqu’à six études de cas distinctes, dans l’ordre ville, département, service, puis autres réalisations publiées. Les cartes indiquent le lieu lorsqu’il est public. La grille affiche trois colonnes sur grand écran, deux sur tablette et une sur téléphone. |
| Demander un devis | Le lien du formulaire local transporte l’identifiant du projet. Contact Form 7 affiche son titre et transmet son permalien à l’atelier. Flamingo retrouve la référence s’il est actif. Une photo facultative est proposée si le formulaire ne possède pas déjà un champ fichier. |

## Quoi reprendre dans un autre projet

Les chemins ci-dessous désignent la version figée. [Parcourir son arborescence](https://github.com/mrkv2/KV2-Portfolio-Studio/tree/4ce381ea249a9de56f4fa6ad347377ff8c313290)

| Besoin | Fichiers à reprendre ensemble | À régler pour le nouveau site |
| --- | --- | --- |
| Comparateur et vidéo | `templates/project-slider.php`, `templates/single-kv2_realisation.php`, `assets/frontend.js`, feuilles de style et `includes/class-kv2ps-project-videos.php` avec ses ressources | Choisir le cadrage, la typo, les couleurs et les proportions qui conviennent au thème. Vérifier une fiche à deux photos, une photo seule et une fiche sans vidéo. |
| Témoignages | `includes/class-kv2ps-testimonial.php`, `templates/review-*.php`, `templates/testimonial.php`, `assets/review-sources/`, champs d’édition, autorisations et import/export | Choisir les plateformes utilisées, prévoir un libellé de repli, renseigner la note réelle et tester les modes public, anonyme et confidentiel. |
| Maillage et réalisations associées | `includes/class-kv2ps-post-types.php`, `class-kv2ps-related.php` et `class-kv2ps-project-labels.php` dans le même dossier, `templates/project-explore.php` et rendu des cartes dans `includes/class-kv2ps-plugin.php` | Définir les termes métier, les territoires, la page des réalisations et les pages associées. Garder les clés internes des taxonomies et des métadonnées existantes lors d’une mise à jour. |
| Devis contextualisé | `includes/class-kv2ps-quote-request.php`, libellés, rendu du CTA et chargement des classes dans `kv2-portfolio-studio.php` | Renseigner une page WordPress locale avec un formulaire CF7 comportant une zone de texte et un bouton d’envoi. Vérifier l’adresse de réception, le libellé métier et le fonctionnement du canal WhatsApp. |

### Réglages propres à Tapissier 92

- La galerie est publiée à `/realisations-tapissier/` et le devis passe par `/contact/`. Pour un autre site, relever les URL publiées, le mode de routage et les éventuelles pages existantes avant de choisir les slugs.
- Le texte de financement « Paiement jusqu’à 12 fois avec Alma » figure dans les valeurs par défaut et dans la reprise de l’ancien libellé. Vérifier les conditions commerciales du nouvel atelier, ses coordonnées et ses horaires.
- Les libellés de sièges et de lieux, les mentions des Hauts-de-Seine et les visuels des plateformes sont répartis entre les classes de présentation et les ressources. La palette et les règles de composition des fiches se trouvent dans `assets/atelier.css`.
- Une migration et une valeur de repli protègent l’anonymat historique du fauteuil de Meudon. Elles se trouvent dans `class-kv2ps-plugin.php` et `class-kv2ps-post-types.php`. Pour un autre site, déterminer la visibilité à partir de ses propres autorisations.
- Les photos, vidéos, avis et choix de taxonomies se trouvent dans WordPress. Le ZIP contient le logiciel. Les médias et les identifiants de pièces jointes appartiennent à chaque installation.

## Créer une variante

Partir du `main` à jour et créer `site/<slug-du-site>`, conformément à la [stratégie des branches](../site-branches-strategy.md). Comparer le nouveau point de départ au commit Tapissier 92, puis reprendre les composants souhaités avec leurs dépendances et leurs tests. Pour un autre atelier de tapisserie, commencer par le comparateur et les cartes associées. Adapter ensuite les avis, les libellés et la liaison au formulaire utilisé.

Donner à la variante son suffixe de version. Reporter le même numéro dans l’en-tête du plugin, la constante `KV2PS_VERSION` et le `Stable tag` de `readme.txt`. Conserver le dossier WordPress `kv2-portfolio-studio/` lors de la mise à jour d’une installation existante.

### Construire le paquet à partir d’un commit

À la racine d’une copie Git du dépôt, ces commandes reconstruisent le contenu installable de la version de référence. Pour une nouvelle variante, remplacer le commit et le nom du ZIP.

```sh
revision=4ce381ea249a9de56f4fa6ad347377ff8c313290
archive=kv2-portfolio-studio-tapissier-92-1.5.0-t92.1.zip
git archive --format=zip --prefix=kv2-portfolio-studio/ --output="$archive" "$revision" \
  kv2-portfolio-studio.php readme.txt uninstall.php assets includes templates examples schema
unzip -t "$archive"
```

Le SHA-256 du **ZIP livré** est `979f24dea4884bf696aaa7fde7fa435dfd8bebc50966c117022da8af008b6031`. Une reconstruction peut produire un ZIP d’empreinte différente à cause des métadonnées de l’archive. La comparaison des fichiers extraits avec ceux du commit permet de vérifier le contenu.

### Recette avant livraison

Sur une installation d’essai, vérifier les deux retours au catalogue, les liens des taxonomies, les six cartes quand il existe assez de réalisations et la manipulation du comparateur sur mobile et au clavier. Tester également une fiche ancienne aux champs incomplets et un témoignage anonyme avec puis sans capture anonymisée.

Si le devis utilise CF7, suivre le bouton depuis une fiche et envoyer une demande de test avec puis sans photo vers une boîte de test. Vérifier le titre et l’URL reçus, la pièce jointe et, si utilisé, l’enregistrement Flamingo. Ouvrir aussi directement la page de contact pour contrôler le formulaire ordinaire. Les scénarios réutilisables sont dans [les tests de la variante](https://github.com/mrkv2/KV2-Portfolio-Studio/tree/4ce381ea249a9de56f4fa6ad347377ff8c313290/tests), avec leur environnement décrit dans [le workflow CI](https://github.com/mrkv2/KV2-Portfolio-Studio/blob/4ce381ea249a9de56f4fa6ad347377ff8c313290/.github/workflows/ci.yml).

Dans le dépôt du nouveau site, consigner le nom du paquet, le commit source, son empreinte, le résultat de la recette et, après vérification sur WordPress, la version effectivement installée.
