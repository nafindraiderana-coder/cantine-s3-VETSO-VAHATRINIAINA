# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A |VETSO NAFINDRA Iderana| ETU005059|nafindraiderana-coder|
| Étudiant B |VAHATRINIAINA Tiavo| ETU004921|tiavovahatra-star|

Adresse du dépôt public : 

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1.On ne peut pas compter seulemnet sur les controleurs du navigateur Parce qu'on peut les contourner. Il faut donc aussi vérifier les données côté serveur.
2. Dans la requête SQL avec WHERE statut = 'confirmee'. Si on oublie cette condition, les réservations annulées seront comptées et on risque de refuser une réservation à tort.
3. On doit verifier les regles dans un ordre fixe pour toujours afficher le même message en cas d'erreur.
exemple:si le client est vide et que la date de fin est avant la date de début, R1 et R2 ne sont pas respectées. On affiche Refusé — R1 car R1 est vérifiée en premier.

### Niveau 2

1. On utilise des entiers pour éviter les erreurs de calcul liées aux nombres décimaux. Par exemple, en PHP, 0.1 + 0.2 == 0.3 peut retourner false à cause de la précision des nombres flottants. En utilisant des entiers en Ariary, les calculs sont plus fiables.
2. On annule une réservation pour conserver son historique. Si on la supprime, on perd des informations comme le nom du client, le montant initial et les dates de réservation. En conservant la réservation avec le statut annulee, on peut aussi connaître la date d'annulation et le montant remboursé.
3. Cela permet de tester le programme avec une date précise sans dépendre de la date réelle du serveur. On peut reproduire les mêmes tests à tout moment et vérifier facilement les règles de réservation et de remboursement.
