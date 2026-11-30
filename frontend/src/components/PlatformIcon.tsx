import { LuGamepad2, LuMonitor } from 'react-icons/lu';
import { SiEa, SiGogdotcom, SiPlaystation, SiSteam } from 'react-icons/si';
import { BsNintendoSwitch } from 'react-icons/bs';
import { FaXbox } from 'react-icons/fa';

/** Small brand icon for a platform name coming from the API. */
export function PlatformIcon({ platform }: { platform: string }) {
  const p = platform.toLowerCase();
  if (p.includes('steam')) return <SiSteam aria-hidden="true" />;
  if (p.includes('xbox')) return <FaXbox aria-hidden="true" />;
  if (p.includes('playstation') || p.includes('psn')) return <SiPlaystation aria-hidden="true" />;
  if (p.includes('nintendo')) return <BsNintendoSwitch aria-hidden="true" />;
  if (p.includes('gog')) return <SiGogdotcom aria-hidden="true" />;
  if (p.startsWith('ea ')) return <SiEa aria-hidden="true" />;
  if (p.includes('microsoft')) return <LuMonitor aria-hidden="true" />;
  return <LuGamepad2 aria-hidden="true" />;
}
