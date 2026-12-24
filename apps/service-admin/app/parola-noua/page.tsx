'use client';

import Link from 'next/link';
import { useState } from 'react';
import { api } from '@/lib/api';
import { ApiError } from '@/lib/types';
import { useT } from '@/lib/i18n';
import { AuthShell } from '@/components/AuthShell';

/** Parolă uitată: codul îl dă un alt administrator, din pagina Securitate. */
export default function NewPasswordPage() {
  const t = useT();
  const [email, setEmail] = useState('');
  const [code, setCode] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);
  const lede = t('Fiecare vehicul din service, la zi.');

  async function onSubmit(e: React.FormEvent) {
    e.preventDefault();
    setError(null);
    if (code.replace(/\D/g, '').length !== 8) {
      setError(t('Codul are 8 cifre.'));
      return;
    }
    if (password.length < 8) {
      setError(t('Parola trebuie să aibă minim 8 caractere.'));
      return;
    }
    setBusy(true);
    try {
      await api.resetPassword(email, code, password);
      setPassword('');
      setDone(true);
    } catch (err) {
      setError(
        err instanceof ApiError
          ? (Object.values(err.problem.errors ?? {})[0]?.[0] ?? err.problem.title)
          : t('A apărut o eroare.'),
      );
    } finally {
      setBusy(false);
    }
  }

  if (done) {
    return (
      <AuthShell t={t} lede={lede}>
        <h1>{t('Parola nouă este activă')}</h1>
        <div className="alert alert-ok" role="status">
          {t('V-am deconectat de pe toate dispozitivele. La autentificare vi se cere și codul din aplicația de autentificare.')}
        </div>
        <Link className="btn" href="/login">
          {t('Intră în portal')}
        </Link>
      </AuthShell>
    );
  }

  return (
    <AuthShell t={t} lede={lede}>
      <h1>{t('Parolă nouă')}</h1>
      <p className="auth-intro">
        {t('Cereți un cod altui administrator: îl emite din pagina Securitate. Codul este valabil 30 de minute.')}
      </p>
      <form onSubmit={onSubmit} noValidate>
        <div className="field">
          <label htmlFor="email">{t('Email')}</label>
          <input id="email" type="email" autoComplete="username" value={email} onChange={(e) => setEmail(e.target.value)} required />
        </div>
        <div className="field">
          <label htmlFor="code">{t('Cod de la alt administrator (8 cifre)')}</label>
          <input
            id="code"
            inputMode="numeric"
            autoComplete="off"
            placeholder="0000 0000"
            value={code}
            onChange={(e) => setCode(e.target.value)}
            required
          />
        </div>
        <div className="field">
          <label htmlFor="password">{t('Parolă nouă')}</label>
          <input
            id="password"
            type="password"
            autoComplete="new-password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            required
          />
          <div className="hint">{t('Minim 8 caractere.')}</div>
        </div>
        {error ? (
          <div className="alert alert-err" role="alert">
            {error}
          </div>
        ) : null}
        <button className="btn" type="submit" disabled={busy || email.trim() === ''}>
          {busy ? t('Se salvează…') : t('Salvează parola nouă')}
        </button>
      </form>
      <p className="auth-alt">
        <Link href="/login">{t('Înapoi la autentificare')}</Link>
      </p>
    </AuthShell>
  );
}
