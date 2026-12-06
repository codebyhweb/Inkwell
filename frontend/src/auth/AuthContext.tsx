import React, { createContext, useContext, useEffect, useMemo, useState } from 'react';
import {
  login as apiLogin,
  logout as apiLogout,
  me as apiMe,
  setAuthToken,
  type Account,
  type AccountType,
  type AuthResult,
} from '../services/api';
import { deleteItem, getItem, setItem } from './storage';

const STORAGE_KEY = 'readora.auth';

interface AuthState {
  status: 'loading' | 'signedOut' | 'signedIn';
  token: string | null;
  type: AccountType | null;
  account: Account | null;
}

interface AuthValue extends AuthState {
  signIn: (result: AuthResult) => Promise<void>;
  signOut: () => Promise<void>;
  refresh: () => Promise<void>;
}

const AuthContext = createContext<AuthValue | undefined>(undefined);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [state, setState] = useState<AuthState>({
    status: 'loading',
    token: null,
    type: null,
    account: null,
  });

  // Restore a persisted session on launch (validate token against /me).
  useEffect(() => {
    (async () => {
      try {
        const raw = await getItem(STORAGE_KEY);
        if (!raw) {
          setState({ status: 'signedOut', token: null, type: null, account: null });
          return;
        }
        const saved = JSON.parse(raw) as { token: string; type: AccountType };
        setAuthToken(saved.token);
        const res = await apiMe();
        setState({
          status: 'signedIn',
          token: saved.token,
          type: res.data.type,
          account: res.data.account,
        });
      } catch {
        setAuthToken(null);
        await deleteItem(STORAGE_KEY).catch(() => {});
        setState({ status: 'signedOut', token: null, type: null, account: null });
      }
    })();
  }, []);

  const signIn = async (result: AuthResult) => {
    setAuthToken(result.token);
    await setItem(STORAGE_KEY, JSON.stringify({ token: result.token, type: result.type })).catch(() => {});
    setState({
      status: 'signedIn',
      token: result.token,
      type: result.type,
      account: result.account,
    });
  };

  const signOut = async () => {
    try {
      await apiLogout();
    } catch {
      // token may already be invalid — still clear locally
    }
    setAuthToken(null);
    await deleteItem(STORAGE_KEY).catch(() => {});
    setState({ status: 'signedOut', token: null, type: null, account: null });
  };

  const refresh = async () => {
    if (!state.token) return;
    try {
      const res = await apiMe();
      setState((s) => ({ ...s, type: res.data.type, account: res.data.account }));
    } catch {
      // keep current session
    }
  };

  const value = useMemo<AuthValue>(
    () => ({ ...state, signIn, signOut, refresh }),
    // eslint-disable-next-line react-hooks/exhaustive-deps
    [state],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return ctx;
}
