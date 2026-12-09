<?php

declare(strict_types= 1);

namespace App\repository;
use App\Model\Consommation;
use PDO;

final  readonly Class ConsommationRepository {

    public function __construct(private PDO $pdo){
    }

    public function findById(int $id): ?Consommation
    {
        $request = $this->pdo->prepare('SELECT id, valeur_kwh FROM consommation WHERE id = :id LIMIT 1');
        $request->execute(['id' => $id]);
        $row = $request->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new \Exception('Aucune Valeur trouver  ConsommationRepository.findById(int $id)');
        }
        $consommation = new Consommation($this->pdo);
        $consommation->id = (int) $row['id'];
        $consommation->valeur_kwh = (float) $row['valeur_kwh'];
        return $consommation;
    }

    public function create(float $valeurKwh): bool
    {
        $request = $this->pdo->prepare('INSERT INTO consommation (valeur_kwh) VALUES (:valeur_kwh)');
        return $request->execute([
            'valeur_kwh' => $valeurKwh,
        ]);
    }

    public function delete(int $id): bool
    {
        $request = $this->pdo->prepare('DELETE FROM consommation WHERE id = :id');
        return $request->execute(['id' => $id]);
    }
}
