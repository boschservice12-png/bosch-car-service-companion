'use client';

import { useId, useState } from 'react';
import { ApiError, type IdentityCheck, type PasswordCode } from '@/lib/types';
import { useLocale, useT } from '@/lib/i18n';

/**
 * Issues the one-time code with which a customer or a colleague chooses a new
 * password. The code cannot be asked for by the person in the app: whoever
 * issues it must first state how they made sure who is asking.
 */
export function PasswordCodePanel({
  name,
  callbackLabel,
  inPersonLabel,
  needsOtp = false,
  issue,
  onIssued,
  onClose,
}: {
  name: string;
  /** Null when there is no number on file to call back. */
  callbackLabel: string | null;
  inPersonLabel: string;
  needsOtp?: boolean;
  issue: (method: IdentityCheck, otp: string) => Promise<PasswordCode>;
  onIssued?: () => void;
  onClose: () => void;
}) {
  const t = useT();
  const { locale } = useLocale();
  const id = useId();
  const [method, setMethod] = useState<IdentityCheck | null>(null);
  const [otp, setOtp] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [issued, setIssued] = useState<PasswordCode | null>(null);

  async function onSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (method === null) return;
    setError(null);
    setBusy(true);
    try {
      setIssued(await issue(method, otp));
      onIssued?.();
    } catch (err) {
      setError(
        err instanceof ApiError
          ? (Object.values(err.problem.errors ?? {})[0]?.[0] ?? err.problem.title)
          : t('Nu am putut emite codul.'),
      );
      setOtp('');
    } finally {
      setBusy(false);
    }
  }

  if (issued) {
    const until = new Date(issued.expiresAt).toLocaleTimeString(locale, { hour: '2-digit', minute: '2-digit' });
    return (
      <section className="alert alert-ok pwcode" role="status">
        <strong>{t('Cod pentru {name}', { name: issued.name })}</strong>
        {issued.name !== issued.email ? <div>{t('Email de autentificare: {email}', { email: issued.email })}</div> : null}
        <div className="pwcode-digits">{issued.code}</div>
        <p>{t('Dictați-l acum. Se afișează o singură dată, se poate folosi o singură dată și este valabil până la {time}.', { time: until })}</p>
        <button type="button" className="btn" onClick={onClose}>
          {t('Gata')}
        </button>
      </section>
    );
  }

  const option = (value: IdentityCheck, label: string) => (
    <label className="pwcode-option">
      <input type="radio" name={`${id}-method`} checked={method === value} onChange={() => setMethod(value)} />
      <span>{label}</span>
    </label>
  );

  return (
    <section className="panel panel-form pwcode">
      <div className="panel-head">
        <span className="panel-title">{t('Parolă nouă: {name}', { name })}</span>
      </div>
      <form className="panel-body" onSubmit={onSubmit} noValidate>
        <fieldset>
          <legend>{t('Cum v-ați asigurat că este chiar persoana respectivă?')}</legend>
          {callbackLabel ? option('callback', callbackLabel) : null}
          {option('in_person', inPersonLabel)}
        </fieldset>
        {needsOtp ? (
          <div className="field">
            <label htmlFor={`${id}-otp`}>{t('Codul dumneavoastră din aplicația de autentificare (6 cifre)')}</label>
            <input
              id={`${id}-otp`}
              inputMode="numeric"
              autoComplete="one-time-code"
              placeholder="000000"
              value={otp}
              onChange={(e) => setOtp(e.target.value)}
              required
            />
          </div>
        ) : null}
        {error ? (
          <div className="alert alert-err" role="alert">
            {error}
          </div>
        ) : null}
        <div className="pwcode-actions">
          <button className="btn" type="submit" disabled={busy || method === null || (needsOtp && otp.trim() === '')}>
            {busy ? t('Se emite…') : t('Emite codul')}
          </button>
          <button className="btn btn-ghost" type="button" onClick={onClose}>
            {t('Renunță')}
          </button>
        </div>
      </form>
    </section>
  );
}
