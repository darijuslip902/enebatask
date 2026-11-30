import { useEffect, useState, type FormEvent, type ReactNode } from 'react';
import { LuEye, LuEyeOff, LuLoaderCircle } from 'react-icons/lu';
import { ApiError } from '../services/api';
import { useTitle } from '../hooks';
import { Link, navigate, useSearchParams } from '../router';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';

/** Only allow redirects inside this site (prevents "open redirect" tricks). */
function safeRedirect(value: string | null): string {
  return value && value.startsWith('/') && !value.startsWith('//') ? value : '/';
}

export function LoginPage() {
  useTitle('Log in');
  return <AuthForm mode="login" />;
}

export function RegisterPage() {
  useTitle('Create account');
  return <AuthForm mode="register" />;
}

function AuthForm({ mode }: { mode: 'login' | 'register' }) {
  const { user, login, register } = useAuth();
  const toast = useToast();
  const [params] = useSearchParams();
  const redirect = safeRedirect(params.get('redirect'));
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);

  // Already signed in? Continue where the user wanted to go.
  useEffect(() => {
    if (user && !submitting) navigate(redirect, { replace: true });
  }, [user, submitting, redirect]);

  const submit = async (e: FormEvent) => {
    e.preventDefault();
    setError(null);
    setFieldErrors({});
    // Quick checks in the browser; the server validates again.
    const errors: Record<string, string> = {};
    if (mode === 'register' && name.trim().length < 2) errors.name = 'Please enter your name.';
    if (!/^\S+@\S+\.\S+$/.test(email)) errors.email = 'Please enter a valid email address.';
    if (mode === 'register' && password.length < 8) errors.password = 'Password must be at least 8 characters.';
    if (!password) errors.password = 'Please enter your password.';
    if (Object.keys(errors).length) {
      setFieldErrors(errors);
      return;
    }

    setSubmitting(true);
    try {
      if (mode === 'login') await login(email, password);
      else await register(name, email, password);
      toast(mode === 'login' ? 'Welcome back!' : 'Account created - welcome to GameVault!');
      navigate(redirect, { replace: true });
    } catch (err) {
      const apiError = err as ApiError;
      setError(apiError.message);
      setFieldErrors((apiError.data?.fields as Record<string, string>) ?? {});
    } finally {
      setSubmitting(false);
    }
  };

  const otherLink = (mode === 'login' ? '/register' : '/login') + (redirect !== '/' ? `?redirect=${encodeURIComponent(redirect)}` : '');

  return (
    <div className="container auth">
      <form className="auth__card" onSubmit={submit} noValidate>
        <h1>{mode === 'login' ? 'Log in' : 'Create an account'}</h1>
        <p className="muted">
          {redirect === '/checkout' ? 'Sign in to finish your purchase. Your cart is saved.' : 'Access your orders and digital keys.'}
        </p>
        {error && <div className="warning warning--error" role="alert">{error}</div>}

        {mode === 'register' && (
          <Field label="Name" error={fieldErrors.name}>
            <input className="input" value={name} onChange={(e) => setName(e.target.value)} autoComplete="name" />
          </Field>
        )}
        <Field label="Email" error={fieldErrors.email}>
          <input className="input" type="email" value={email} onChange={(e) => setEmail(e.target.value)} autoComplete="email" />
        </Field>
        <Field label="Password" error={fieldErrors.password}>
          <div className="password">
            <input
              className="input"
              type={showPassword ? 'text' : 'password'}
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              autoComplete={mode === 'login' ? 'current-password' : 'new-password'}
            />
            <button type="button" onClick={() => setShowPassword((s) => !s)} aria-label={showPassword ? 'Hide password' : 'Show password'}>
              {showPassword ? <LuEyeOff /> : <LuEye />}
            </button>
          </div>
        </Field>

        <button className="btn btn--primary btn--large btn--block" type="submit" disabled={submitting}>
          {submitting && <LuLoaderCircle className="spin" />} {mode === 'login' ? 'Log in' : 'Create account'}
        </button>
        <p className="auth__switch">
          {mode === 'login' ? "Don't have an account?" : 'Already have an account?'}{' '}
          <Link to={otherLink}>{mode === 'login' ? 'Register' : 'Log in'}</Link>
        </p>
      </form>
    </div>
  );
}

function Field({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
  return (
    <label className={`field ${error ? 'has-error' : ''}`}>
      <span className="field__label">{label}</span>
      {children}
      {error && <span className="field__error">{error}</span>}
    </label>
  );
}
