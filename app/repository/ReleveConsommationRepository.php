<?php

declare(strict_types= 1);

namespace App\repository;
use App\Model\ReleveConsommation;
use PDO;

final  readonly Class ReleveConsommationRepository {

    public function __construct(private PDO $pdo){
    }

    public function findById(int $id): ?ReleveConsommation
    {
        $request = $this->pdo->prepare('SELECT id, compteur_id, consommation_id, date_releve FROM releve_consommation WHERE id = :id LIMIT 1');
        $request->execute(['id' => $id]);
        $row = $request->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new \Exception('Aucune Valeur trouver  ReleveConsommationRepository.findById(int $id)');
        }
        $releve = new ReleveConsommation($this->pdo);
        $releve->id = (int) $row['id'];
        $releve->compteur_id = (int) $row['compteur_id'];
        $releve->consommation_id = (int) $row['consommation_id'];
        $releve->date_releve = (string) $row['date_releve'];
        return $releve;
    }

    /** @return list<ReleveConsommation> */
    public function findByCompteurId(int $compteurId): array
    {
        $request = $this->pdo->prepare('SELECT * FROM releve_consommation WHERE compteur_id = :compteur_id ORDER BY date_releve');
        $request->execute(['compteur_id' => $compteurId]);
        $rows = $request->fetchAll(PDO::FETCH_ASSOC);
        $releves = [];
        foreach ($rows as $row) {
            $releve = new ReleveConsommation($this->pdo);
            $releve->id = (int) $row['id'];
            $releve->compteur_id = (int) $row['compteur_id'];
            $releve->consommation_id = (int) $row['consommation_id'];
            $releve->date_releve = (string) $row['date_releve'];
            $releves[] = $releve;
        }
        return $releves;
    }

    public function findByCompteurIdAndDate(int $compteurId, string $dateReleve): ?ReleveConsommation
    {
        $request = $this->pdo->prepare('SELECT id, compteur_id, consommation_id, date_releve FROM releve_consommation WHERE compteur_id = :compteur_id AND date_releve = :date_releve LIMIT 1');
        $request->execute([
            'compteur_id' => $compteurId,
            'date_releve' => $dateReleve,
        ]);
        $row = $request->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new \Exception('Aucune Valeur trouver  ReleveConsommationRepository.findByCompteurIdAndDate(int $compteurId, string $dateReleve)');
        }
        $releve = new ReleveConsommation($this->pdo);
        $releve->id = (int) $row['id'];
        $releve->compteur_id = (int) $row['compteur_id'];
        $releve->consommation_id = (int) $row['consommation_id'];
        $releve->date_releve = (string) $row['date_releve'];
        return $releve;
    }

    public function create(int $compteurId, int $consommationId, string $dateReleve): bool
    {
        $request = $this->pdo->prepare('INSERT INTO releve_consommation (compteur_id, consommation_id, date_releve) VALUES (:compteur_id, :consommation_id, :date_releve)');
        return $request->execute([
            'compteur_id' => $compteurId,
            'consommation_id' => $consommationId,
            'date_releve' => $dateReleve,
        ]);
    }

    public function delete(int $id): bool
    {
        $request = $this->pdo->prepare('DELETE FROM releve_consommation WHERE id = :id');
        return $request->execute(['id' => $id]);
    }
}
