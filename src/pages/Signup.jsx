import { useState, useCallback } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import Navbar from '../components/Navbar';
import FPWLogo from '../components/FPWLogo';
import ScrollReveal from '../components/ScrollReveal';
import './Signup.css';

function generateOTP() {
  return Math.floor(100000 + Math.random() * 900000).toString();
}

export default function Signup() {
  const navigate = useNavigate();
  const [showPassword, setShowPassword] = useState(false);
  const [step, setStep] = useState('form');
  const [generatedOTP, setGeneratedOTP] = useState('');
  const [otpInput, setOtpInput] = useState('');
  const [otpError, setOtpError] = useState('');
  const [form, setForm] = useState({
    firstName: '', lastName: '', password: '',
    phone: '', address: '', confirmPassword: '',
    email: '', username: '', age: '',
  });

  const handleChange = (field) => (e) => {
    setForm((prev) => ({ ...prev, [field]: e.target.value }));
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    const otp = generateOTP();
    setGeneratedOTP(otp);
    setStep('otp');
    setOtpError('');
    setOtpInput('');
  };

  const handleVerifyOTP = useCallback(() => {
    if (otpInput === generatedOTP) {
      navigate('/thank-you');
    } else {
      setOtpError('Invalid OTP. Please try again.');
    }
  }, [otpInput, generatedOTP, navigate]);

  const handleResendOTP = () => {
    const otp = generateOTP();
    setGeneratedOTP(otp);
    setOtpInput('');
    setOtpError('');
  };

  return (
    <div className="signup-page">
      <Navbar />
      <div className="signup-hero">
        <ScrollReveal className="signup-content">
          <FPWLogo size="medium" />

          <div className="signup-card">
            {step === 'form' ? (
              <>
                <h1 className="signup-title">REGISTER</h1>

                {}
                <div className="oauth-buttons">
                  <button className="oauth-btn google-btn" type="button">
                    <svg viewBox="0 0 24 24" width="18" height="18">
                      <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.1z"/>
                      <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                      <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                      <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                    </svg>
                    Continue with Google
                  </button>
                  <button className="oauth-btn facebook-btn" type="button">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="#1877F2">
                      <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    Continue with Facebook
                  </button>
                </div>

                <div className="oauth-divider"><span>or register with email</span></div>

                <form className="signup-form" onSubmit={handleSubmit}>
                  <div className="form-grid">
                    <div className="form-field">
                      <label>First Name</label>
                      <input type="text" value={form.firstName} onChange={handleChange('firstName')} required />
                    </div>
                    <div className="form-field">
                      <label>Phone Number</label>
                      <input type="tel" value={form.phone} onChange={handleChange('phone')} required />
                    </div>
                    <div className="form-field">
                      <label>Email Address</label>
                      <input type="email" value={form.email} onChange={handleChange('email')} required />
                    </div>

                    <div className="form-field">
                      <label>Last Name</label>
                      <input type="text" value={form.lastName} onChange={handleChange('lastName')} required />
                    </div>
                    <div className="form-field">
                      <label>Address</label>
                      <input type="text" value={form.address} onChange={handleChange('address')} />
                    </div>
                    <div className="form-field">
                      <label>Username</label>
                      <input type="text" value={form.username} onChange={handleChange('username')} autoComplete="username" required />
                    </div>

                    <div className="form-field">
                      <label>Password</label>
                      <div className="password-wrap">
                        <input
                          type={showPassword ? 'text' : 'password'}
                          value={form.password}
                          onChange={handleChange('password')}
                          autoComplete="new-password"
                          required
                        />
                        <button type="button" className="toggle-pw" onClick={() => setShowPassword(!showPassword)} aria-label="Toggle password visibility">
                          <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                            <path d="M12 4.5C7 4.5 2.7 7.6 1 12c1.7 4.4 6 7.5 11 7.5s9.3-3.1 11-7.5c-1.7-4.4-6-7.5-11-7.5zM12 17c-2.8 0-5-2.2-5-5s2.2-5 5-5 5 2.2 5 5-2.2 5-5 5zm0-8c-1.7 0-3 1.3-3 3s1.3 3 3 3 3-1.3 3-3-1.3-3-3-3z" />
                          </svg>
                        </button>
                      </div>
                    </div>
                    <div className="form-field">
                      <label>Confirm Password</label>
                      <input type={showPassword ? 'text' : 'password'} value={form.confirmPassword} onChange={handleChange('confirmPassword')} autoComplete="new-password" required />
                    </div>
                    <div className="form-field">
                      <label>Age</label>
                      <input type="number" value={form.age} onChange={handleChange('age')} min="1" max="120" required />
                    </div>
                  </div>

                  <button type="submit" className="btn-verify">Register</button>
                </form>

                <p className="login-prompt">
                  Already have an account?{' '}
                  <Link to="/login" className="login-link">Log In</Link>
                </p>
              </>
            ) : (

              <div className="otp-step">
                <h1 className="signup-title">VERIFY OTP</h1>
                <p className="otp-desc">
                  We sent a verification code to <strong>{form.email || 'your email'}</strong>
                </p>

                {}
                <div className="otp-prototype-banner">
                  <span className="otp-proto-label">PROTOTYPE — Your OTP code is:</span>
                  <span className="otp-proto-code">{generatedOTP}</span>
                </div>

                <div className="otp-input-group">
                  {Array.from({ length: 6 }).map((_, i) => (
                    <input
                      key={i}
                      className="otp-digit"
                      type="text"
                      maxLength={1}
                      value={otpInput[i] || ''}
                      onChange={(e) => {
                        const val = e.target.value.replace(/\D/, '');
                        const newOtp = otpInput.split('');
                        newOtp[i] = val;
                        setOtpInput(newOtp.join(''));
                        if (val && e.target.nextElementSibling) {
                          e.target.nextElementSibling.focus();
                        }
                      }}
                      onKeyDown={(e) => {
                        if (e.key === 'Backspace' && !otpInput[i] && e.target.previousElementSibling) {
                          e.target.previousElementSibling.focus();
                        }
                      }}
                    />
                  ))}
                </div>

                {otpError && <p className="otp-error">{otpError}</p>}

                <button className="btn-verify" onClick={handleVerifyOTP}>Verify</button>

                <p className="otp-resend">
                  Didn&#39;t receive the code?{' '}
                  <button type="button" className="resend-btn" onClick={handleResendOTP}>Resend OTP</button>
                </p>
              </div>
            )}
          </div>
        </ScrollReveal>

        <div className="signup-ticker"><span>GET YOUR TICKETS HERE NOW!</span></div>
      </div>
    </div>
  );
}
