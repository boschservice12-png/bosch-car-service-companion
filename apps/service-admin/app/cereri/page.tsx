'use client';

import Link from 'next/link';
import { useCallback, useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { REQUESTS } from '@/components/AdminNav';
import { Icon } from '@/components/Icon';
import { api } from '@/lib/api';
import { ApiError } from '@/lib/types';
import { useT } from '@/lib/i18n';

type Count = number | 'error';

/** Taxes are declarative records, not a queue the workshop answers: no count. */
const QUEUES: Record<string, () => Promise<{ allowedTransitions: string[] }[]>> = {
  '/oferte': api.quoteRequests,
  '/asistenta': api.roadsideRequests,
  '/mobilitate': api.mobilityRequests,
  '/daune': api.damageClaims,
};

/** The request queues on one screen — the phone's way into them (see AdminNav). */
export default function RequestsHubPage() {
  const router = useRouter();
  const t = useT();
  const [open, setOpen] = useState<Record<string, Count>>({});

  const load = useCallback(() => {
    for (const [href, fetchQueue] of Object.entries(QUEUES)) {
      fetchQueue()
        .then((items) => items.filter((i) => i.allowedTransitions.length > 0).length)
        .catch((err): Count => {
          if (err instanceof ApiError && (err.httpStatus === 401 || err.httpStatus === 403)) router.replace('/login');
          return 'error';
        })
        .then((n) => setOpen((prev) => ({ ...prev, [href]: n })));
    }
  }, [router]);

  useEffect(load, [load]);

  return (
    <>
      <header className="page-head">
        <div>
          <h1>{t('Cereri')}</h1>
        </div>
      </header>
      <section className="panel">
        <div className="panel-body-flush">
          {REQUESTS.map((r) => {
            const n = open[r.href];
            return (
              <Link key={r.href} href={r.href} className="row-link">
                <span className="hub-label">
                  <Icon name={r.icon} size={20} /> {t(r.label)}
                </span>
                {n === undefined ? null : (
                  <span className={`badge ${n === 'error' || n > 0 ? 'badge-warn' : 'badge-unknown'}`}>
                    {n === 'error' ? t('necunoscut') : t('{n} deschise', { n })}
                  </span>
                )}
              </Link>
            );
          })}
        </div>
      </section>
    </>
  );
}
