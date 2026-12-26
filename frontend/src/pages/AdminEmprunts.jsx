import { useEffect, useState, useCallback } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Card, Table, Button, Form, Alert, Spinner, Badge, Row, Col } from 'react-bootstrap';
import api from '../api/client';

/**
 * Emprunts (admin) — selon le plan / CdC :
 *   - GET    /api/admin/emprunts?statut=...   → liste + filtres
 *   - POST   /api/admin/emprunts             → enregistrer un emprunt pour un adhérent
 *   - PATCH  /api/admin/emprunts/{id}/retour → enregistrer un retour
 * L'adhérent ne consulte que ses propres emprunts (page « Mes emprunts »).
 */
export default function AdminEmprunts() {
  const [searchParams] = useSearchParams();
  const [emprunts, setEmprunts] = useState([]);
  const [utilisateurs, setUtilisateurs] = useState([]);
  const [livres, setLivres] = useState([]);
  const [chargement, setChargement] = useState(true);
  const [erreur, setErreur] = useState('');
  const [succes, setSucces] = useState('');
  // Filtre initial : ?statut=en_retard (lien depuis le tableau de bord)
  const [filtre, setFiltre] = useState(searchParams.get('statut') || '');
  const [recherche, setRecherche] = useState('');
  const [enCoursId, setEnCoursId] = useState(null);

  // Formulaire nouvel emprunt
  const [userId, setUserId] = useState('');
  const [bookId, setBookId] = useState('');
  const [envoi, setEnvoi] = useState(false);

  const charger = useCallback(() => {
    setChargement(true);
    setErreur('');
    const url = filtre ? `/api/admin/emprunts?statut=${filtre}` : '/api/admin/emprunts';
    api
      .get(url)
      .then((r) => setEmprunts(r.data))
      .catch((e) => setErreur(messageErreur(e)))
      .finally(() => setChargement(false));
  }, [filtre]);

  useEffect(() => {
    charger();
  }, [charger]);

  // Listses pour les 2 selects du formulaire
  useEffect(() => {
    api.get('/api/admin/utilisateurs').then((r) => setUtilisateurs(r.data)).catch(() => {});
    api.get('/api/books').then((r) => setLivres(r.data)).catch(() => {});
  }, []);

  function messageErreur(e) {
    const status = e.response?.status;
    const backend = e.response?.data?.error;
    if (status === 403) return 'Accès refusé : réservé aux administrateurs.';
    if (status === 401) return 'Session expirée, reconnectez-vous.';
    if (status === 409 || status === 404 || status === 400) return backend || 'Requête refusée.';
    return 'Erreur réseau, réessayez.';
  }

  function afficherSucces(msg) {
    setSucces(msg);
    setTimeout(() => setSucces(''), 4000);
  }

  // --- POST /api/admin/emprunts (201) ---
  async function enregistrerEmprunt(e) {
    e.preventDefault();
    setErreur('');
    if (!userId || !bookId) return;
    setEnvoi(true);
    try {
      const r = await api.post('/api/admin/emprunts', {
        userId: Number(userId),
        bookId: Number(bookId),
      });
      afficherSucces(
        `✅ Emprunt enregistré — retour prévu le ${new Date(
          r.data.dateRetourPrevue
        ).toLocaleDateString('fr-FR')} (14 jours).`
      );
      setUserId('');
      setBookId('');
      charger();
    } catch (err) {
      setErreur(messageErreur(err));
    } finally {
      setEnvoi(false);
    }
  }

  // --- PATCH /api/admin/emprunts/{id}/retour (200) ---
  async function retourner(emprunt) {
    setEnCoursId(emprunt.id);
    setErreur('');
    try {
      await api.patch(`/api/admin/emprunts/${emprunt.id}/retour`);
      afficherSucces(`✅ Retour enregistré : « ${emprunt.bookTitre} » (stock +1)`);
      charger();
    } catch (err) {
      setErreur(messageErreur(err));
    } finally {
      setEnCoursId(null);
    }
  }

  function badgeStatut(statut) {
    switch (statut) {
      case 'en_retard':
        return <Badge bg="danger">🔴 En retard</Badge>;
      case 'retourne':
        return <Badge bg="success">✅ Retourné</Badge>;
      default:
        return <Badge bg="info">🟢 En cours</Badge>;
    }
  }

  function formatDate(iso) {
    if (!iso) return '—';
    return new Date(iso).toLocaleDateString('fr-FR');
  }

  return (
    <>
      <h2 className="mb-4">Gestion des emprunts</h2>

      {succes && <Alert variant="success">{succes}</Alert>}
      {erreur && <Alert variant="danger">{erreur}</Alert>}

      {/* ---------- Formulaire : enregistrer un emprunt ---------- */}
      <Card className="shadow-sm mb-4">
        <Card.Header>➕ Enregistrer un emprunt</Card.Header>
        <Card.Body>
          <Form onSubmit={enregistrerEmprunt}>
            <Row className="g-3 align-items-end">
              <Col md={5}>
                <Form.Label>Adhérent</Form.Label>
                <Form.Select value={userId} onChange={(e) => setUserId(e.target.value)} required>
                  <option value="">— Choisir un adhérent —</option>
                  {utilisateurs
                    .filter((u) => u.role !== 'ROLE_ADMIN')
                    .map((u) => (
                      <option key={u.id} value={u.id}>
                        {u.prenom} {u.nom} ({u.email})
                      </option>
                    ))}
                </Form.Select>
              </Col>
              <Col md={5}>
                <Form.Label>Livre</Form.Label>
                <Form.Select value={bookId} onChange={(e) => setBookId(e.target.value)} required>
                  <option value="">— Choisir un livre —</option>
                  {livres.map((l) => (
                    <option key={l.id} value={l.id} disabled={l.quantiteDisponible <= 0}>
                      {l.titre}
                      {l.quantiteDisponible <= 0 ? ' (rupture de stock)' : ` (${l.quantiteDisponible} dispo.)`}
                    </option>
                  ))}
                </Form.Select>
              </Col>
              <Col md={2}>
                <Button type="submit" variant="primary" className="w-100 text-nowrap" disabled={envoi}>
                  {envoi ? 'Envoi...' : 'Enregistrer'}
                </Button>
              </Col>
            </Row>
          </Form>
        </Card.Body>
      </Card>

      {/* ---------- Liste + filtres + recherche ---------- */}
      <div className="d-flex flex-wrap gap-2 mb-3 align-items-center">
        {[
          ['', 'Tous'],
          ['en_cours', 'En cours'],
          ['en_retard', 'En retard'],
          ['retourne', 'Retourné'],
        ].map(([valeur, label]) => (
          <Button
            key={valeur}
            size="sm"
            variant={filtre === valeur ? 'primary' : 'outline-primary'}
            onClick={() => setFiltre(valeur)}
          >
            {label}
          </Button>
        ))}
        <Form.Control
          type="search"
          placeholder="🔍 Adhérent ou livre..."
          value={recherche}
          onChange={(e) => setRecherche(e.target.value)}
          className="ms-auto"
          style={{ maxWidth: 260 }}
        />
      </div>

      {(() => {
        // Recherche client : nom d'adhérent ou titre de livre
        const q = recherche.trim().toLowerCase();
        const liste = q
          ? emprunts.filter(
              (e) =>
                (e.userName || '').toLowerCase().includes(q) ||
                (e.userEmail || '').toLowerCase().includes(q) ||
                (e.bookTitre || '').toLowerCase().includes(q)
            )
          : emprunts;

        if (chargement) {
          return (
            <div className="text-center py-5">
              <Spinner animation="border" variant="primary" />
              <p className="mt-3 text-muted">Chargement des emprunts...</p>
            </div>
          );
        }
        if (liste.length === 0) {
          return (
            <Alert variant="info">
              {q ? `Aucun emprunt ne correspond à « ${recherche} ».` : 'Aucun emprunt pour ce filtre.'}
            </Alert>
          );
        }
        return (
          <Card className="shadow-sm">
            <Table hover responsive className="mb-0 align-middle">
              <thead className="table-dark">
                <tr>
                  <th>#</th>
                  <th>Adhérent</th>
                  <th>Livre</th>
                  <th>Emprunté le</th>
                  <th>Retour prévu</th>
                  <th>Retour réel</th>
                  <th>Statut</th>
                  <th className="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                {liste.map((e) => (
                  <tr key={e.id}>
                    <td>{e.id}</td>
                    <td>
                      <strong>{e.userName || e.userEmail}</strong>
                    </td>
                    <td>{e.bookTitre}</td>
                    <td>{formatDate(e.dateEmprunt)}</td>
                    <td>{formatDate(e.dateRetourPrevue)}</td>
                    <td>{formatDate(e.dateRetourEffective)}</td>
                    <td>{badgeStatut(e.statut)}</td>
                    <td className="text-end">
                      {e.statut !== 'retourne' && (
                        <Button
                          variant="outline-success"
                          size="sm"
                          disabled={enCoursId === e.id}
                          onClick={() => retourner(e)}
                        >
                          {enCoursId === e.id ? 'Retour...' : '📥 Retourner'}
                        </Button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </Table>
          </Card>
        );
      })()}
    </>
  );
}
