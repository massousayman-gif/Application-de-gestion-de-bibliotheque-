import { useEffect, useState, useCallback } from 'react';
import { Card, Table, Button, Form, Alert, Spinner, Badge, Modal, Row, Col } from 'react-bootstrap';
import api from '../api/client';

/**
 * Gestion des adhérents (admin) — plan / CdC :
 *   « Adhérents : créer, consulter, modifier, supprimer,
 *     changer un mot de passe oublié — Administrateur »
 *   - Suppression refusée (409) si l'adhérent a un historique d'emprunts.
 */
export default function AdminAdherents() {
  const [adherents, setAdherents] = useState([]);
  const [chargement, setChargement] = useState(true);
  const [erreur, setErreur] = useState('');
  const [succes, setSucces] = useState('');
  const [recherche, setRecherche] = useState('');

  // Formulaire d'ajout
  const [form, setForm] = useState({ prenom: '', nom: '', email: '', password: '' });

  // Modales
  const [aModifier, setAModifier] = useState(null);   // adhérent en édition
  const [aMdp, setAMdp] = useState(null);             // adhérent : mot de passe
  const [aSupprimer, setASupprimer] = useState(null); // adhérent à supprimer
  const [mdp, setMdp] = useState('');
  const [enCours, setEnCours] = useState(false);      // pendant un envoi

  const charger = useCallback(() => {
    setChargement(true);
    setErreur('');
    api
      .get('/api/admin/adherents')
      .then((r) => setAdherents(r.data))
      .catch((e) => setErreur(messageErreur(e)))
      .finally(() => setChargement(false));
  }, []);

  useEffect(() => {
    charger();
  }, [charger]);

  function messageErreur(e) {
    const status = e.response?.status;
    const backend = e.response?.data?.error;
    if (status === 403) return 'Accès refusé : réservé aux administrateurs.';
    if (status === 401) return 'Session expirée, reconnectez-vous.';
    if (status === 422 || status === 409 || status === 400) return backend || 'Requête refusée.';
    return 'Erreur réseau, réessayez.';
  }

  function afficherSucces(msg) {
    setSucces(msg);
    setTimeout(() => setSucces(''), 4000);
  }

  // --- POST /api/admin/adherents (201) ---
  async function ajouter(e) {
    e.preventDefault();
    setErreur('');
    if (!form.prenom || !form.nom || !form.email || !form.password) {
      setErreur('Tous les champs sont requis.');
      return;
    }
    setEnCours(true);
    try {
      await api.post('/api/admin/adherents', form);
      afficherSucces(`✅ Adhérent « ${form.prenom} ${form.nom} » créé.`);
      setForm({ prenom: '', nom: '', email: '', password: '' });
      charger();
    } catch (err) {
      setErreur(messageErreur(err));
    } finally {
      setEnCours(false);
    }
  }

  // --- PUT /api/admin/adherents/{id} (200) ---
  async function modifier(e) {
    e.preventDefault();
    setErreur('');
    setEnCours(true);
    try {
      await api.put(`/api/admin/adherents/${aModifier.id}`, {
        prenom: aModifier.prenom,
        nom: aModifier.nom,
        email: aModifier.email,
      });
      afficherSucces('✅ Fiche mise à jour.');
      setAModifier(null);
      charger();
    } catch (err) {
      setErreur(messageErreur(err));
    } finally {
      setEnCours(false);
    }
  }

  // --- PATCH /api/admin/adherents/{id}/mot-de-passe (200) ---
  async function changerMdp(e) {
    e.preventDefault();
    setErreur('');
    setEnCours(true);
    try {
      await api.patch(`/api/admin/adherents/${aMdp.id}/mot-de-passe`, { password: mdp });
      afficherSucces(`✅ Mot de passe de ${aMdp.prenom} ${aMdp.nom} modifié.`);
      setAMdp(null);
      setMdp('');
    } catch (err) {
      setErreur(messageErreur(err));
    } finally {
      setEnCours(false);
    }
  }

  // --- DELETE /api/admin/adherents/{id} (204 ou 409) ---
  async function supprimer() {
    setErreur('');
    setEnCours(true);
    try {
      await api.delete(`/api/admin/adherents/${aSupprimer.id}`);
      afficherSucces(`✅ Adhérent « ${aSupprimer.prenom} ${aSupprimer.nom} » supprimé.`);
      setASupprimer(null);
      charger();
    } catch (err) {
      // 409 : historique d'emprunts → le message du backend s'affiche
      setErreur(messageErreur(err));
      setASupprimer(null);
    } finally {
      setEnCours(false);
    }
  }

  // Recherche par nom, prénom ou email
  const q = recherche.trim().toLowerCase();
  const liste = q
    ? adherents.filter(
        (a) =>
          `${a.prenom} ${a.nom}`.toLowerCase().includes(q) ||
          (a.email || '').toLowerCase().includes(q)
      )
    : adherents;

  return (
    <>
      <h2 className="mb-4">👥 Gestion des adhérents</h2>

      {succes && <Alert variant="success">{succes}</Alert>}
      {erreur && <Alert variant="danger">{erreur}</Alert>}

      {/* ---------- Formulaire : nouvel adhérent ---------- */}
      <Card className="shadow-sm mb-4">
        <Card.Header>➕ Nouvel adhérent</Card.Header>
        <Card.Body>
          <Form onSubmit={ajouter}>
            <Row className="g-3">
              <Col md={3}>
                <Form.Label>Prénom</Form.Label>
                <Form.Control
                  value={form.prenom}
                  onChange={(e) => setForm({ ...form, prenom: e.target.value })}
                  placeholder="Ex. Imad"
                  required
                />
              </Col>
              <Col md={3}>
                <Form.Label>Nom</Form.Label>
                <Form.Control
                  value={form.nom}
                  onChange={(e) => setForm({ ...form, nom: e.target.value })}
                  placeholder="Ex. Chibane"
                  required
                />
              </Col>
              <Col md={3}>
                <Form.Label>Email</Form.Label>
                <Form.Control
                  type="email"
                  value={form.email}
                  onChange={(e) => setForm({ ...form, email: e.target.value })}
                  placeholder="ex@emsi.ma"
                  required
                />
              </Col>
              <Col md={2}>
                <Form.Label>Mot de passe</Form.Label>
                <Form.Control
                  type="password"
                  value={form.password}
                  onChange={(e) => setForm({ ...form, password: e.target.value })}
                  placeholder="••••••"
                  required
                />
              </Col>
              <Col md={1} className="d-flex align-items-end">
                <Button type="submit" variant="primary" className="w-100 text-nowrap" disabled={enCours}>
                  {enCours ? '...' : 'Ajouter'}
                </Button>
              </Col>
            </Row>
          </Form>
        </Card.Body>
      </Card>

      {/* ---------- Liste + recherche ---------- */}
      <div className="d-flex flex-wrap gap-2 mb-3 align-items-center">
        <strong>{liste.length} compte(s)</strong>
        <Form.Control
          type="search"
          placeholder="🔍 Nom ou email..."
          value={recherche}
          onChange={(e) => setRecherche(e.target.value)}
          className="ms-auto"
          style={{ maxWidth: 260 }}
        />
      </div>

      {chargement ? (
        <div className="text-center py-5">
          <Spinner animation="border" variant="primary" />
          <p className="mt-3 text-muted">Chargement des adhérents...</p>
        </div>
      ) : liste.length === 0 ? (
        <Alert variant="info">
          {q ? `Aucun adhérent ne correspond à « ${recherche} ».` : 'Aucun adhérent enregistré.'}
        </Alert>
      ) : (
        <Card className="shadow-sm">
          <Table hover responsive className="mb-0 align-middle">
            <thead className="table-dark">
              <tr>
                <th>#</th>
                <th>Nom complet</th>
                <th>Email</th>
                <th>Rôle</th>
                <th>Emprunts</th>
                <th className="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              {liste.map((a) => (
                <tr key={a.id}>
                  <td>{a.id}</td>
                  <td>
                    <strong>
                      {a.prenom} {a.nom}
                    </strong>
                  </td>
                  <td>{a.email}</td>
                  <td>
                    {a.role === 'ROLE_ADMIN' ? (
                      <Badge bg="success">Admin</Badge>
                    ) : (
                      <Badge bg="secondary">Adhérent</Badge>
                    )}
                  </td>
                  <td>
                    <Badge bg={a.nbEmprunts > 0 ? 'info' : 'light'} text={a.nbEmprunts > 0 ? '' : 'dark'}>
                      {a.nbEmprunts}
                    </Badge>
                  </td>
                  <td className="text-end text-nowrap">
                    <Button
                      variant="outline-primary"
                      size="sm"
                      className="me-1"
                      onClick={() => setAModifier({ ...a })}
                    >
                      ✏️ Modifier
                    </Button>
                    <Button
                      variant="outline-secondary"
                      size="sm"
                      className="me-1"
                      onClick={() => {
                        setAMdp(a);
                        setMdp('');
                      }}
                    >
                      🔑 Mot de passe
                    </Button>
                    {a.role !== 'ROLE_ADMIN' && (
                      <Button variant="outline-danger" size="sm" onClick={() => setASupprimer(a)}>
                        🗑 Supprimer
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </Table>
        </Card>
      )}

      {/* ---------- Modale : modifier la fiche ---------- */}
      <Modal show={!!aModifier} onHide={() => setAModifier(null)} centered>
        <Modal.Header closeButton>
          <Modal.Title>✏️ Modifier l’adhérent</Modal.Title>
        </Modal.Header>
        <Form onSubmit={modifier}>
          <Modal.Body>
            <Form.Group className="mb-3">
              <Form.Label>Prénom</Form.Label>
              <Form.Control
                value={aModifier?.prenom || ''}
                onChange={(e) => setAModifier({ ...aModifier, prenom: e.target.value })}
                required
              />
            </Form.Group>
            <Form.Group className="mb-3">
              <Form.Label>Nom</Form.Label>
              <Form.Control
                value={aModifier?.nom || ''}
                onChange={(e) => setAModifier({ ...aModifier, nom: e.target.value })}
                required
              />
            </Form.Group>
            <Form.Group>
              <Form.Label>Email</Form.Label>
              <Form.Control
                type="email"
                value={aModifier?.email || ''}
                onChange={(e) => setAModifier({ ...aModifier, email: e.target.value })}
                required
              />
            </Form.Group>
          </Modal.Body>
          <Modal.Footer>
            <Button variant="secondary" onClick={() => setAModifier(null)}>
              Annuler
            </Button>
            <Button type="submit" variant="primary" disabled={enCours}>
              {enCours ? 'Envoi...' : 'Enregistrer'}
            </Button>
          </Modal.Footer>
        </Form>
      </Modal>

      {/* ---------- Modale : mot de passe oublié ---------- */}
      <Modal show={!!aMdp} onHide={() => setAMdp(null)} centered>
        <Modal.Header closeButton>
          <Modal.Title>🔑 Nouveau mot de passe</Modal.Title>
        </Modal.Header>
        <Form onSubmit={changerMdp}>
          <Modal.Body>
            <p className="text-muted">
              Adhérent : <strong>{aMdp?.prenom} {aMdp?.nom}</strong> ({aMdp?.email})
            </p>
            <Form.Group>
              <Form.Label>Nouveau mot de passe (6 caractères min.)</Form.Label>
              <Form.Control
                type="password"
                value={mdp}
                onChange={(e) => setMdp(e.target.value)}
                placeholder="••••••"
                required
                minLength={6}
              />
            </Form.Group>
          </Modal.Body>
          <Modal.Footer>
            <Button variant="secondary" onClick={() => setAMdp(null)}>
              Annuler
            </Button>
            <Button type="submit" variant="primary" disabled={enCours}>
              {enCours ? 'Envoi...' : 'Changer'}
            </Button>
          </Modal.Footer>
        </Form>
      </Modal>

      {/* ---------- Modale : confirmation de suppression ---------- */}
      <Modal show={!!aSupprimer} onHide={() => setASupprimer(null)} centered>
        <Modal.Header closeButton>
          <Modal.Title>🗑 Supprimer l’adhérent</Modal.Title>
        </Modal.Header>
        <Modal.Body>
          Voulez-vous vraiment supprimer{' '}
          <strong>
            {aSupprimer?.prenom} {aSupprimer?.nom}
          </strong>{' '}
          ({aSupprimer?.email}) ?
          <Alert variant="warning" className="mt-3 mb-0">
            ℹ️ Si cet adhérent a <strong>un seul emprunt dans son historique</strong> (même rendu),
            la suppression sera <strong>refusée (409)</strong> — règle du cahier des charges.
          </Alert>
        </Modal.Body>
        <Modal.Footer>
          <Button variant="secondary" onClick={() => setASupprimer(null)}>
            Annuler
          </Button>
          <Button variant="danger" onClick={supprimer} disabled={enCours}>
            {enCours ? 'Suppression...' : 'Supprimer'}
          </Button>
        </Modal.Footer>
      </Modal>
    </>
  );
}
