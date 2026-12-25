import { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { Container, Card, Badge, Button, Spinner, Alert, Row, Col } from 'react-bootstrap';
import api, { getToken } from '../api/client';

/**
 * Page Détail d'un livre : GET /api/books/{id}
 * Bouton "Emprunter" : POST /api/emprunts { bookId } — le jeton est
 * ajouté automatiquement par l'intercepteur axios.
 */
export default function LivreDetail() {
  const { id } = useParams();
  const [livre, setLivre] = useState(null);
  const [loading, setLoading] = useState(true);
  const [erreur, setErreur] = useState(null);
  const [message, setMessage] = useState(null);
  const [erreurEmprunt, setErreurEmprunt] = useState(null);
  const [enCours, setEnCours] = useState(false);

  const connecte = !!getToken();

  function charger() {
    setLoading(true);
    setErreur(null);
    api
      .get(`/api/books/${id}`)
      .then((reponse) => setLivre(reponse.data))
      .catch((err) => {
        if (err.response && err.response.status === 404) {
          setErreur('Livre introuvable (404).');
        } else {
          setErreur('Impossible de charger le livre. Le serveur Symfony est-il démarré ?');
        }
      })
      .finally(() => setLoading(false));
  }

  useEffect(() => {
    charger();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id]);

  async function emprunter() {
    setMessage(null);
    setErreurEmprunt(null);
    setEnCours(true);
    try {
      const r = await api.post('/api/emprunts', { bookId: Number(id) });
      setMessage(
        `✅ Emprunt enregistré ! Retour prévu le ${new Date(
          r.data.dateRetourPrevue
        ).toLocaleDateString('fr-FR')} (14 jours).`
      );
      charger(); // recharge pour afficher le stock décrémenté
    } catch (err) {
      const status = err.response ? err.response.status : 0;
      if (status === 401) {
        setErreurEmprunt('Connectez-vous pour emprunter ce livre.');
      } else if (status === 403) {
        setErreurEmprunt('Accès refusé (403).');
      } else if (err.response && err.response.data && err.response.data.error) {
        // Règles métier renvoyées par EmpruntService (409)
        setErreurEmprunt(err.response.data.error);
      } else {
        setErreurEmprunt('Impossible d\'enregistrer l\'emprunt.');
      }
    } finally {
      setEnCours(false);
    }
  }

  if (loading) {
    return (
      <div className="text-center py-5">
        <Spinner animation="border" variant="primary" />
        <p className="mt-3 text-muted">Chargement du livre...</p>
      </div>
    );
  }

  if (erreur) {
    return (
      <Container>
        <Alert variant="danger">{erreur}</Alert>
        <Button as={Link} to="/" variant="outline-primary">
          ← Retour au catalogue
        </Button>
      </Container>
    );
  }

  return (
    <Container>
      <Button as={Link} to="/" variant="outline-secondary" size="sm" className="mb-3">
        ← Retour au catalogue
      </Button>

      {message && <Alert variant="success">{message}</Alert>}
      {erreurEmprunt && <Alert variant="danger">{erreurEmprunt}</Alert>}

      <Card className="shadow-sm">
        <Card.Body>
          <Row className="align-items-start">
            <Col md={8}>
              <h2 className="mb-2">{livre.titre}</h2>
              <p className="text-muted mb-1">✍️ {livre.auteur}</p>
              <p className="text-muted mb-3">ISBN : {livre.isbn}</p>

              {livre.categorie && (
                <Badge bg="secondary" className="me-2">
                  {livre.categorie.nom}
                </Badge>
              )}
            </Col>

            <Col md={4} className="text-md-end">
              {livre.quantiteDisponible > 0 ? (
                <Badge bg="success" className="fs-6">
                  Disponible ({livre.quantiteDisponible})
                </Badge>
              ) : (
                <Badge bg="danger" className="fs-6">
                  Rupture de stock
                </Badge>
              )}
            </Col>
          </Row>

          <hr />

          <Row className="align-items-center">
            <Col sm={6}>
              <strong>Exemplaires totaux :</strong> {livre.quantiteTotale}
              <br />
              <strong>Exemplaires disponibles :</strong> {livre.quantiteDisponible}
            </Col>
            <Col sm={6} className="text-sm-end mt-3 mt-sm-0">
              {livre.quantiteDisponible > 0 ? (
                <Button
                  variant="success"
                  size="lg"
                  disabled={!connecte || enCours}
                  onClick={emprunter}
                >
                  {enCours ? (
                    <>
                      <Spinner animation="border" size="sm" className="me-2" />
                      Traitement...
                    </>
                  ) : connecte ? (
                    '📥 Emprunter ce livre'
                  ) : (
                    '🔐 Connectez-vous pour emprunter'
                  )}
                </Button>
              ) : (
                <Button variant="secondary" size="lg" disabled>
                  Indisponible
                </Button>
              )}
            </Col>
          </Row>
        </Card.Body>
      </Card>
    </Container>
  );
}
