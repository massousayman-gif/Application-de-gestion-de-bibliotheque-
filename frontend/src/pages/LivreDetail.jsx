import { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { Container, Card, Badge, Button, Spinner, Alert, Row, Col } from 'react-bootstrap';
import api from '../api/client';

/**
 * Page Détail d'un livre : GET /api/books/{id}
 * Consultation seule : l'enregistrement des emprunts est fait par
 * l'Administrateur (plan / CdC) — voir la page « Emprunts » de l'admin.
 */
export default function LivreDetail() {
  const { id } = useParams();
  const [livre, setLivre] = useState(null);
  const [loading, setLoading] = useState(true);
  const [erreur, setErreur] = useState(null);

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
              <Alert variant="info" className="d-inline-block text-start mb-0">
                📖 Pour emprunter ce livre, adressez-vous au bibliothécaire :
                l’emprunt est enregistré par l’<strong>administrateur</strong>.
              </Alert>
            </Col>
          </Row>
        </Card.Body>
      </Card>
    </Container>
  );
}
