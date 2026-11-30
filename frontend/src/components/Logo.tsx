export function Logo() {
  return (
    <span className="logo">
      <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true">
        <rect width="32" height="32" rx="8" fill="#FAD318" />
        <path d="M9 11h14l-2 11H11z" fill="#4618AC" />
        <circle cx="13" cy="25" r="1.8" fill="#4618AC" />
        <circle cx="19" cy="25" r="1.8" fill="#4618AC" />
        <path d="M12 11c0-2.8 1.8-5 4-5s4 2.2 4 5" stroke="#4618AC" strokeWidth="2.2" fill="none" strokeLinecap="round" />
      </svg>
      <span className="logo__text">game<b>vault</b></span>
    </span>
  );
}
