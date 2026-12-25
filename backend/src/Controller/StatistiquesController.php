<?php

namespace App\Controller;

use App\Entity\Book;
use App\Entity\Emprunt;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Tableau de bord administrateur (CdC : GET /api/admin/statistiques).
 * Tous les calculs sont faits côté serveur — jamais de règles métier dans React.
 */
#[Route('/api/admin/statistiques', name: 'api_admin_stats_')]
#[IsGranted('ROLE_ADMIN')]
class StatistiquesController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'show', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $em = $this->entityManager;

        // --- Livres & catégories ---
        $nbLivres = (int) $em->createQuery('SELECT COUNT(b.id) FROM App\Entity\Book b')->getSingleScalarResult();
        $nbCategories = (int) $em->createQuery('SELECT COUNT(c.id) FROM App\Entity\Categorie c')->getSingleScalarResult();

        $exemplaires = $em->createQuery(
            'SELECT COALESCE(SUM(b.quantiteTotale), 0) AS total, COALESCE(SUM(b.quantiteDisponible), 0) AS dispo
             FROM App\Entity\Book b'
        )->getSingleResult();

        // Livres épuisés (stock disponible = 0)
        $nbEpuises = (int) $em->createQuery(
            'SELECT COUNT(b.id) FROM App\Entity\Book b WHERE b.quantiteDisponible = 0'
        )->getSingleScalarResult();

        // --- Utilisateurs ---
        $nbUtilisateurs = (int) $em->createQuery('SELECT COUNT(u.id) FROM App\Entity\User u')->getSingleScalarResult();
        $nbAdmins = (int) $em->createQuery(
            "SELECT COUNT(u.id) FROM App\Entity\User u WHERE u.role = 'ROLE_ADMIN'"
        )->getSingleScalarResult();

        // --- Emprunts (statut CALCULÉ, pas stocké) ---
        $aujourdhui = new \DateTimeImmutable('today');

        $nbEmpruntsTotal = (int) $em->createQuery('SELECT COUNT(e.id) FROM App\Entity\Emprunt e')->getSingleScalarResult();
        $nbRetournes = (int) $em->createQuery(
            'SELECT COUNT(e.id) FROM App\Entity\Emprunt e WHERE e.dateRetourEffective IS NOT NULL'
        )->getSingleScalarResult();

        // En cours = non rendu ET date de retour prévue >= aujourd'hui
        $nbEnCours = (int) $em->createQuery(
            'SELECT COUNT(e.id) FROM App\Entity\Emprunt e
             WHERE e.dateRetourEffective IS NULL AND e.dateRetourPrevue >= :jour'
        )->setParameter('jour', $aujourdhui->setTime(0, 0))->getSingleScalarResult();

        // En retard = non rendu ET date de retour prévue < aujourd'hui
        $nbEnRetard = (int) $em->createQuery(
            'SELECT COUNT(e.id) FROM App\Entity\Emprunt e
             WHERE e.dateRetourEffective IS NULL AND e.dateRetourPrevue < :jour'
        )->setParameter('jour', $aujourdhui->setTime(0, 0))->getSingleScalarResult();

        // --- Top 5 des livres les plus empruntés ---
        $topLivres = $em->createQuery(
            'SELECT b.titre AS titre, COUNT(e.id) AS nb
             FROM App\Entity\Emprunt e
             JOIN e.book b
             GROUP BY b.id, b.titre
             ORDER BY nb DESC'
        )->setMaxResults(5)->getArrayResult();

        // --- Emprunts par catégorie ---
        $parCategorie = $em->createQuery(
            'SELECT c.nom AS nom, COUNT(e.id) AS nb
             FROM App\Entity\Emprunt e
             JOIN e.book b
             JOIN b.categorie c
             GROUP BY c.id, c.nom
             ORDER BY nb DESC'
        )->getArrayResult();

        // --- Derniers emprunts enregistrés ---
        $derniersEmprunts = $em->createQuery(
            'SELECT e.id, e.dateEmprunt, e.dateRetourPrevue, e.dateRetourEffective,
                    u.prenom, u.nom, b.titre
             FROM App\Entity\Emprunt e
             JOIN e.user u
             JOIN e.book b
             ORDER BY e.dateEmprunt DESC, e.id DESC'
        )->setMaxResults(5)->getArrayResult();

        return $this->json([
            'livres' => [
                'total' => $nbLivres,
                'exemplaires' => (int) $exemplaires['total'],
                'disponibles' => (int) $exemplaires['dispo'],
                'epuises' => $nbEpuises,
                'categories' => $nbCategories,
            ],
            'utilisateurs' => [
                'total' => $nbUtilisateurs,
                'admins' => $nbAdmins,
                'adherents' => $nbUtilisateurs - $nbAdmins,
            ],
            'emprunts' => [
                'total' => $nbEmpruntsTotal,
                'enCours' => $nbEnCours,
                'enRetard' => $nbEnRetard,
                'retournes' => $nbRetournes,
            ],
            'topLivres' => array_map(
                static fn(array $r) => ['titre' => $r['titre'], 'nbEmprunts' => (int) $r['nb']],
                $topLivres
            ),
            'empruntsParCategorie' => array_map(
                static fn(array $r) => ['nom' => $r['nom'], 'nbEmprunts' => (int) $r['nb']],
                $parCategorie
            ),
            'derniersEmprunts' => array_map(static function (array $r) use ($aujourdhui): array {
                $statut = $r['dateRetourEffective'] !== null
                    ? 'retourne'
                    : ($aujourdhui > \DateTimeImmutable::createFromInterface($r['dateRetourPrevue'])->setTime(0, 0)
                        ? 'en_retard'
                        : 'en_cours');

                return [
                    'id' => $r['id'],
                    'membre' => trim($r['prenom'] . ' ' . $r['nom']),
                    'titre' => $r['titre'],
                    'dateEmprunt' => $r['dateEmprunt'] instanceof \DateTimeInterface
                        ? $r['dateEmprunt']->format('Y-m-d') : $r['dateEmprunt'],
                    'dateRetourPrevue' => $r['dateRetourPrevue'] instanceof \DateTimeInterface
                        ? $r['dateRetourPrevue']->format('Y-m-d') : $r['dateRetourPrevue'],
                    'statut' => $statut,
                ];
            }, $derniersEmprunts),
        ], Response::HTTP_OK);
    }
}
