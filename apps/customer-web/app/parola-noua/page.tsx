'use client';

import Link from 'next/link';
import { useState } from 'react';
import { Icon } from '@/components/Icon';
import { api } from '@/lib/api';
import { ApiError } from '@/lib/types';
import { useT } from '@/lib/i18n';
import { AuthShell } from '@/components/AuthShell';

const SERVICE_PHONE = '0730 508 343';

/** Parolă uitată: codul se cere service-ului prin telefon sau personal. */
export default function NewPasswordPage() {
  const t = useT();
  const [email, setEmail] = useState('');
  const [code, setCode] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);
  const lede = t('Scadențele mașinii, într-un singur loc.');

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
          {t('V-am deconectat de pe toate dispozitivele. Intrați cu parola nouă.')}
        </div>
        <Link className="btn" href="/login">
          {t('Intră în cont')}
        </Link>
      </AuthShell>
    );
  }

  return (
    <AuthShell t={t} lede={lede}>
      <h1>{t('Parolă nouă')}</h1>
      <p className="auth-intro">
        {t('Sunați la service și cereți un cod. Din motive de siguranță vă sunăm înapoi la numărul din evidență. Codul este valabil 30 de minute.')}
      </p>
      <a className="btn btn-ghost auth-call" href={`tel:${SERVICE_PHONE.replace(/\s/g, '')}`}>
        <Icon name="phone" size={16} /> {t('Sună {phone}', { phone: SERVICE_PHONE })}
      </a>
      <form onSubmit={onSubmit} noValidate>
        <div className="field">
          <label htmlFor="email">{t('Email')}</label>
          <input id="email" type="email" autoComplete="username" value={email} onChange={(e) => setEmail(e.target.value)} required />
        </div>
        <div className="field">
          <label htmlFor="code">{t('Cod de la service (8 cifre)')}</label>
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
