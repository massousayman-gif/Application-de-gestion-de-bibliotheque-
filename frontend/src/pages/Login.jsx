import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { Container, Card, Form, Button, Alert, Spinner } from 'react-bootstrap';
import { useForm } from 'react-hook-form';
import api, { setToken, setUser } from '../api/client';

/**
 * Page Connexion : POST /api/login_check
 * Corps : { "email": "...", "password": "..." }
 * Réponse : { "token": "..." } → stocké dans localStorage,
 * puis redirection vers le catalogue.
 */
export default function Login() {
  const navigate = useNavigate();
  const [erreur, setErreur] = useState(null);
  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm({
    defaultValues: { email: '', password: '' },
  });

  async function onSubmit(values) {
    setErreur(null);
    try {
      const reponse = await api.post('/api/login_check', {
        email: values.email,
        password: values.password,
      });
      setToken(reponse.data.token);

      // Récupère le profil (nom, rôle) pour l'afficher dans la navbar
      try {
        const profil = await api.get('/api/me');
        setUser(profil.data);
      } catch {
        // si /api/me échoue, on garde juste le token
      }

      navigate('/');
    } catch (err) {
      if (err.response && err.response.status === 401) {
        setErreur('Email ou mot de passe incorrect.');
      } else if (err.response && err.response.status === 404) {
        setErreur('Service d’authentification indisponible (404).');
      } else {
        setErreur('Impossible de se connecter. Le serveur Symfony est-il démarré ?');
      }
    }
  }

  return (
    <Container className="d-flex justify-content-center" style={{ maxWidth: 480 }}>
      <Card className="shadow-sm w-100 mt-3">
        <Card.Body className="p-4">
          <h2 className="mb-1 text-center">Connexion</h2>
          <p className="text-muted text-center mb-4">
            Accédez à votre espace bibliothèque
          </p>

          {erreur && <Alert variant="danger">{erreur}</Alert>}

          <Form noValidate onSubmit={handleSubmit(onSubmit)}>
            <Form.Group className="mb-3" controlId="email">
              <Form.Label>Adresse email</Form.Label>
              <Form.Control
                type="email"
                placeholder="exemple@emsi.ma"
                isInvalid={!!errors.email}
                {...register('email', {
                  required: 'L’email est obligatoire',
                  pattern: {
                    value: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
                    message: 'Format d’email invalide',
                  },
                })}
              />
              <Form.Control.Feedback type="invalid">
                {errors.email?.message}
              </Form.Control.Feedback>
            </Form.Group>

            <Form.Group className="mb-4" controlId="password">
              <Form.Label>Mot de passe</Form.Label>
              <Form.Control
                type="password"
                placeholder="••••••••"
                isInvalid={!!errors.password}
                {...register('password', {
                  required: 'Le mot de passe est obligatoire',
                  minLength: {
                    value: 6,
                    message: '6 caractères minimum',
                  },
                })}
              />
              <Form.Control.Feedback type="invalid">
                {errors.password?.message}
              </Form.Control.Feedback>
            </Form.Group>

            <Button variant="primary" type="submit" className="w-100" disabled={isSubmitting}>
              {isSubmitting ? (
                <>
                  <Spinner animation="border" size="sm" className="me-2" />
                  Connexion en cours...
                </>
              ) : (
                'Se connecter'
              )}
            </Button>
          </Form>

          <hr />
          <p className="small text-muted text-center mb-0">
            Comptes de test : <code>admin@biblio.ma</code> / <code>Admin123!</code>
            <br />
            <code>imad@emsi.ma</code> / <code>Adherent123!</code>
          </p>
        </Card.Body>
      </Card>
    </Container>
  );
}
