import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Container,
  Row,
  Col,
  Card,
  Badge,
  Form,
  Spinner,
  Alert,
  Button,
} from 'react-bootstrap';
import api from '../api/client';

const LIVRES_PAR_PAGE = 6;

/**
 * Page Catalogue : liste des livres avec recherche, filtre par catégorie,
 * badges de disponibilité, états chargement/erreur/vide et pagination.
 */
export default function Catalogue() {
  const [livres, setLivres] = useState([]);
  const [categories, setCategories] = useState([]);
  const [loading, setLoading] = useState(true);
  const [erreur, setErreur] = useState(null);

  // Recherche avec petit délai (debounce) pour ne pas surcharger l'API
  const [rechercheInput, setRechercheInput] = useState('');
  const [recherche, setRecherche] = useState('');
  const [categorieId, setCategorieId] = useState('');
  const [page, setPage] = useState(1);

  // Debounce : on envoie la recherche à l'API 400ms après la dernière frappe
  useEffect(() => {
    const timer = setTimeout(() => setRecherche(rechercheInput), 400);
    return () => clearTimeout(timer);
  }, [rechercheInput]);

  // Chaque filtre change → retour à la page 1
  useEffect(() => {
    setPage(1);
  }, [recherche, categorieId]);

  // Chargement des données auprès de l'API Symfony
  useEffect(() => {
    setLoading(true);
    setErreur(null);

    const params = {};
    if (recherche) params.q = recherche;
    if (categorieId) params.categorieId = categorieId;

    Promise.all([
      api.get('/api/books', { params }),
      api.get('/api/categories'),
    ])
      .then(([reponseLivres, reponseCategories]) => {
        setLivres(reponseLivres.data);
        setCategories(reponseCategories.data);
      })
      .catch(() => {
        setErreur(
          "Impossible de charger le catalogue. Vérifiez que le serveur Symfony (port 8000) est démarré."
        );
      })
      .finally(() => setLoading(false));
  }, [recherche, categorieId]);

  const totalPages = Math.max(1, Math.ceil(livres.length / LIVRES_PAR_PAGE));
  const livresPage = livres.slice((page - 1) * LIVRES_PAR_PAGE, page * LIVRES_PAR_PAGE);

  return (
    <Container fluid>
      <h2 className="mb-4">Catalogue des livres</h2>

      {/* ---------- Filtres : recherche + catégorie ---------- */}
      <Row className="mb-4 g-3">
        <Col md={6}>
          <Form.Control
            type="search"
            placeholder="🔍 Rechercher par titre, auteur ou ISBN..."
            value={rechercheInput}
            onChange={(e) => setRechercheInput(e.target.value)}
            aria-label="Rechercher un livre"
          />
        </Col>
        <Col md={4}>
          <Form.Select
            value={categorieId}
            onChange={(e) => setCategorieId(e.target.value)}
            aria-label="Filtrer par catégorie"
          >
            <option value="">Toutes les catégories</option>
            {categories.map((cat) => (
              <option key={cat.id} value={cat.id}>
                {cat.nom}
              </option>
            ))}
          </Form.Select>
        </Col>
      </Row>

      {/* ---------- État : chargement ---------- */}
      {loading && (
        <div className="text-center py-5">
          <Spinner animation="border" variant="primary" />
          <p className="mt-3 text-muted">Chargement du catalogue...</p>
        </div>
      )}

      {/* ---------- État : erreur ---------- */}
      {!loading && erreur && (
        <Alert variant="danger">{erreur}</Alert>
      )}

      {/* ---------- État : liste vide ---------- */}
      {!loading && !erreur && livres.length === 0 && (
        <Alert variant="info">
          Aucun livre ne correspond à votre recherche.
        </Alert>
      )}

      {/* ---------- Liste des livres ---------- */}
      {!loading && !erreur && livres.length > 0 && (
        <>
          <Row xs={1} md={2} lg={3} className="g-4">
            {livresPage.map((livre) => (
              <Col key={livre.id}>
                <Card className="h-100 shadow-sm">
                  <Card.Body className="d-flex flex-column">
                    <div className="d-flex justify-content-between align-items-start mb-2">
                      <Card.Title className="mb-0">{livre.titre}</Card.Title>
                      {livre.quantiteDisponible > 0 ? (
                        <Badge bg="success">
                          Disponible ({livre.quantiteDisponible})
                        </Badge>
                      ) : (
                        <Badge bg="danger">Rupture de stock</Badge>
                      )}
                    </div>

                    <Card.Text className="text-muted mb-1">
                      ✍️ {livre.auteur}
                    </Card.Text>
                    <Card.Text className="text-muted small mb-2">
                      ISBN : {livre.isbn}
                    </Card.Text>

                    <div className="mt-auto">
                      {livre.categorie && (
                        <Badge bg="secondary" className="me-2">
                          {livre.categorie.nom}
                        </Badge>
                      )}
                      <span className="small text-muted">
                        {livre.quantiteDisponible}/{livre.quantiteTotale} exemplaires
                      </span>
                      <div className="mt-2">
                        <Link to={`/livres/${livre.id}`} className="btn btn-sm btn-outline-primary">
                          Voir le détail →
                        </Link>
                      </div>
                    </div>
                  </Card.Body>
                </Card>
              </Col>
            ))}
          </Row>

          {/* ---------- Pagination ---------- */}
          {totalPages > 1 && (
            <div className="d-flex justify-content-center align-items-center mt-4 gap-3">
              <Button
                variant="outline-primary"
                size="sm"
                disabled={page === 1}
                onClick={() => setPage(page - 1)}
              >
                ← Précédent
              </Button>
              <span className="small text-muted">
                Page {page} / {totalPages} — {livres.length} livre(s)
              </span>
              <Button
                variant="outline-primary"
                size="sm"
                disabled={page === totalPages}
                onClick={() => setPage(page + 1)}
              >
                Suivant →
              </Button>
            </div>
          )}
        </>
      )}
    </Container>
  );
}
