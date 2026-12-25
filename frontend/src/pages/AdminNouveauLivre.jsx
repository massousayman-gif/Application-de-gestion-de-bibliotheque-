import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Container, Card, Form, Button, Alert, Spinner } from 'react-bootstrap';
import { useForm } from 'react-hook-form';
import api, { getUser } from '../api/client';

/**
 * Page Admin : Ajouter un livre — POST /api/books (ROLE_ADMIN requis).
 * Le backend renvoie 401 sans jeton et 403 si l'utilisateur n'est pas admin.
 */
export default function AdminNouveauLivre() {
  const navigate = useNavigate();
  const [categories, setCategories] = useState([]);
  const [erreur, setErreur] = useState(null);
  const [message, setMessage] = useState(null);
  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isSubmitting },
  } = useForm({
    defaultValues: {
      titre: '',
      auteur: '',
      isbn: '',
      quantiteDisponible: 1,
      categorieId: '',
    },
  });

  const utilisateur = getUser();
  const estAdmin = utilisateur && utilisateur.roles?.includes('ROLE_ADMIN');

  useEffect(() => {
    api
      .get('/api/categories')
      .then((r) => setCategories(r.data))
      .catch(() => {});
  }, []);

  async function onSubmit(values) {
    setErreur(null);
    setMessage(null);
    try {
      const payload = {
        titre: values.titre,
        auteur: values.auteur,
        quantiteDisponible: Number(values.quantiteDisponible),
      };
      if (values.isbn) payload.isbn = values.isbn;
      if (values.categorieId) payload.categorieId = Number(values.categorieId);

      const r = await api.post('/api/books', payload);
      setMessage(`✅ Livre « ${r.data.titre} » créé avec succès (id ${r.data.id}).`);
      reset(); // vide le formulaire
    } catch (err) {
      const status = err.response ? err.response.status : 0;
      if (status === 401) {
        setErreur('Vous devez être connecté.');
      } else if (status === 403) {
        setErreur('Accès refusé : réservé à l’administrateur (403).');
      } else if (err.response && err.response.data && err.response.data.error) {
        setErreur(err.response.data.error);
      } else {
        setErreur('Impossible de créer le livre. Le serveur est-il démarré ?');
      }
    }
  }

  return (
    <Container style={{ maxWidth: 640 }}>
      <h2 className="mb-4">Ajouter un livre</h2>

      {!estAdmin && (
        <Alert variant="warning">
          Cette page est réservée à l’administrateur. Connectez-vous avec{' '}
          <code>admin@biblio.ma</code>.
        </Alert>
      )}

      {message && <Alert variant="success">{message}</Alert>}
      {erreur && <Alert variant="danger">{erreur}</Alert>}

      <Card className="shadow-sm">
        <Card.Body className="p-4">
          <Form noValidate onSubmit={handleSubmit(onSubmit)}>
            <Form.Group className="mb-3" controlId="titre">
              <Form.Label>Titre *</Form.Label>
              <Form.Control
                type="text"
                placeholder="Ex : Le Petit Prince"
                isInvalid={!!errors.titre}
                {...register('titre', { required: 'Le titre est obligatoire' })}
              />
              <Form.Control.Feedback type="invalid">
                {errors.titre?.message}
              </Form.Control.Feedback>
            </Form.Group>

            <Form.Group className="mb-3" controlId="auteur">
              <Form.Label>Auteur *</Form.Label>
              <Form.Control
                type="text"
                placeholder="Ex : Antoine de Saint-Exupéry"
                isInvalid={!!errors.auteur}
                {...register('auteur', { required: 'L’auteur est obligatoire' })}
              />
              <Form.Control.Feedback type="invalid">
                {errors.auteur?.message}
              </Form.Control.Feedback>
            </Form.Group>

            <Form.Group className="mb-3" controlId="isbn">
              <Form.Label>ISBN</Form.Label>
              <Form.Control
                type="text"
                placeholder="Ex : 9782070612758"
                {...register('isbn')}
              />
            </Form.Group>

            <Form.Group className="mb-3" controlId="quantite">
              <Form.Label>Nombre d’exemplaires *</Form.Label>
              <Form.Control
                type="number"
                min="1"
                isInvalid={!!errors.quantiteDisponible}
                {...register('quantiteDisponible', {
                  required: 'Quantité obligatoire',
                  min: { value: 1, message: 'Minimum 1 exemplaire' },
                })}
              />
              <Form.Control.Feedback type="invalid">
                {errors.quantiteDisponible?.message}
              </Form.Control.Feedback>
            </Form.Group>

            <Form.Group className="mb-4" controlId="categorie">
              <Form.Label>Catégorie</Form.Label>
              <Form.Select {...register('categorieId')}>
                <option value="">— Aucune catégorie —</option>
                {categories.map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.nom}
                  </option>
                ))}
              </Form.Select>
            </Form.Group>

            <div className="d-flex gap-2">
              <Button variant="primary" type="submit" disabled={isSubmitting}>
                {isSubmitting ? (
                  <>
                    <Spinner animation="border" size="sm" className="me-2" />
                    Création...
                  </>
                ) : (
                  '➕ Créer le livre'
                )}
              </Button>
              <Button variant="outline-secondary" onClick={() => navigate('/')}>
                Retour au catalogue
              </Button>
            </div>
          </Form>
        </Card.Body>
      </Card>
    </Container>
  );
}
