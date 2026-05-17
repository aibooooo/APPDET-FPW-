import { NavLink, Link } from 'react-router-dom';
import './Navbar.css';

export default function Navbar() {
  return (
    <nav className="navbar">
      <div className="nav-left">
        <NavLink to="/" className="nav-link">HOME</NavLink>
        <NavLink to="/rosters" className="nav-link">ROSTERS</NavLink>
        <NavLink to="/merch" className="nav-link">MERCH</NavLink>
        <NavLink to="/tickets" className="nav-link">TICKETS</NavLink>
      </div>
      <div className="nav-right">
        <Link to="/login" className="nav-link nav-login">LOG IN</Link>
        <Link to="/login" className="nav-user-icon" aria-label="User profile">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
            <path d="M12 12c2.7 0 5-2.3 5-5s-2.3-5-5-5-5 2.3-5 5 2.3 5 5 5zm0 2c-3.3 0-10 1.7-10 5v2h20v-2c0-3.3-6.7-5-10-5z" />
          </svg>
        </Link>
      </div>
    </nav>
  );
}
