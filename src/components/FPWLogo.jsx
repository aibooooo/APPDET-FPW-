import './FPWLogo.css';

export default function FPWLogo({ size = 'large' }) {
  return (
    <div className={`fpw-logo fpw-logo--${size}`}>
      <span className="fpw-logo-sub">FILIPINO PRO-WRESTLING</span>
      <div className="fpw-logo-main">
        <span className="fpw-bracket">[</span>
        <span className="fpw-letters">FPW</span>
        <span className="fpw-bracket">]</span>
      </div>
    </div>
  );
}
