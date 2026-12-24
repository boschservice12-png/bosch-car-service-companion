'use client';

import { useCallback, useEffect, useState } from 'react';
import { usePathname } from 'next/navigation';
import { Icon } from '@/components/Icon';
import { api } from '@/lib/api';
import type { AdminVehicle } from '@/lib/types';
import { useT } from '@/lib/i18n';
import { PasswordCodePanel } from '@/components/PasswordCodePanel';

/**
 * Plate, model and owner, shown above every screen of a vehicle. Without it two
 * open tabs look identical and a service record can be published to the wrong
 * customer — so a failed lookup is reported, never silently hidden.
 */
export function VehicleIdentity({ id }: { id: string }) {
  const t = useT();
  const [vehicle, setVehicle] = useState<AdminVehicle | null>(null);
  const [failed, setFailed] = useState(false);
  const [resetOpen, setResetOpen] = useState(false);
  const onMainPage = usePathname() === `/vehicule/${id}`;

  const load = useCallback(() => {
    setFailed(false);
    setVehicle(null);
    api.adminVehicle(id).then(setVehicle).catch(() => setFailed(true));
  }, [id]);

  useEffect(load, [load]);

  if (failed) {
    return (
      <div className="alert alert-err vehicle-id-error" role="alert">
        {t('Nu am putut identifica vehiculul. Nu salvați nimic până nu apare numărul.')}{' '}
        <button type="button" className="btn btn-ghost btn-sm" onClick={load}>
          {t('Reîncearcă')}
        </button>
      </div>
    );
  }

  return (
    <>
      <section className="vehicle-id" aria-label={t('Vehicul')} aria-busy={vehicle === null}>
        <strong className="vehicle-id-plate">{vehicle?.plateNumber ?? '…'}</strong>
        {vehicle ? (
          <div className="vehicle-id-facts">
            <span>{[vehicle.make, vehicle.model, vehicle.year].filter(Boolean).join(' ') || '—'}</span>
            <span>
              {vehicle.ownerName ?? t('fără proprietar')}
              {vehicle.ownerName && !vehicle.ownerVerified ? ` (${t('neconfirmat — emiteți un cod de activare')})` : ''}
            </span>
            {vehicle.ownerPhone ? (
              <a href={`tel:${vehicle.ownerPhone}`}>
                <Icon name="phone" size={14} /> {vehicle.ownerPhone}
              </a>
            ) : null}
            <span className="muted">VIN: {vehicle.vin}</span>
          </div>
        ) : null}
      </section>
      {onMainPage && vehicle?.ownerCanResetPassword ? (
        resetOpen ? (
          <PasswordCodePanel
            name={vehicle.ownerName ?? vehicle.plateNumber}
            callbackLabel={
              vehicle.ownerPhone ? t('L-am sunat înapoi la numărul din evidență: {phone}', { phone: vehicle.ownerPhone }) : null
            }
            inPersonLabel={t('Este aici, i-am văzut actul de identitate')}
            issue={(method) => api.issueOwnerPasswordCode(id, method)}
            onClose={() => setResetOpen(false)}
          />
        ) : (
          <button type="button" className="btn btn-ghost" onClick={() => setResetOpen(true)}>
            {t('Parolă nouă pentru client')}
          </button>
        )
      ) : null}
    </>
  );
}
