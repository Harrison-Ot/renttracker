import { FormEvent, useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { ArrowRight, Building2, Eye, EyeOff, LockKeyhole, Mail } from 'lucide-react';

export default function Login() {
    const form = useForm({ email: '', password: '', remember: true });
    const [showPassword, setShowPassword] = useState(false);

    function submit(event: FormEvent): void {
        event.preventDefault();
        form.post('/login');
    }

    return <>
        <Head title="Sign in" />
        <main className="login-page">
            <section className="login-card">
                <div className="login-brand"><span className="brand-mark"><Building2 size={20} /></span><span>Rentwise<span className="brand-period">.</span></span></div>
                <div className="login-heading"><div className="eyebrow">PROPERTY MANAGEMENT</div><h1>Welcome back</h1><p>Sign in to see how your property is doing.</p></div>
                <form onSubmit={submit} className="login-form">
                    <label className="field-label">EMAIL ADDRESS<div className="login-input"><Mail size={16} /><input autoComplete="username" type="email" value={form.data.email} onChange={event => form.setData('email', event.target.value)} placeholder="you@example.com" required /></div>{form.errors.email && <small className="error">{form.errors.email}</small>}</label>
                    <label className="field-label">PASSWORD<div className="login-input"><LockKeyhole size={16} /><input autoComplete="current-password" type={showPassword ? 'text' : 'password'} value={form.data.password} onChange={event => form.setData('password', event.target.value)} placeholder="Enter your password" required /><button type="button" className="password-visibility" onClick={() => setShowPassword(visible => !visible)} aria-label={showPassword ? 'Hide password' : 'Show password'} aria-pressed={showPassword}>{showPassword ? <EyeOff size={16} /> : <Eye size={16} />}</button></div>{form.errors.password && <small className="error">{form.errors.password}</small>}</label>
                    <label className="remember-row"><input type="checkbox" checked={form.data.remember} onChange={event => form.setData('remember', event.target.checked)} /> Keep me signed in</label>
                    <button className="button button-primary login-submit" disabled={form.processing}>Sign in <ArrowRight size={15} /></button>
                </form>
                <div className="login-footer">Secure access to your Rentwise dashboard</div>
            </section>
            <div className="login-decoration"><div className="login-decoration-mark">✳</div><span>Property clarity,<br />from one place.</span></div>
        </main>
    </>;
}
