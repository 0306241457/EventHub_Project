import { createContext, useContext, useEffect, useState } from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { api } from '../../api/client';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;
    api('get', '/auth/me')
      .then(({ data }) => {
        if (active) setUser(data);
      })
      .catch(() => {})
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  async function signIn(mode, data) {
    const result = await api('post', '/auth/' + mode, { data });
    setUser(result.data);
    return result.data;
  }

  async function signOut() {
    await api('post', '/auth/logout');
    setUser(null);
  }

  async function refreshUser() {
    const { data } = await api('get', '/auth/me');
    setUser(data);
    return data;
  }

  return (
    <AuthContext.Provider
      value={{ user, loading, signIn, signOut, refreshUser }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  return useContext(AuthContext);
}

export function RequireRole({ roles, children }) {
  const { user, loading } = useAuth();
  const location = useLocation();

  if (loading)
    return (
      <p className="status-panel" role="status">
        Đang tải phiên đăng nhập…
      </p>
    );
  if (!user)
    return <Navigate to="/login" state={{ from: location.pathname }} replace />;
  if (roles && !roles.includes(user.role)) {
    return (
      <p className="status-panel" role="alert">
        Bạn không có quyền truy cập trang này.
      </p>
    );
  }
  return children;
}
