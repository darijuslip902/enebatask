import { useState } from 'react';

/**
 * Game artwork with a graceful fallback: if the image is missing or fails to
 * load, a colourful generated cover with the game's name is shown instead.
 */
export function GameImage(props: { src: string | null; fallbackSrc?: string | null; name: string; className?: string }) {
  const { name, className = '' } = props;
  // Try the main image first, then the fallback image, then the generated cover.
  const candidates = [props.src, props.fallbackSrc].filter((url): url is string => Boolean(url));
  const [attempt, setAttempt] = useState(0);
  const src = candidates[attempt];

  if (!src) {
    // Same name -> same colour, so a product always looks the same.
    const hue = [...name].reduce((h, c) => (h * 31 + c.charCodeAt(0)) % 360, 7);
    return (
      <div
        className={`game-image game-image--fallback ${className}`}
        style={{ background: `linear-gradient(135deg, hsl(${hue} 70% 45%), hsl(${(hue + 60) % 360} 75% 25%))` }}
        role="img"
        aria-label={name}
      >
        <span>{name}</span>
      </div>
    );
  }
  return <img className={`game-image ${className}`} src={src} alt={name} loading="lazy" onError={() => setAttempt((a) => a + 1)} />;
}
