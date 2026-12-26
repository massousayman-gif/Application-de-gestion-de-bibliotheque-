import axios from 'axios';

// Instance Axios unique : l'URL du backend Symfony est définie une seule fois.
// Tout le code React passera par `api.get(...)`, `api.post(...)` etc.
// Dev : backend sur 127.0.0.1:8000 (Symfony serve).
// Prod : le build React est servi PAR Symfony → même origine, baseURL vide.
const api = axios.create({
  baseURL:
    import.meta.env.VITE_API_URL ||
    (import.meta.env.DEV ? 'http://127.0.0.1:8000' : ''),
  headers: { 'Content-Type': 'application/json' },
});

// ---- Gestion du jeton JWT ----
export const TOKEN_KEY = 'jwt_token';

export function getToken() {
  return localStorage.getItem(TOKEN_KEY);
}

export function setToken(token) {
  localStorage.setItem(TOKEN_KEY, token);
}

export function clearToken() {
  localStorage.removeItem(TOKEN_KEY);
}

// ---- Informations de l'utilisateur connecté (nom, email, rôles) ----
export const USER_KEY = 'jwt_user';

export function getUser() {
  const brut = localStorage.getItem(USER_KEY);
  if (!brut) return null;
  try {
    return JSON.parse(brut);
  } catch {
    return null;
  }
}

export function setUser(user) {
  localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function clearUser() {
  localStorage.removeItem(USER_KEY);
}

// Intercepteur de requête : ajoute Authorization: Bearer <token> si présent
api.interceptors.request.use((config) => {
  const token = getToken();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Intercepteur de réponse : si le backend renvoie 401 (jeton expiré/ invalide),
// on supprime le jeton pour renvoyer l'utilisateur vers la page Login.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response && error.response.status === 401) {
      clearToken();
      clearUser();
    }
    return Promise.reject(error);
  }
);

export default api;
