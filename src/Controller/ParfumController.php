<?php
namespace App\Controller;

use App\Entity\Depense;
use App\Entity\Parfum;
use App\Entity\Vente;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ParfumController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $parfums = $em->getRepository(Parfum::class)->findBy([], ['nom' => 'ASC']);
        $ventes = $em->getRepository(Vente::class)->findBy([], ['dateVente' => 'DESC']);
        $depenses = $em->getRepository(Depense::class)->findAll();

        $caTotal = array_sum(array_map(fn(Vente $v) => $v->getPrix(), $ventes));
        $totalInvesti = array_sum(array_map(fn(Depense $d) => $d->getMontant(), $depenses));
        $stockTotal = array_sum(array_map(fn(Parfum $p) => $p->getStock(), $parfums));

        // Top des parfums les plus vendus
        $topVentes = [];
        foreach ($ventes as $v) {
            $nom = $v->getParfum()->getNom();
            $topVentes[$nom] = ($topVentes[$nom] ?? 0) + $v->getQuantite();
        }
        arsort($topVentes);

        // Objectif réassort 100 parfums (300€ + 25€ port)
        $objectif100 = 325.0;
        $progression100 = min(100, round(($caTotal / $objectif100) * 100));

        return $this->render('parfum/index.html.twig', [
            'parfums' => $parfums,
            'ventes' => $ventes,
            'caTotal' => $caTotal,
            'totalInvesti' => $totalInvesti,
            'benefice' => $caTotal - $totalInvesti,
            'stockTotal' => $stockTotal,
            'topVentes' => array_slice($topVentes, 0, 5, true),
            'objectif100' => $objectif100,
            'progression100' => $progression100,
        ]);
    }

    #[Route('/vendre', name: 'app_vendre', methods: ['POST'])]
    public function vendre(Request $request, EntityManagerInterface $em): Response
    {
        $parfumIds = array_filter(array_map('intval', $request->request->all('parfum_ids')));
        $acheteur = trim((string) $request->request->get('acheteur', 'Client')) ?: 'Client';
        $prixTotal = (float) $request->request->get('prix', 12);

        if (empty($parfumIds) || $prixTotal < 0) {
            $this->addFlash('error', 'Sélectionne au moins un parfum et un prix valide.');
            return $this->redirectToRoute('app_home');
        }

        // Compte combien de fois chaque parfum est choisi (ex: 2x Aïsha + 1x Boisé)
        $counts = array_count_values($parfumIds);
        $parfumsChoisis = [];

        foreach ($counts as $id => $qte) {
            $parfum = $em->getRepository(Parfum::class)->find($id);
            if (!$parfum || $parfum->getStock() < $qte) {
                $nom = $parfum ? $parfum->getNom() : 'Parfum inconnu';
                $reste = $parfum ? $parfum->getStock() : 0;
                $this->addFlash('error', "Stock insuffisant pour {$nom} (demandé : {$qte}, reste : {$reste}).");
                return $this->redirectToRoute('app_home');
            }
            $parfumsChoisis[$id] = $parfum;
        }

        $totalFlacons = count($parfumIds);
        $prixUnitaire = round($prixTotal / $totalFlacons, 2);
        $labelAcheteur = $totalFlacons > 1 ? "{$acheteur} (Pack {$totalFlacons})" : $acheteur;

        $cumulPrix = 0.0;
        $i = 0;
        $nbLignes = count($counts);

        foreach ($counts as $id => $qte) {
            $i++;
            $parfum = $parfumsChoisis[$id];

            $partPrix = ($i === $nbLignes)
                ? round($prixTotal - $cumulPrix, 2)
                : round($prixUnitaire * $qte, 2);
            $cumulPrix += $partPrix;

            $vente = new Vente($parfum, $labelAcheteur, $qte, $partPrix);
            $parfum->setStock($parfum->getStock() - $qte);
            $em->persist($vente);
        }

        $em->flush();

        $this->addFlash('success', "Vente validée : {$totalFlacons} flacon(s) pour {$acheteur} ({$prixTotal} €)");
        return $this->redirectToRoute('app_home');
    }

    #[Route('/vente/{id}/supprimer', name: 'app_vente_supprimer', methods: ['POST'])]
    public function supprimerVente(Vente $vente, EntityManagerInterface $em): Response
    {
        $parfum = $vente->getParfum();
        $parfum->setStock($parfum->getStock() + $vente->getQuantite());

        $em->remove($vente);
        $em->flush();

        $this->addFlash('success', "Vente annulée : +{$vente->getQuantite()} remis dans {$parfum->getNom()}.");
        return $this->redirectToRoute('app_home');
    }

    #[Route('/arrivage', name: 'app_arrivage', methods: ['GET'])]
    public function arrivage(EntityManagerInterface $em): Response
    {
        $parfums = $em->getRepository(Parfum::class)->findBy([], ['nom' => 'ASC']);
        $depenses = $em->getRepository(Depense::class)->findBy([], ['dateDepense' => 'DESC']);

        return $this->render('parfum/arrivage.html.twig', [
            'parfums' => $parfums,
            'depenses' => $depenses,
        ]);
    }

    #[Route('/arrivage/nouveau', name: 'app_arrivage_nouveau', methods: ['POST'])]
    public function nouveauParfum(Request $request, EntityManagerInterface $em): Response
    {
        $nom = trim((string) $request->request->get('nom'));
        $stock = max(0, $request->request->getInt('stock', 0));
        $testeurs = max(0, $request->request->getInt('testeurs', 1));

        if ($nom === '') {
            $this->addFlash('error', 'Entre un nom de parfum.');
            return $this->redirectToRoute('app_arrivage');
        }

        $existant = $em->getRepository(Parfum::class)->findOneBy(['nom' => $nom]);
        if ($existant) {
            $existant->setStock($existant->getStock() + $stock);
            $existant->setTesteurs($existant->getTesteurs() + $testeurs);
            $this->addFlash('success', "{$nom} existait déjà : +{$stock} ajouté au stock !");
        } else {
            $em->persist(new Parfum($nom, $stock, $testeurs));
            $this->addFlash('success', "Nouveau parfum ajouté : {$nom} ({$stock} en stock, {$testeurs} testeur).");
        }

        $em->flush();
        return $this->redirectToRoute('app_arrivage');
    }

    #[Route('/arrivage/stock/{id}', name: 'app_arrivage_stock', methods: ['POST'])]
    public function ajouterStock(Parfum $parfum, Request $request, EntityManagerInterface $em): Response
    {
        $qte = $request->request->getInt('ajout', 0);
        $action = $request->request->get('action', 'add');

        $delta = ($action === 'sub') ? -abs($qte) : $qte;
        $nouveauStock = max(0, $parfum->getStock() + $delta);

        $parfum->setStock($nouveauStock);
        $em->flush();

        $this->addFlash('success', "Stock mis à jour pour {$parfum->getNom()} : maintenant {$nouveauStock} vendable(s).");
        return $this->redirectToRoute('app_arrivage');
    }

    #[Route('/arrivage/parfum/{id}/supprimer', name: 'app_parfum_supprimer', methods: ['POST'])]
    public function supprimerParfum(Parfum $parfum, EntityManagerInterface $em): Response
    {
        $nbVentes = count($em->getRepository(Vente::class)->findBy(['parfum' => $parfum]));
        if ($nbVentes > 0) {
            $this->addFlash('error', "Impossible de supprimer {$parfum->getNom()} : il a déjà {$nbVentes} vente(s) enregistrée(s). Retire juste son stock à 0.");
            return $this->redirectToRoute('app_arrivage');
        }

        $nom = $parfum->getNom();
        $em->remove($parfum);
        $em->flush();

        $this->addFlash('success', "Parfum supprimé : {$nom}.");
        return $this->redirectToRoute('app_arrivage');
    }

    #[Route('/arrivage/depense', name: 'app_arrivage_depense', methods: ['POST'])]
    public function ajouterDepense(Request $request, EntityManagerInterface $em): Response
    {
        $libelle = trim((string) $request->request->get('libelle', 'Réassort parfums'));
        $montant = (float) $request->request->get('montant', 0);

        if ($montant <= 0) {
            $this->addFlash('error', 'Montant invalide.');
            return $this->redirectToRoute('app_arrivage');
        }

        $em->persist(new Depense($libelle ?: 'Commande', $montant));
        $em->flush();

        $this->addFlash('success', "Dépense enregistrée : {$libelle} ({$montant} €).");
        return $this->redirectToRoute('app_arrivage');
    }

    #[Route('/arrivage/depense/{id}/supprimer', name: 'app_depense_supprimer', methods: ['POST'])]
    public function supprimerDepense(Depense $depense, EntityManagerInterface $em): Response
    {
        $em->remove($depense);
        $em->flush();

        $this->addFlash('success', 'Dépense supprimée.');
        return $this->redirectToRoute('app_arrivage');
    }

    #[Route('/arrivage/init-lot', name: 'app_arrivage_init', methods: ['POST'])]
    public function initPremierLot(EntityManagerInterface $em): Response
    {
        $noms = ['Aïsha', 'Baccarat', 'Boisé', 'Moula', 'Gris', 'Kirké', 'Erba', 'Blue', 'Crème Brûlée', 'You'];
        $ajoutes = 0;

        foreach ($noms as $nom) {
            if (!$em->getRepository(Parfum::class)->findOneBy(['nom' => $nom])) {
                $em->persist(new Parfum($nom, 4, 1));
                $ajoutes++;
            }
        }

        if (count($em->getRepository(Depense::class)->findAll()) === 0) {
            $em->persist(new Depense('1er Lot 50 parfums + livraison', 175.0));
        }

        $em->flush();
        $this->addFlash('success', "{$ajoutes} parfums du 1er lot chargés (+ 175 € d'investissement).");
        return $this->redirectToRoute('app_home');
    }
}