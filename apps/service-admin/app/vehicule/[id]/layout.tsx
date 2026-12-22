import { VehicleIdentity } from '@/components/VehicleIdentity';

/** Every screen of a vehicle states which vehicle it is — see VehicleIdentity. */
export default async function VehicleLayout({
  children,
  params,
}: {
  children: React.ReactNode;
  params: Promise<{ id: string }>;
}) {
  const { id } = await params;
  return (
    <>
      <VehicleIdentity id={id} />
      {children}
    </>
  );
}
