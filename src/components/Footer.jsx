import { Link } from 'react-router-dom';
import './Footer.css';

export default function Footer() {
  return (
    <footer className="footer">
      <div className="footer-inner">
        <div className="footer-columns">
          <div className="footer-col">
            <h4>ABOUT</h4>
            <Link to="/">About FPW</Link>
            <Link to="/">Copyright</Link>
            <Link to="/">Terms of Use</Link>
            <Link to="/">Privacy Policy</Link>
          </div>
          <div className="footer-col">
            <h4>HELP</h4>
            <Link to="/">Security</Link>
            <Link to="/">Help Center</Link>
            <Link to="/">Cookie Policy</Link>
          </div>
          <div className="footer-col">
            <h4>CORPORATE</h4>
            <Link to="/">Corporate</Link>
            <Link to="/">Careers</Link>
            <Link to="/">Impact</Link>
            <Link to="/">Contact</Link>
          </div>
        </div>
        <div className="footer-logo">
          <FPWLogo />
        </div>
      </div>
    </footer>
  );
}

function FPWLogo() {
  return (
    <div className="fpw-footer-badge">
      <span className="fpw-footer-sub">FILIPINO PRO-WRESTLING</span>
      <span className="fpw-footer-main">FPW</span>
    </div>
  );
}
