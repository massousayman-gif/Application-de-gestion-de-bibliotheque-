import { useEffect, useState, useCallback } from 'react';
import { Link } from 'react-router-dom';
import { Card, Table, Button, Form, Alert, Spinner, Modal } from 'react-bootstrap';
import api from '../api/client';

/**
 * Gestion des catégories (admin) : GET / POST / PUT / DELETE /api/categories.
 * - Ajout et modification en ligne via un seul formulaire.
 * - Suppression protégée : le backend renvoie 409 si des livres restent
 *   rattachés à la catégorie.
 */
export default function AdminCategories() {
  const [categories, setCategories] = useState([]);
  const [chargement, setChargement] = useState(true);
  const [erreur, setErreur] = useState('');
  const [succes, setSucces] = useState('');

  // Formulaire d'ajout
  const [nouveauNom, setNouveauNom] = useState('');

  // Édition en ligne (id de la catégorie modifiée + sa nouvelle valeur)
  const [enEdition, setEnEdition] = useState(null);
  const [nomEdition, setNomEdition] = useState('');

  // Confirmation de suppression
  const [aSupprimer, setASupprimer] = useState(null);

  const charger = useCallback(() => {
    api
      .get('/api/categories')
      .then((r) => setCategories(r.data))
      .catch(() => setErreur('Impossible de charger les catégories.'))
      .finally(() => setChargement(false));
  }, []);

  useEffect(() => {
    charger();
  }, [charger]);

  // Messages d'erreur métier traduits depuis le code HTTP renvoyé par le backend
  function messageErreur(e) {
    const status = e.response?.status;
    const backend = e.response?.data?.error;
    if (status === 403) return "Accès refusé : réservé aux administrateurs.";
    if (status === 401) return "Session expirée, reconnectez-vous.";
    if (status === 422 || status === 409 || status === 400) return backend || 'Requête refusée.';
    return 'Erreur réseau, réessayez.';
  }

  function afficherSucces(msg) {
    setSucces(msg);
    setTimeout(() => setSucces(''), 4000);
  }

  // --- Ajout : POST /api/categories (201) ---
  async function ajouter(e) {
    e.preventDefault();
    setErreur('');
    if (!nouveauNom.trim()) return;
    try {
      await api.post('/api/categories', { nom: nouveauNom.trim() });
      setNouveauNom('');
      afficherSucces(`Catégorie "${nouveauNom.trim()}" créée.`);
      charger();
    } catch (err) {
      setErreur(messageErreur(err));
    }
  }

  // --- Modification : PUT /api/categories/{id} (200) ---
  async function enregistrerEdition(id) {
    setErreur('');
    if (!nomEdition.trim()) return;
    try {
      await api.put(`/api/categories/${id}`, { nom: nomEdition.trim() });
      setEnEdition(null);
      afficherSucces('Catégorie modifiée.');
      charger();
    } catch (err) {
      setErreur(messageErreur(err));
    }
  }

  // --- Suppression : DELETE /api/categories/{id} (204 / 409) ---
  async function supprimer() {
    if (!aSupprimer) return;
    setErreur('');
    try {
      await api.delete(`/api/categories/${aSupprimer.id}`);
      afficherSucces(`Catégorie "${aSupprimer.nom}" supprimée.`);
      setASupprimer(null);
      charger();
    } catch (err) {
      setASupprimer(null);
      setErreur(messageErreur(err));
    }
  }

  if (chargement) {
    return (
      <div className="text-center mt-5">
        <Spinner animation="border" /> <p className="mt-2">Chargement…</p>
      </div>
    );
  }

  return (
    <div>
      <div className="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2>🏷️ Gestion des catégories</h2>
        <Button as={Link} to="/admin/statistiques" variant="outline-secondary" size="sm">
          ← Tableau de bord
        </Button>
      </div>

      {succes && <Alert variant="success">{succes}</Alert>}
      {erreur && <Alert variant="danger">{erreur}</Alert>}

      {/* --- Formulaire d'ajout --- */}
      <Card className="shadow-sm border-0 mb-4">
        <Card.Header className="fw-semibold">➕ Ajouter une catégorie</Card.Header>
        <Card.Body>
          <Form onSubmit={ajouter} className="d-flex gap-2 flex-wrap">
            <Form.Control
              type="text"
              placeholder="Nom de la catégorie (ex: Philosophie)"
              value={nouveauNom}
              onChange={(e) => setNouveauNom(e.target.value)}
              style={{ maxWidth: 380 }}
            />
            <Button type="submit" variant="primary" disabled={!nouveauNom.trim()}>
              Ajouter
            </Button>
          </Form>
        </Card.Body>
      </Card>

      {/* --- Liste --- */}
      <Card className="shadow-sm border-0">
        <Card.Header className="fw-semibold">
          📋 Catégories existantes ({categories.length})
        </Card.Header>
        <Card.Body className="p-0">
          <Table hover className="mb-0 align-middle">
            <thead className="table-light">
              <tr>
                <th className="ps-3" style={{ width: 70 }}>ID</th>
                <th>Nom</th>
                <th className="text-end pe-3">Actions</th>
              </tr>
            </thead>
            <tbody>
              {categories.length === 0 && (
                <tr>
                  <td colSpan={3} className="text-muted text-center py-3">
                    Aucune catégorie
                  </td>
                </tr>
              )}
              {categories.map((c) => (
                <tr key={c.id}>
                  <td className="ps-3 text-muted">{c.id}</td>
                  <td>
                    {enEdition === c.id ? (
                      <Form.Control
                        type="text"
                        size="sm"
                        value={nomEdition}
                        onChange={(e) => setNomEdition(e.target.value)}
                        onKeyDown={(e) => {
                          if (e.key === 'Enter') enregistrerEdition(c.id);
                          if (e.key === 'Escape') setEnEdition(null);
                        }}
                        autoFocus
                        style={{ maxWidth: 320 }}
                      />
                    ) : (
                      c.nom
                    )}
                  </td>
                  <td className="text-end pe-3">
                    {enEdition === c.id ? (
                      <>
                        <Button
                          size="sm"
                          variant="success"
                          className="me-2"
                          onClick={() => enregistrerEdition(c.id)}
                        >
                          💾 Enregistrer
                        </Button>
                        <Button size="sm" variant="outline-secondary" onClick={() => setEnEdition(null)}>
                          Annuler
                        </Button>
                      </>
                    ) : (
                      <>
                        <Button
                          size="sm"
                          variant="outline-primary"
                          className="me-2"
                          onClick={() => {
                            setEnEdition(c.id);
                            setNomEdition(c.nom);
                            setErreur('');
                          }}
                        >
                          ✏️ Modifier
                        </Button>
                        <Button size="sm" variant="outline-danger" onClick={() => setASupprimer(c)}>
                          🗑️ Supprimer
                        </Button>
                      </>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </Table>
        </Card.Body>
      </Card>

      {/* --- Confirmation de suppression --- */}
      <Modal show={!!aSupprimer} onHide={() => setASupprimer(null)} centered>
        <Modal.Header closeButton>
          <Modal.Title>Confirmer la suppression</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          Voulez-vous vraiment supprimer la catégorie <strong>« {aSupprimer?.nom} »</strong> ?
          <br />
          <span className="text-muted small">
            (Refusé avec un message d'erreur si des livres lui sont encore rattachés.)
          </span>
        </Modal.Body>
        <Modal.Footer>
          <Button variant="outline-secondary" onClick={() => setASupprimer(null)}>
            Annuler
          </Button>
          <Button variant="danger" onClick={supprimer}>
            Supprimer
          </Button>
        </Modal.Footer>
      </Modal>
    </div>
  );
}
