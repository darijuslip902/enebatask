import { useState } from 'react';
import { LuCheck, LuCopy } from 'react-icons/lu';
import { useToast } from '../context/ToastContext';

export function CopyButton({ text }: { text: string }) {
  const [copied, setCopied] = useState(false);
  const toast = useToast();

  const copy = async () => {
    try {
      await navigator.clipboard.writeText(text);
    } catch {
      // Fallback for browsers without clipboard permission.
      const input = document.createElement('textarea');
      input.value = text;
      document.body.appendChild(input);
      input.select();
      document.execCommand('copy');
      input.remove();
    }
    setCopied(true);
    toast('Activation key copied');
    setTimeout(() => setCopied(false), 2000);
  };

  return (
    <button type="button" className="btn btn--small btn--ghost" onClick={copy} aria-label="Copy activation key">
      {copied ? <LuCheck /> : <LuCopy />} {copied ? 'Copied' : 'Copy'}
    </button>
  );
}
