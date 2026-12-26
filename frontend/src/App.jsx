import { useEffect, useState } from 'react';
import { BrowserRouter, Routes, Route, NavLink, useNavigate, useLocation } from 'react-router-dom';
import { Navbar, Nav, Container, Button } from 'react-bootstrap';
import Catalogue from './pages/Catalogue';
import LivreDetail from './pages/LivreDetail';
import Login from './pages/Login';
import MesEmprunts from './pages/MesEmprunts';
import AdminNouveauLivre from './pages/AdminNouveauLivre';
import Statistiques from './pages/Statistiques';
import AdminCategories from './pages/AdminCategories';
import AdminEmprunts from './pages/AdminEmprunts';
import AdminAdherents from './pages/AdminAdherents';
import api, { getToken, clearToken, getUser, setUser, clearUser } from './api/client';

/**
 * Barre de navigation : affiche "Connexion" si pas de jeton,
 * sinon le nom de l'utilisateur connecté + bouton "Déconnexion".
 */
function Menu() {
  const navigate = useNavigate();
  const location = useLocation();
  const [connecte, setConnecte] = useState(!!getToken());
  const [utilisateur, setUtilisateur] = useState(getUser());
  const [nbRetards, setNbRetards] = useState(0); // emprunts en retard (admin)

  // Se recalcule à chaque changement de page (retour de Login, etc.)
  useEffect(() => {
    setConnecte(!!getToken());
    setUtilisateur(getUser());
  }, [location]);

  // Au chargement : si jeton présent mais profil absent (ex: premier affichage
  // après un refresh), on reinterroge GET /api/me pour récupérer le nom.
  useEffect(() => {
    if (getToken() && !getUser()) {
      api
        .get('/api/me')
        .then((r) => {
          setUser(r.data);
          setUtilisateur(r.data);
        })
        .catch(() => {});
    }
  }, []);

  // Badge "en retard" : le backend calcule, React affiche seulement
  useEffect(() => {
    if (utilisateur && utilisateur.roles?.includes('ROLE_ADMIN')) {
      api
        .get('/api/admin/statistiques')
        .then((r) => setNbRetards(r.data.emprunts.enRetard))
        .catch(() => setNbRetards(0));
    } else {
      setNbRetards(0);
    }
  }, [utilisateur, location]);

  function deconnexion() {
    clearToken();
    clearUser();
    setConnecte(false);
    setUtilisateur(null);
    navigate('/');
  }

  return (
    <Navbar bg="dark" variant="dark" expand="lg" sticky="top" className="emsi-navbar">
      <Container>
        <Navbar.Brand as={NavLink} to="/">
          📚 Bibliothèque EMSI
        </Navbar.Brand>
        <Navbar.Toggle aria-controls="menu-principal" />
        <Navbar.Collapse id="menu-principal">
          <Nav className="me-auto">
            <Nav.Link as={NavLink} to="/" end>
              Catalogue
            </Nav.Link>
            {connecte && !utilisateur?.roles?.includes('ROLE_ADMIN') && (
              <Nav.Link as={NavLink} to="/mes-emprunts">
                Mes emprunts
              </Nav.Link>
            )}
            {utilisateur && utilisateur.roles?.includes('ROLE_ADMIN') && (
              <>
                <Nav.Link as={NavLink} to="/admin/emprunts">
                  Emprunts
                  {nbRetards > 0 && (
                    <span className="badge bg-danger ms-1" title="Emprunts en retard">
                      🔴 {nbRetards}
                    </span>
                  )}
                </Nav.Link>
                <Nav.Link as={NavLink} to="/admin/statistiques">
                  Tableau de bord
                </Nav.Link>
                <Nav.Link as={NavLink} to="/admin/adherents">
                  Adhérents
                </Nav.Link>
                <Nav.Link as={NavLink} to="/admin/categories">
                  Catégories
                </Nav.Link>
                <Nav.Link as={NavLink} to="/admin/livres/nouveau">
                  + Nouveau livre
                </Nav.Link>
              </>
            )}
          </Nav>
          <Nav>
            {connecte ? (
              <>
                <Navbar.Text className="me-3">
                  👤 {utilisateur ? `${utilisateur.prenom} ${utilisateur.nom}` : '...'}
                  {utilisateur && utilisateur.roles?.includes('ROLE_ADMIN') && (
                    <span className="badge bg-warning text-dark ms-2">Admin</span>
                  )}
                </Navbar.Text>
                <Button variant="outline-light" size="sm" onClick={deconnexion}>
                  Déconnexion
                </Button>
              </>
            ) : (
              <Nav.Link as={NavLink} to="/login">
                Connexion
              </Nav.Link>
            )}
          </Nav>
        </Navbar.Collapse>
      </Container>
    </Navbar>
  );
}

/**
 * Layout principal : barre de navigation + routes React.
 * Chaque page du projet aura sa propre Route ici.
 */
export default function App() {
  return (
    <BrowserRouter>
      <Menu />

      <Container className="mt-4 mb-5">
        <Routes>
          <Route path="/" element={<Catalogue />} />
          <Route path="/livres/:id" element={<LivreDetail />} />
          <Route path="/login" element={<Login />} />
          <Route path="/mes-emprunts" element={<MesEmprunts />} />
          <Route path="/admin/livres/nouveau" element={<AdminNouveauLivre />} />
          <Route path="/admin/emprunts" element={<AdminEmprunts />} />
          <Route path="/admin/adherents" element={<AdminAdherents />} />
          <Route path="/admin/statistiques" element={<Statistiques />} />
          <Route path="/admin/categories" element={<AdminCategories />} />
        </Routes>
      </Container>
    </BrowserRouter>
  );
}
