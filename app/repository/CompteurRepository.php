<?php

declare(strict_types= 1);

namespace App\repository;
use App\Model\Compteur;
use PDO;

final class CompteurRepository {

    public function __construct(private PDO $pdo){
    }

    public function findById(int $id): ?Compteur
    {
        $request = $this->pdo->prepare('SELECT id, user_id, num_serie, type_compteur_id FROM compteur WHERE id = :id LIMIT 1');
        $request->execute(['id' => $id]);
        $row = $request->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new \Exception('Aucune Valeur trouver  CompteurRepository.findById(int $id)');
        }
        $compteur = new Compteur($this->pdo);
        $compteur->id = (int) $row['id'];
        $compteur->user_id = (int) $row['user_id'];
        $compteur->num_serie = (int) $row['num_serie'];
        $compteur->type_compteur_id = (int) $row['type_compteur_id'];
        return $compteur;
    }

    public function findByNumSerie(int $numSerie): ?Compteur
    {
        $request = $this->pdo->prepare('SELECT id, user_id, num_serie, type_compteur_id FROM compteur WHERE num_serie = :num_serie LIMIT 1');
        $request->execute(['num_serie' => $numSerie]);
        $row = $request->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new \Exception('Aucune Valeur trouver  CompteurRepository.findByNumSerie(int $numSerie)');
        }
        $compteur = new Compteur($this->pdo);
        $compteur->id = (int) $row['id'];
        $compteur->user_id = (int) $row['user_id'];
        $compteur->num_serie = (int) $row['num_serie'];
        $compteur->type_compteur_id = (int) $row['type_compteur_id'];
        return $compteur;
    }

    /** @return list<Compteur> */
    public function findByUserId(int $userId): array
    {
        $request = $this->pdo->prepare('SELECT * FROM compteur WHERE user_id = :user_id ORDER BY id');
        $request->execute(['user_id' => $userId]);
        $rows = $request->fetchAll(PDO::FETCH_ASSOC);
        $compteurs = [];
        foreach ($rows as $row) {
            $compteur = new Compteur($this->pdo);
            $compteur->id = (int) $row['id'];
            $compteur->user_id = (int) $row['user_id'];
            $compteur->num_serie = (int) $row['num_serie'];
            $compteur->type_compteur_id = (int) $row['type_compteur_id'];
            $compteurs[] = $compteur;
        }
        return $compteurs;
    }

    public function create(int $userId, int $numSerie, int $typeCompteurId): bool
    {
        $request = $this->pdo->prepare('INSERT INTO compteur (user_id, num_serie, type_compteur_id) VALUES (:user_id, :num_serie, :type_compteur_id)');
        return $request->execute([
            'user_id' => $userId,
            'num_serie' => $numSerie,
            'type_compteur_id' => $typeCompteurId,
        ]);
    }

    public function delete(int $id): bool
    {
        $request = $this->pdo->prepare('DELETE FROM compteur WHERE id = :id');
        return $request->execute(['id' => $id]);
    }
}
