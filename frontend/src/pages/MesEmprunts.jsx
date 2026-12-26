import { useEffect, useState, useCallback } from 'react';
import { Container, Table, Badge, Spinner, Alert } from 'react-bootstrap';
import api from '../api/client';

/**
 * Page Mes emprunts — consultation seule (adhérent) :
 *   GET /api/emprunts/me (jeton automatique)
 * Liste les emprunts de l'utilisateur connecté avec leur statut calculé.
 * Selon le plan, l'enregistrement d'un emprunt ET d'un retour est fait
 * par l'Administrateur uniquement (voir page AdminEmprunts).
 */
export default function MesEmprunts() {
  const [emprunts, setEmprunts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [erreur, setErreur] = useState(null);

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

      {loading && (
        <div className="text-center py-5">
          <Spinner animation="border" variant="primary" />
          <p className="mt-3 text-muted">Chargement de vos emprunts...</p>
        </div>
      )}

      {!loading && erreur && <Alert variant="danger">{erreur}</Alert>}

      {!loading && !erreur && emprunts.length === 0 && (
        <Alert variant="info">
          Vous n’avez encore emprunté aucun livre. Adressez-vous au
          bibliothécaire pour enregistrer un emprunt.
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
              </tr>
            ))}
          </tbody>
        </Table>
      )}
    </Container>
  );
}
