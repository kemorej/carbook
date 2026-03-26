<?php
session_start();
require_once 'config.php';
require_once 'lib/fpdf/fpdf.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$vehicule_id = $_GET['id'] ?? 0;

// Vérification que le véhicule appartient à l'utilisateur
$vehicule_stmt = $pdo->prepare("SELECT id, marque, modele, immatriculation FROM c_vehicules WHERE id = ? AND user_id = ?");
$vehicule_stmt->execute([$vehicule_id, $_SESSION['user_id']]);
$vehicule = $vehicule_stmt->fetch(PDO::FETCH_ASSOC);

if (!$vehicule) {
    header("Location: dashboard.php");
    exit();
}

// Récupération des entretiens
$entretiens_stmt = $pdo->prepare("
    SELECT e.*, a.nom as garage_nom
    FROM c_entretiens e
    LEFT JOIN c_adresses a ON e.adresse_id = a.id
    WHERE e.vehicule_id = ?
    ORDER BY e.date DESC
");
$entretiens_stmt->execute([$vehicule_id]);
$entretiens = $entretiens_stmt->fetchAll(PDO::FETCH_ASSOC);

// Classe PDF personnalisée
class PDF extends FPDF {
    // En-tête
    function Header() {
        $this->SetFont('Arial','B',15);
        $this->Cell(80);
        $this->Cell(120,10,'Historique des entretiens',0,0,'C');
        $this->Ln(20);

        $this->SetFont('Arial','B',12);
        $this->Cell(0,10,'Vehicule: '.utf8_decode($_GET['marque']).' '.$_GET['modele'],0,1,'C');
        $this->Cell(0,10,'Immatriculation: '.$_GET['immatriculation'],0,1,'C');
        $this->Cell(0,10,'Date: '.date('d/m/Y'),0,1,'C');
        $this->Ln(10);
    }

    // Pied de page
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Page '.$this->PageNo().'/'.$this->AliasNbPages(),0,0,'C');
    }

    // Tableau amélioré
    function ImprovedTable($header, $data) {
        $w = array(18, 50, 40, 15, 30, 100);

        $this->SetFillColor(200,220,255);
        $this->SetTextColor(0);
        $this->SetFont('Arial','B',10);

        for($i=0;$i<count($header);$i++)
            $this->Cell($w[$i],7,$header[$i],1,0,'C',true);
        $this->Ln();

        $this->SetFont('Arial','',9);
        $fill = false;
        foreach($data as $row) {
            $this->Cell($w[0],6,$row[0],'LR',0,'C',$fill);
            $this->Cell($w[1],6,$row[1],'LR',0,'L',$fill);
            $this->Cell($w[2],6,$row[2],'LR',0,'L',$fill);
            $this->Cell($w[3],6,$row[3],'LR',0,'R',$fill);
            $this->Cell($w[4],6,$row[4],'LR',0,'R',$fill);
            $this->Cell($w[5],6,$row[5],'LR',0,'L',$fill);
            $this->Ln();
            $fill = !$fill;
        }
        $this->Cell(array_sum($w),0,'','T');
    }
}

// Création du PDF
$pdf = new PDF('L');
$pdf->AliasNbPages();

// Passer les données du véhicule
$_GET['marque'] = $vehicule['marque'];
$_GET['modele'] = $vehicule['modele'];
$_GET['immatriculation'] = $vehicule['immatriculation'];

$pdf->AddPage();
$pdf->SetFont('Arial','B',12);

// En-tête du tableau
$header = array('Date', 'Objet', 'Garage', 'Km', 'Montant', 'Notes');

// Données du tableau
$data = array();
$total_montant = 0;
$max_notes_length = 100;

foreach ($entretiens as $entretien) {
    $date = new DateTime($entretien['date']);
    $notes = !empty($entretien['notes']) ? $entretien['notes'] : '';

    if (strlen($notes) > $max_notes_length) {
        $notes = substr($notes, 0, $max_notes_length) . '...';
    }

    $data[] = array(
        $date->format('d/m/Y'),
        utf8_decode($entretien['objet']),
        utf8_decode(!empty($entretien['garage_nom']) ? $entretien['garage_nom'] : 'Non spécifié'),
        number_format($entretien['kilometrage'], 0, ',', ' '),
        number_format($entretien['montant'], 2, ',', ' ').' EUR', // Remplacement du symbole €
        utf8_decode($notes)
    );
    $total_montant += $entretien['montant'];
}

// Affichage du tableau
$pdf->ImprovedTable($header, $data);

// Total
$pdf->Ln(5);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(180,10,'Total:',0,0,'R');
$pdf->Cell(35,10,number_format($total_montant, 2, ',', ' ').' EUR',0,1,'R');

// Génération du PDF
$filename = 'Historique_entretiens_'.str_replace(' ', '_', $vehicule['marque'].'_'.$vehicule['modele']).'.pdf';
$pdf->Output('D', $filename);
?>