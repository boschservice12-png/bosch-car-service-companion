'use client';

import { useCallback, useEffect, useState } from 'react';
import { api } from '@/lib/api';
import { ApiError, type PasswordResetEvent, type StaffAccount } from '@/lib/types';
import { useLocale, useT } from '@/lib/i18n';
import { PasswordCodePanel } from '@/components/PasswordCodePanel';
import { ErrorState, Loading } from '@/components/states';

/** Workshop accounts, a new password for a colleague, and the log of both kinds of codes. */
export function StaffPasswords() {
  const t = useT();
  const { locale } = useLocale();
  const [staff, setStaff] = useState<StaffAccount[] | null>(null);
  const [log, setLog] = useState<PasswordResetEvent[] | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [openFor, setOpenFor] = useState<StaffAccount | null>(null);

  const load = useCallback(() => {
    setError(null);
    Promise.all([api.staff(), api.passwordResetLog()])
      .then(([accounts, events]) => {
        setStaff(accounts);
        setLog(events);
      })
      .catch((err) => setError(err instanceof ApiError ? err.problem.title : t('A apărut o eroare.')));
  }, [t]);

  useEffect(load, [load]);

  if (error) return <ErrorState message={error} onRetry={load} />;
  if (staff === null || log === null) return <Loading />;

  const describe = (e: PasswordResetEvent) => {
    const target = `${e.target ?? '—'}${e.targetIsAdmin ? ` (${t('administrator')})` : ''}`;
    if (e.event === 'used') return t('{target} și-a setat o parolă nouă', { target });
    if (e.event === 'blocked') return t('Codul pentru {target} s-a blocat după 5 încercări greșite', { target });
    const how = e.method === 'callback' ? t('verificat prin apel') : t('verificat personal');
    return `${t('{actor} a emis un cod pentru {target}', { actor: e.actor ?? '—', target })} · ${how}`;
  };

  return (
    <>
      {openFor ? (
        <PasswordCodePanel
          key={openFor.id}
          name={openFor.name}
          callbackLabel={t('L-am sunat pe numărul lui, pe care îl cunosc')}
          inPersonLabel={t('Este aici, în fața mea')}
          needsOtp
          issue={(method, otp) => api.issueStaffPasswordCode(openFor.id, method, otp)}
          onIssued={load}
          onClose={() => setOpenFor(null)}
        />
      ) : null}

      <section className="panel panel-form" style={{ marginTop: 'var(--s4)' }}>
        <div className="panel-head">
          <span className="panel-title">{t('Conturi de administrator')}</span>
        </div>
        <div className="panel-body-flush">
          {staff.map((a) => (
            <div key={a.id} className="list-row row-stack pwcode-row">
              <div style={{ overflowWrap: 'anywhere' }}>
                <strong>{a.name}</strong>
                {a.self || a.name !== a.email ? <div className="muted">{a.self ? t('Dumneavoastră') : a.email}</div> : null}
              </div>
              {a.self ? null : (
                <button type="button" className="btn btn-ghost" onClick={() => setOpenFor(a)}>
                  {t('Parolă nouă')}
                </button>
              )}
            </div>
          ))}
          {staff.length < 2 ? (
            <p className="muted pwcode-row">
              {t('Există un singur administrator: dacă își uită parola, nimeni nu îi poate da un cod. Cereți crearea unui al doilea cont.')}
            </p>
          ) : null}
        </div>
      </section>

      <section className="panel panel-form" style={{ marginTop: 'var(--s4)' }}>
        <div className="panel-head">
          <span className="panel-title">{t('Jurnalul parolelor')}</span>
        </div>
        <div className="panel-body stack">
          {log.length === 0 ? <span className="muted">{t('Încă nu a fost emis niciun cod.')}</span> : null}
          {log.map((e, i) => (
            <div key={`${e.at}-${i}`} style={{ overflowWrap: 'anywhere' }}>
              <span className="muted">{new Date(e.at).toLocaleString(locale, { dateStyle: 'short', timeStyle: 'short' })}</span> · {describe(e)}
            </div>
          ))}
        </div>
      </section>
    </>
  );
}
