import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { Row, Col, Card, Table, Badge, Button, Alert, Spinner } from 'react-bootstrap';
import api from '../api/client';

/**
 * Tableau de bord administrateur — GET /api/admin/statistiques (ROLE_ADMIN).
 * Tous les chiffres sont calculés côté serveur (StatistiquesController) :
 * le React n'affiche que ce que le backend renvoie.
 */
export default function Statistiques() {
  const [stats, setStats] = useState(null);
  const [erreur, setErreur] = useState('');
  const [chargement, setChargement] = useState(true);

  useEffect(() => {
    api
      .get('/api/admin/statistiques')
      .then((r) => setStats(r.data))
      .catch((e) => {
        if (e.response?.status === 403) setErreur("Accès refusé : réservé aux administrateurs.");
        else if (e.response?.status === 401) setErreur("Session expirée, reconnectez-vous.");
        else setErreur("Impossible de charger les statistiques.");
      })
      .finally(() => setChargement(false));
  }, []);

  if (chargement) {
    return (
      <div className="text-center mt-5">
        <Spinner animation="border" /> <p className="mt-2">Chargement des statistiques…</p>
      </div>
    );
  }

  if (erreur) {
    return (
      <Alert variant="danger">
        {erreur} <Link to="/login">Se reconnecter</Link>
      </Alert>
    );
  }

  if (!stats) return null;

  const { livres, utilisateurs, emprunts, topLivres, empruntsParCategorie, derniersEmprunts } = stats;

  // Couleur du badge selon le statut (mêmes codes que le backend)
  const badgeStatut = (s) =>
    s === 'retourne' ? 'success' : s === 'en_retard' ? 'danger' : 'info';

  const labelStatut = (s) =>
    s === 'retourne' ? 'Rendu' : s === 'en_retard' ? 'En retard' : 'En cours';

  // Petit bloc chiffre réutilisable
  const Carte = ({ titre, valeur, couleur, icone }) => (
    <Col md={3} sm={6} className="mb-3">
      <Card className="h-100 shadow-sm border-0">
        <Card.Body className="d-flex align-items-center gap-3">
          <div
            className={`rounded-circle d-flex align-items-center justify-content-center text-white ${couleur}`}
            style={{ width: 48, height: 48, fontSize: 22 }}
          >
            {icone}
          </div>
          <div>
            <div className="fs-3 fw-bold lh-1">{valeur}</div>
            <div className="text-muted small">{titre}</div>
          </div>
        </Card.Body>
      </Card>
    </Col>
  );

  return (
    <div>
      <div className="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2>📊 Tableau de bord</h2>
        <Button as={Link} to="/admin/livres/nouveau" variant="outline-primary" size="sm">
          + Nouveau livre
        </Button>
      </div>

      {/* --- Alerte retards (lien vers la page Emprunts, filtre en retard) --- */}
      {emprunts.enRetard > 0 && (
        <Alert variant="danger" className="d-flex align-items-center flex-wrap gap-2">
          <span className="fs-5">⏰</span>
          <span>
            <strong>{emprunts.enRetard} emprunt(s) en retard</strong> — des adhérents ont dépassé
            la date de retour prévue (14 jours).
          </span>
          <Button as={Link} to="/admin/emprunts?statut=en_retard" variant="outline-danger" size="sm" className="ms-auto fw-bold">
            Voir les retards →
          </Button>
        </Alert>
      )}

      {/* --- Chiffres clés --- */}
      <Row>
        <Carte titre="Livres" valeur={livres.total} couleur="bg-primary" icone="📚" />
        <Carte
          titre="Exemplaires disponibles"
          valeur={`${livres.disponibles}/${livres.exemplaires}`}
          couleur="bg-success"
          icone="✅"
        />
        <Carte titre="Adhérents" valeur={utilisateurs.adherents} couleur="bg-info" icone="👤" />
        <Carte titre="Emprunts en cours" valeur={emprunts.enCours} couleur="bg-warning" icone="📖" />
      </Row>
      <Row>
        <Carte titre="Emprunts en retard" valeur={emprunts.enRetard} couleur="bg-danger" icone="⏰" />
        <Carte titre="Livres rendus" valeur={emprunts.retournes} couleur="bg-secondary" icone="↩️" />
        <Carte titre="Catégories" valeur={livres.categories} couleur="bg-dark" icone="🏷️" />
        <Carte
          titre="Livres épuisés"
          valeur={livres.epuises}
          couleur={livres.epuises > 0 ? 'bg-danger' : 'bg-success'}
          icone="🚫"
        />
      </Row>

      <Row className="mt-2">
        {/* --- Top livres --- */}
        <Col lg={6} className="mb-4">
          <Card className="shadow-sm border-0 h-100">
            <Card.Header className="fw-semibold">🏆 Livres les plus empruntés</Card.Header>
            <Card.Body className="p-0">
              <Table hover className="mb-0 align-middle">
                <tbody>
                  {topLivres.length === 0 && (
                    <tr>
                      <td className="text-muted text-center py-3">Aucun emprunt</td>
                    </tr>
                  )}
                  {topLivres.map((l, i) => (
                    <tr key={l.titre}>
                      <td className="text-muted ps-3" style={{ width: 40 }}>
                        {i + 1}
                      </td>
                      <td>{l.titre}</td>
                      <td className="text-end pe-3">
                        <Badge bg="primary">{l.nbEmprunts}</Badge>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </Table>
            </Card.Body>
          </Card>
        </Col>

        {/* --- Par catégorie --- */}
        <Col lg={6} className="mb-4">
          <Card className="shadow-sm border-0 h-100">
            <Card.Header className="fw-semibold">🏷️ Emprunts par catégorie</Card.Header>
            <Card.Body className="p-0">
              <Table hover className="mb-0 align-middle">
                <tbody>
                  {empruntsParCategorie.length === 0 && (
                    <tr>
                      <td className="text-muted text-center py-3">Aucune donnée</td>
                    </tr>
                  )}
                  {empruntsParCategorie.map((c) => (
                    <tr key={c.nom}>
                      <td className="ps-3">{c.nom}</td>
                      <td className="text-end pe-3">
                        <Badge bg="secondary">{c.nbEmprunts}</Badge>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </Table>
            </Card.Body>
          </Card>
        </Col>
      </Row>

      {/* --- Derniers emprunts --- */}
      <Card className="shadow-sm border-0">
        <Card.Header className="fw-semibold">🕒 Derniers emprunts enregistrés</Card.Header>
        <Card.Body className="p-0">
          <Table hover className="mb-0 align-middle">
            <thead className="table-light">
              <tr>
                <th className="ps-3">Adhérent</th>
                <th>Livre</th>
                <th>Emprunt</th>
                <th>Retour prévu</th>
                <th className="text-end pe-3">Statut</th>
              </tr>
            </thead>
            <tbody>
              {derniersEmprunts.length === 0 && (
                <tr>
                  <td colSpan={5} className="text-muted text-center py-3">
                    Aucun emprunt
                  </td>
                </tr>
              )}
              {derniersEmprunts.map((e) => (
                <tr key={e.id}>
                  <td className="ps-3">{e.membre}</td>
                  <td>{e.titre}</td>
                  <td>{e.dateEmprunt}</td>
                  <td>{e.dateRetourPrevue}</td>
                  <td className="text-end pe-3">
                    <Badge bg={badgeStatut(e.statut)}>{labelStatut(e.statut)}</Badge>
                  </td>
                </tr>
              ))}
            </tbody>
          </Table>
        </Card.Body>
      </Card>
    </div>
  );
}
