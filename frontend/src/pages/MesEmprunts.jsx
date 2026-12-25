import { useEffect, useState, useCallback } from 'react';
import { Container, Table, Badge, Button, Spinner, Alert } from 'react-bootstrap';
import api from '../api/client';

/**
 * Page Mes emprunts : GET /api/emprunts/me (jeton automatique)
 * Liste les emprunts de l'utilisateur connecté avec leur statut calculé
 * et permet de retourner un livre (POST /api/emprunts/{id}/retour).
 */
export default function MesEmprunts() {
  const [emprunts, setEmprunts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [erreur, setErreur] = useState(null);
  const [message, setMessage] = useState(null);
  const [enCoursId, setEnCoursId] = useState(null);

  const charger = useCallback(() => {
    setLoading(true);
    setErreur(null);
    api
      .get('/api/emprunts/me')
      .then((r) => setEmprunts(r.data))
      .catch((err) => {
        if (err.response && err.response.status === 401) {
          setErreur('Veuillez vous connecter pour voir vos emprunts.');
        } else {
          setErreur('Impossible de charger vos emprunts.');
        }
      })
      .finally(() => setLoading(false));
  }, []);

  useEffect(() => {
    charger();
  }, [charger]);

  async function retourner(emprunt) {
    setEnCoursId(emprunt.id);
    setMessage(null);
    setErreur(null);
    try {
      await api.post(`/api/emprunts/${emprunt.id}/retour`);
      setMessage(`✅ Livre retourné : « ${emprunt.bookTitre} »`);
      charger(); // recharge la liste (le stock du livre a bougé aussi)
    } catch (err) {
      const msg =
        err.response && err.response.data && err.response.data.error
          ? err.response.data.error
          : 'Impossible de retourner ce livre.';
      setErreur(msg);
    } finally {
      setEnCoursId(null);
    }
  }

  // Badges de statut (règles métier calculées côté backend)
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
    <Container fluid>
      <h2 className="mb-4">Mes emprunts</h2>

      {message && (
        <Alert variant="success" onClose={() => setMessage(null)} dismissible>
          {message}
        </Alert>
      )}

      {loading && (
        <div className="text-center py-5">
          <Spinner animation="border" variant="primary" />
          <p className="mt-3 text-muted">Chargement de vos emprunts...</p>
        </div>
      )}

      {!loading && erreur && <Alert variant="danger">{erreur}</Alert>}

      {!loading && !erreur && emprunts.length === 0 && (
        <Alert variant="info">
          Vous n’avez encore emprunté aucun livre. Rendez-vous au catalogue !
        </Alert>
      )}

      {!loading && !erreur && emprunts.length > 0 && (
        <Table striped hover responsive className="align-middle bg-white shadow-sm">
          <thead className="table-dark">
            <tr>
              <th>Livre</th>
              <th>Emprunté le</th>
              <th>Retour prévu</th>
              <th>Retour réel</th>
              <th>Statut</th>
              <th className="text-end">Action</th>
            </tr>
          </thead>
          <tbody>
            {emprunts.map((e) => (
              <tr key={e.id}>
                <td>
                  <strong>{e.bookTitre}</strong>
                </td>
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
      )}
    </Container>
  );
}
